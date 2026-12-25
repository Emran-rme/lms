<?php
namespace local_fanavar_notify\task;

defined('MOODLE_INTERNAL') || die();

class process_queue extends \core\task\scheduled_task {

    public function get_name() {
        // اگر ترجمه‌اش را نداری همین متن ثابت می‌آید
        return get_string('task_process_queue', 'local_fanavar_notify', null, true) ?: 'Process notification queue';
    }

    public function execute() {
        global $DB;

        $limit = (int)get_config('local_fanavar_notify','batchsize') ?: 200;
        $now   = time();

        // فقط pending‌ها
        $rows = $DB->get_records_select('local_fnotify_queue', "status='pending'", [], 'id ASC', '*', 0, $limit);
        if (!$rows) {
            \local_fanavar_notify\util::debug('process_queue: nothing to do');
            return;
        }

        foreach ($rows as $q) {
            // load entities
            $rule   = $DB->get_record('local_fnotify_rules', ['id'=>$q->ruleid], '*', IGNORE_MISSING);
            $user   = $DB->get_record('user', ['id'=>$q->userid],
                        'id,firstname,lastname,username,phone1,phone2,email', IGNORE_MISSING);
            $course = $q->courseid ? $DB->get_record('course', ['id'=>$q->courseid],
                        'id,fullname,shortname', IGNORE_MISSING) : null;

            if (!$rule)  { $this->cancel($q, 'rule_missing');  continue; }
            if (!$user)  { $this->cancel($q, 'user_missing');  continue; }

            // evaluator: آیا شرایط rule برقرار است؟
            if (!\local_fanavar_notify\rule\evaluator::match($rule, (int)$q->userid, (int)$q->courseid ?: null)) {
                $this->cancel($q, 'rule_not_matched');
                continue;
            }

            // انتخاب موبایل: phone1 -> phone2 -> username (با نرمالایز)
            $mobile = \local_fanavar_notify\util::pick_user_mobile($user);
            if (!$mobile) {
                $this->cancel($q, 'no mobile');
                continue;
            }

            // throttle: فاصله تکرار برای هر user/rule
            $gap = (int)($rule->throttle ?? 0);
            if ($gap > 0 && !self::pass_throttle((int)$rule->id, (int)$user->id, $gap, $DB)) {
                $this->cancel($q, 'throttle_hit(' . $gap . 's)');
                continue;
            }

            // ساخت متن از قالب
            $payload = json_decode((string)$q->payload, true) ?: [];
            $text    = \local_fanavar_notify\api\templater::build($rule->template, $user, $course, $payload);

            // ارسال
            $res  = \local_fanavar_notify\api\sender::send_sms($mobile, $text);
            $http = (int)($res['http_code'] ?? 0);
            $resp = (string)($res['response'] ?? '');

            // ثبت لاگ ارسال
            $log = (object)[
                'queueid'  => $q->id,
                'httpcode' => $http,
                'response' => mb_strimwidth($resp, 0, 2000, '…', 'UTF-8'),
                'sentat'   => $now,
            ];
            $DB->insert_record('local_fnotify_log', $log);

            // بروزرسانی وضعیت صف
            if ($http >= 200 && $http < 300) {
                $q->status       = 'sent';
                $q->err          = null;
                \local_fanavar_notify\util::debug("sent q#{$q->id} user#{$user->id} rule#{$rule->id}");
            } else {
                // روی pending بماند تا retry شود
                $q->status       = 'pending';
                $q->trycount     = ((int)$q->trycount) + 1;
                $q->err          = 'send_failed http=' . $http;
                \local_fanavar_notify\util::debug("fail q#{$q->id} http=$http resp=" . substr($resp,0,120));
            }
            $q->timemodified = $now;
            $DB->update_record('local_fnotify_queue', $q);
        }
    }

    private function cancel(\stdClass $q, string $reason): void {
        global $DB;
        $q->status       = 'cancelled';
        $q->err          = $reason;
        $q->timemodified = time();
        $DB->update_record('local_fnotify_queue', $q);
        \local_fanavar_notify\util::debug("cancel q#{$q->id} reason=$reason user#{$q->userid} course#{$q->courseid}");
    }

    /**
     * If this user/rule has a SENT entry within last $seconds, do not send.
     */
    private static function pass_throttle(int $ruleid, int $userid, int $seconds, \moodle_database $DB): bool {
        if ($seconds <= 0) return true;
        $since = time() - $seconds;
        $sql = "SELECT 1
                  FROM {local_fnotify_queue} q
                  JOIN {local_fnotify_log}   l ON l.queueid = q.id
                 WHERE q.ruleid = :r AND q.userid = :u
                   AND q.status = 'sent' AND l.sentat >= :s";
        return !$DB->record_exists_sql($sql, ['r'=>$ruleid, 'u'=>$userid, 's'=>$since]);
    }
}
