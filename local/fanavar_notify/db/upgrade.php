<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_fanavar_notify_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    // 2025102200: rename 'trigger' -> 'eventkey' and reindex.
    if ($oldversion < 2025102200) {
        $table = new xmldb_table('local_fnotify_rules');

        // اگر ستون trigger وجود دارد، به eventkey تغییر نام بده.
        $oldfield = new xmldb_field('trigger', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null, 'name');
        if ($dbman->field_exists($table, $oldfield)) {
            // حذف ایندکس قدیمی (اگر وجود دارد).
            $oldindex = new xmldb_index('trigger_idx', XMLDB_INDEX_NOTUNIQUE, ['trigger']);
            if ($dbman->index_exists($table, $oldindex)) {
                $dbman->drop_index($table, $oldindex);
            }
            // تغییر نام ستون.
            $dbman->rename_field($table, $oldfield, 'eventkey');
        }

        // ایندکس جدید روی eventkey بساز.
        $newindex = new xmldb_index('eventkey_idx', XMLDB_INDEX_NOTUNIQUE, ['eventkey']);
        if (!$dbman->index_exists($table, $newindex)) {
            $dbman->add_index($table, $newindex);
        }

        // سیِد قانون پیش‌فرض اگر نبود (بر اساس eventkey جدید).
        if (!$DB->record_exists('local_fnotify_rules', ['eventkey' => 'event_user_enrolled'])) {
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

        upgrade_plugin_savepoint(true, 2025102200, 'local', 'fanavar_notify');
    }

    return true;
}
