<?php
namespace local_fanavar_notify;

defined('MOODLE_INTERNAL') || die();

class observer {

    /**
     * کاربر در یک درس ثبت‌نام شد (event: \core\event\user_enrolment_created)
     */
    public static function user_enrolment_created(\core\event\user_enrolment_created $event): void {
        global $DB;

        $data     = $event->get_data();
        $userid   = (int)($data['relateduserid'] ?? 0);
        $courseid = (int)($data['courseid'] ?? 0);
        if (!$userid || !$courseid) { return; }

        $rules = \local_fanavar_notify\rule\repository::get_enabled_by_trigger('event_user_enrolled');

        foreach ($rules as $rule) {
            if (!\local_fanavar_notify\rule\evaluator::match($rule, $userid, $courseid)) {
                continue;
            }

            // سازندهٔ پیام می‌تواند از enrolledby هم استفاده کند
            $enrolledby = '';
            if (!empty($data['userid'])) {
                $by = $DB->get_record('user', ['id' => (int)$data['userid']], 'id,firstname,lastname', IGNORE_MISSING);
                if ($by) { $enrolledby = fullname($by); }
            }

            self::enqueue($rule, $userid, $courseid, [
                'variables' => [
                    'event'      => 'user_enrolled',
                    'enrolledby' => $enrolledby,
                ],
            ]);
        }
    }

    /**
     * استاد روی تکلیف نظر ثبت کرد (event: \core\event\comment_created)
     * فقط کامنت‌های مربوط به assign/assignfeedback_comments را هدف می‌گیریم
     * و فقط اگر نویسنده قابلیت grade روی آن تکلیف داشته باشد (استاد).
     */
    public static function assign_comment_created(\core\event\comment_created $event): void {
        global $DB;

        $data = $event->get_data();

        $component = (string)($data['component'] ?? '');
        if ($component !== 'assign' && $component !== 'assignfeedback_comments') {
            return;
        }

        $cmid = (int)($data['contextinstanceid'] ?? 0);
        if (!$cmid) { return; }

        $cm = get_coursemodule_from_id('assign', $cmid, 0, false, IGNORE_MISSING);
        if (!$cm) { return; }

        $ctx      = \context_module::instance($cm->id);
        $authorid = (int)($data['userid'] ?? 0);

        // فقط اگر نویسنده استاد/دارای مجوز نمره‌دهی باشد
        if (!$authorid || !has_capability('mod/assign:grade', $ctx, $authorid)) {
            return;
        }

        // گیرنده: دانشجوی صاحب submission (اگر مودل این فیلد را داده باشد)
        $targetuserid = (int)($data['relateduserid'] ?? 0);
        if (!$targetuserid) { return; }

        $rules = \local_fanavar_notify\rule\repository::get_enabled_by_trigger('event_assign_comment_by_teacher');

        $assignname = $DB->get_field('assign', 'name', ['id' => $cm->instance]) ?: '';
        $teacher    = '';
        $t = $DB->get_record('user', ['id' => $authorid], 'id,firstname,lastname', IGNORE_MISSING);
        if ($t) { $teacher = fullname($t); }

        foreach ($rules as $rule) {
            if (!\local_fanavar_notify\rule\evaluator::match($rule, $targetuserid, $cm->course)) {
                continue;
            }
            self::enqueue($rule, $targetuserid, $cm->course, [
                'variables' => [
                    'assignname' => $assignname,
                    'teacher'    => $teacher,
                ],
            ]);
        }
    }

    /**
     * ثبت/به‌روزرسانی نمره (event: \core\event\grade_updated)
     * فقط آیتم‌های مربوط به quiz و assign.
     */
    public static function grade_updated(\core\event\grade_updated $event): void {
        $data  = $event->get_data();
        $other = $data['other'] ?? [];

        $itemmodule = (string)($other['itemmodule'] ?? '');
        if ($itemmodule !== 'quiz' && $itemmodule !== 'assign') {
            return;
        }

        $userid   = (int)($other['userid'] ?? 0);
        $courseid = (int)($other['courseid'] ?? 0);
        if (!$userid || !$courseid) { return; }

        $trigger = ($itemmodule === 'quiz')
            ? 'event_grade_updated_quiz'
            : 'event_grade_updated_assign';

        $rules = \local_fanavar_notify\rule\repository::get_enabled_by_trigger($trigger);

        $itemname   = (string)($other['itemname'] ?? $itemmodule);
        $finalgrade = $other['finalgrade'] ?? null;
        $grademax   = $other['grademax'] ?? null;

        foreach ($rules as $rule) {
            if (!\local_fanavar_notify\rule\evaluator::match($rule, $userid, $courseid)) {
                continue;
            }
            self::enqueue($rule, $userid, $courseid, [
                'variables' => [
                    'itemname'   => $itemname,
                    'finalgrade' => $finalgrade,
                    'grademax'   => $grademax,
                ],
            ]);
        }
    }

    /** افزودن به صف ارسال */
    private static function enqueue($rule, int $userid, int $courseid, array $payload): void {
        global $DB;
        $rec = (object)[
            'ruleid'       => (int)$rule->id,
            'userid'       => $userid,
            'courseid'     => $courseid,
            'payload'      => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'status'       => 'pending',
            'trycount'     => 0,
            'timecreated'  => time(),
            'timemodified' => time(),
        ];
        $DB->insert_record('local_fnotify_queue', $rec);
    }
}
