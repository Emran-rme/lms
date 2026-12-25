<?php
namespace local_fanavar_notify\task;

defined('MOODLE_INTERNAL') || die();

class build_digest extends \core\task\scheduled_task {

    public function get_name() {
        return 'Build notify digests (T-1d reminders)';
    }

    public function execute() {
        global $DB;

        $now  = time();
        // پنجره امن: 22..26 ساعت آینده
        $from = $now + 22 * 3600;
        $to   = $now + 26 * 3600;

        \local_fanavar_notify\util::debug("build_digest: window=" . userdate($from) . " → " . userdate($to));

        // ---------- 1) Quiz: 1 روز مانده تا شروع ----------
        $rulesQuiz = $DB->get_records('local_fnotify_rules', [
            'enabled'  => 1,
            'eventkey' => 'schedule_quiz_open_minus1d'
        ]);
        if ($rulesQuiz) {
            $quizzes = $DB->get_records_select('quiz',
                'timeopen IS NOT NULL AND timeopen > 0 AND timeopen BETWEEN :f AND :t',
                ['f' => $from, 't' => $to], '', 'id,course,name,timeopen');
            \local_fanavar_notify\util::debug("build_digest: quiz candidates=" . count($quizzes));

            foreach ($quizzes as $qz) {
                $cm = get_coursemodule_from_instance('quiz', $qz->id, $qz->course, false, IGNORE_MISSING);
                if (!$cm) { \local_fanavar_notify\util::debug("quiz#{$qz->id} cm not found"); continue; }

                // ✅ کانتکست صحیح
                $ctx = \context_module::instance($cm->id);

                // ✅ فعلاً بدون فیلتر capability همه ثبت‌نام‌ها را بگیر
                $students = get_enrolled_users($ctx);
                \local_fanavar_notify\util::debug("quiz#{$qz->id} students=" . count($students));

                foreach ($students as $u) {
                    foreach ($rulesQuiz as $rule) {
                        if (!\local_fanavar_notify\rule\evaluator::match($rule, $u->id, $qz->course)) continue;
                        self::enqueue($rule, $u->id, $qz->course, [
                            'variables' => [
                                'quizname' => $qz->name,
                                'openat'   => userdate($qz->timeopen, get_string('strftimedatetime')),
                            ],
                        ]);
                    }
                }
            }
        }

        // ---------- 2) Assign: 1 روز مانده تا پایان ----------
        $rulesAssign = $DB->get_records('local_fnotify_rules', [
            'enabled'  => 1,
            'eventkey' => 'schedule_assign_due_minus1d'
        ]);
        if ($rulesAssign) {
            $assigns = $DB->get_records_select('assign',
                'duedate IS NOT NULL AND duedate > 0 AND duedate BETWEEN :f AND :t',
                ['f' => $from, 't' => $to], '', 'id,course,name,duedate');
            \local_fanavar_notify\util::debug("build_digest: assign candidates=" . count($assigns));

            foreach ($assigns as $as) {
                $cm = get_coursemodule_from_instance('assign', $as->id, $as->course, false, IGNORE_MISSING);
                if (!$cm) { \local_fanavar_notify\util::debug("assign#{$as->id} cm not found"); continue; }

                $ctx = \context_module::instance($cm->id);
                $students = get_enrolled_users($ctx);
                \local_fanavar_notify\util::debug("assign#{$as->id} students=" . count($students));

                foreach ($students as $u) {
                    foreach ($rulesAssign as $rule) {
                        if (!\local_fanavar_notify\rule\evaluator::match($rule, $u->id, $as->course)) continue;
                        self::enqueue($rule, $u->id, $as->course, [
                            'variables' => [
                                'assignname' => $as->name,
                                'dueat'      => userdate($as->duedate, get_string('strftimedatetime')),
                            ],
                        ]);
                    }
                }
            }
        }
    }

    private static function enqueue($rule, int $userid, int $courseid, array $payload): void {
        global $DB;
        $rec = (object)[
            'ruleid'       => $rule->id,
            'userid'       => $userid,
            'courseid'     => $courseid,
            'payload'      => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'status'       => 'pending',
            'trycount'     => 0,
            'timecreated'  => time(),
            'timemodified' => time(),
        ];
        $DB->insert_record('local_fnotify_queue', $rec);
        \local_fanavar_notify\util::debug("enqueue: rule#{$rule->id} user#{$userid} course#{$courseid}");
    }
}
