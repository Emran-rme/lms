<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_fanavar_notify_install(): bool {
    global $DB;
    if (!$DB->record_exists('local_fnotify_rules', [])) {
        $now = time();
        $rec = (object)[
            'enabled'      => 1,
            'name'         => 'Welcome on enrol',
            'eventkey'     => 'event_user_enrolled',
            'conditions'   => json_encode(['courseids'=>[]], JSON_UNESCAPED_UNICODE),
            'channel'      => 'sms',
            'template'     => '{fullname} عزیز، ثبت‌نام شما در {coursename} انجام شد. ورود: {wwwroot}',
            'throttle'     => 43200,
            'timecreated'  => $now,
            'timemodified' => $now,
        ];
        $DB->insert_record('local_fnotify_rules', $rec);
    }
    return true;
}
