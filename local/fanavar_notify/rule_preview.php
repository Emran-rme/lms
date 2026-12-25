<?php
require('../../config.php');
require_login();
require_sesskey();

$context = context_system::instance();
require_capability('local/fanavar_notify:manage', $context);

$template = required_param('template', PARAM_RAW_TRIMMED);

// دادهٔ نمونه: مدیر فعلی + یک کورس تصادفی (اگر هست)
global $DB, $USER, $CFG;
$user = $DB->get_record('user', ['id'=>$USER->id], 'id,firstname,lastname,username,email');
$course = $DB->get_records('course', null, 'id ASC', 'id,fullname,shortname', 0, 1);
$course = $course ? array_values($course)[0] : (object)['fullname'=>'(Course)','shortname'=>'(SHORT)'];

require_once(__DIR__.'/classes/api/templater.php');
$txt = \local_fanavar_notify\api\templater::build($template, $user, $course, []);
echo s($txt);
