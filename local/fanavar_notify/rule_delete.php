<?php
require('../../config.php');
require_login();
$context = context_system::instance();
require_capability('local/fanavar_notify:manage', $context);

$id = required_param('id', PARAM_INT);
require_sesskey();

$rule = $DB->get_record('local_fnotify_rules', ['id'=>$id], '*', MUST_EXIST);

$confirm = optional_param('confirm', 0, PARAM_BOOL);
$baseurl = new moodle_url('/local/fanavar_notify/rule_delete.php', ['id'=>$id, 'sesskey'=>sesskey()]);
if (!$confirm) {
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirm_delete_rule','local_fanavar_notify', format_string($rule->name)),
        new moodle_url($baseurl, ['confirm'=>1]),
        new moodle_url('/local/fanavar_notify/index.php')
    );
    echo $OUTPUT->footer();
    exit;
}

$DB->delete_records('local_fnotify_rules', ['id'=>$id]);
redirect(new moodle_url('/local/fanavar_notify/index.php'));
