<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Fanavar Notify';

$string['rules_heading'] = 'Notification rules';
$string['addrule'] = 'Add rule';
$string['editrule'] = 'Edit rule';
$string['actions'] = 'Actions';
$string['viewlogs'] = 'View delivery logs';
$string['lastmodified'] = 'Last modified';

$string['field_enabled'] = 'Enabled';
$string['field_name'] = 'Name';

$string['trigger'] = 'Trigger (event)';
$string['channel'] = 'Channel';
$string['template'] = 'Message template';
$string['conditions'] = 'Conditions (simple JSON)';
$string['conditions_help'] = 'Currently only courseids are supported. Example: {"courseids":[2,5,9]}';
$string['throttle'] = 'Min repeat gap (seconds per user/rule)';
$string['throttle_help'] = 'E.g. 43200 means only once every 12 hours per user per rule.';

$string['trig_user_enrolled'] = 'User enrolled to a course';

$string['hint_template_vars'] = 'Available variables: {fullname}, {firstname}, {lastname}, {username}, {coursename}, {shortname}, {wwwroot}, {date}, {time}';
$string['preview_hint'] = 'Preview: as you type your template, a sample message appears below.';

$string['batchsize'] = 'Batch size';
$string['batchsize_desc'] = 'Maximum messages processed per cron run.';
$string['enableemailfallback'] = 'Email fallback';
$string['enableemailfallback_desc'] = 'If SMS fails, send an email instead.';
$string['smssender'] = 'SMS sender';
$string['smssender_desc'] = 'Choose SMS provider (Auth Mobile/Borka or a custom API).';

$string['yes'] = 'Yes';
$string['no'] = 'No';
$string['enable'] = 'Enable';
$string['disable'] = 'Disable';
$string['delete'] = 'Delete';
$string['edit'] = 'Edit';
$string['savechanges'] = 'Save changes';
$string['cancel'] = 'Cancel';
$string['viewlogs'] = 'View delivery logs';
$string['recommended'] = 'Suggested variables:';

