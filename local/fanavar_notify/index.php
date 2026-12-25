<?php
require('../../config.php');
require_login();

$context = context_system::instance();
require_capability('local/fanavar_notify:manage', $context);

$PAGE->set_url(new moodle_url('/local/fanavar_notify/index.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_fanavar_notify'));
$PAGE->set_heading(get_string('pluginname', 'local_fanavar_notify'));

global $DB;

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$ruleid = optional_param('id', 0, PARAM_INT);

// Toggle enable/disable.
if ($action === 'toggle' && $ruleid && confirm_sesskey()) {
    $r = $DB->get_record('local_fnotify_rules', ['id' => $ruleid], '*', MUST_EXIST);
    $r->enabled = $r->enabled ? 0 : 1;
    $r->timemodified = time();
    $DB->update_record('local_fnotify_rules', $r);
    redirect(new moodle_url('/local/fanavar_notify/index.php'));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('rules_heading', 'local_fanavar_notify'));

// Add button.
$addurl = new moodle_url('/local/fanavar_notify/rule_edit.php');
echo html_writer::div(
    html_writer::link($addurl, get_string('addrule', 'local_fanavar_notify'), ['class' => 'btn btn-primary']),
    'mb-3'
);

// Rules table.
$rules = $DB->get_records('local_fnotify_rules', null, 'id DESC');

$table = new html_table();
$table->head = [
    'ID',
    get_string('enabled', 'core'),
    get_string('name'),
    get_string('trigger', 'local_fanavar_notify'),
    get_string('channel', 'local_fanavar_notify'),
    get_string('throttle', 'local_fanavar_notify'),
    get_string('lastmodified', 'local_fanavar_notify'),
    get_string('actions')
];
$table->attributes['class'] = 'generaltable';

foreach ($rules as $r) {
    $edit = html_writer::link(
        new moodle_url('/local/fanavar_notify/rule_edit.php', ['id' => $r->id]),
        get_string('edit')
    );
    $toggle = html_writer::link(
        new moodle_url('/local/fanavar_notify/index.php', ['action' => 'toggle', 'id' => $r->id, 'sesskey' => sesskey()]),
        $r->enabled ? get_string('disable') : get_string('enable')
    );
    $del = html_writer::link(
        new moodle_url('/local/fanavar_notify/rule_delete.php', ['id' => $r->id, 'sesskey' => sesskey()]),
        get_string('delete')
    );

    $table->data[] = [
        $r->id,
        $r->enabled ? get_string('yes') : get_string('no'),
        format_string($r->name),
        s($r->eventkey),                 // <-- changed from trigger
        s($r->channel),
        (int)$r->throttle,
        userdate($r->timemodified),
        $edit . ' | ' . $toggle . ' | ' . $del
    ];
}

echo html_writer::table($table);

// (Optional) Logs link placeholder.
$logsurl = new moodle_url('/local/fanavar_notify/logs.php');
echo html_writer::div(
    html_writer::link($logsurl, get_string('viewlogs', 'local_fanavar_notify')),
    'mt-3'
);

echo $OUTPUT->footer();
