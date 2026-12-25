<?php
require('../../config.php');
require_login();

$context = context_system::instance();
require_capability('local/fanavar_notify:manage', $context);

$ruleid = optional_param('id', 0, PARAM_INT);

$PAGE->set_url(new moodle_url('/local/fanavar_notify/rule_edit.php', ['id' => $ruleid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_fanavar_notify'));
$PAGE->set_heading(get_string('pluginname', 'local_fanavar_notify'));

require_once($CFG->dirroot . '/local/fanavar_notify/classes/form/rule_form.php');

global $DB;

$rule = $ruleid ? $DB->get_record('local_fnotify_rules', ['id' => $ruleid], '*', MUST_EXIST) : null;

$mform = new \local_fanavar_notify\form\rule_form(null, ['rule' => $rule]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/fanavar_notify/index.php'));
} else if ($data = $mform->get_data()) {
    require_sesskey();

    $rec = new stdClass();
    $rec->enabled      = empty($data->enabled) ? 0 : 1;
    $rec->name         = trim($data->name);
    $rec->eventkey     = $data->trigger;
    $rec->conditions   = trim($data->conditions ?? '{}');
    $rec->channel      = $data->channel;
    $rec->template     = $data->template;
    $rec->throttle     = (int)($data->throttle ?? 0);
    $rec->timemodified = time();

    if (!empty($data->id)) {
        // EDIT
        $rec->id = (int)$data->id;
        $DB->update_record('local_fnotify_rules', $rec);
    } else {
        // CREATE
        $rec->timecreated = time();
        $rec->id = $DB->insert_record('local_fnotify_rules', $rec);
    }

    redirect(new moodle_url('/local/fanavar_notify/index.php'));
}

echo $OUTPUT->header();
echo $OUTPUT->heading($rule ? get_string('editrule', 'local_fanavar_notify') : get_string('addrule', 'local_fanavar_notify'));
$mform->display();
echo $OUTPUT->footer();
