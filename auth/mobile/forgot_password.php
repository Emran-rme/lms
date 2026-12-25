<?php


require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/authlib.php');
require_once('forgot_password_form.php');

$token = optional_param('token', false, PARAM_ALPHANUM);
$tempcode = optional_param('tempcode', false, PARAM_ALPHANUM);
$password = optional_param('password', false, PARAM_ALPHANUM);
$username = optional_param('username', false, PARAM_ALPHANUM);

if ($password && $tempcode && $username) {
    if (!$user = $DB->get_record('user', ['username' => $username])) {
        print_error('auth_mobile_user_does_not_exists', 'auth_mobile');
    }

    if ($record = $DB->get_record('mobile_registration', array('mobile' => $username))) {
        if ($record->temp_password != $tempcode) {
            redirect('/auth/mobile/forgot_password.php', get_string('bad_code', 'auth_mobile'));
        }
    } else {
        redirect('/auth/mobile/forgot_password.php', get_string('bad_code', 'auth_mobile'));
    }

    $user->password = hash_internal_user_password($password);
    $DB->update_record('user', $user);
    redirect('/login');
}

$PAGE->set_url('/auth/mobile/forgot_password.php');
$systemcontext = context_system::instance();
$PAGE->set_context($systemcontext);

// setup text strings
$strforgotten = get_string('passwordforgotten');
$strlogin = get_string('login');

$PAGE->navbar->add($strlogin, get_login_url());
$PAGE->navbar->add($strforgotten);
$PAGE->set_title($strforgotten);
$PAGE->set_heading($COURSE->fullname);

$check_url = true;
if (function_exists('str_contains')) {
    $check_url = str_contains($CFG->forgottenpasswordurl, '/auth/mobile/forgot_password.php');
} else {
    $check_url = (strpos($CFG->forgottenpasswordurl, '/auth/mobile/forgot_password.php') !== false) ? true : false;
}

// if alternatepasswordurl is defined, then we'll just head there
if (!empty($CFG->forgottenpasswordurl) && !$check_url) {
    redirect($CFG->forgottenpasswordurl);
}

// if you are logged in then you shouldn't be here!
if (isloggedin() and !isguestuser()) {
    redirect($CFG->wwwroot . '/index.php', get_string('loginalready'), 5);
}

// Fetch the token from the session, if present, and unset the session var immediately.
$tokeninsession = false;
if (!empty($SESSION->password_reset_token)) {
    $token = $SESSION->password_reset_token;
    unset($SESSION->password_reset_token);
    $tokeninsession = true;
}

//global $OUTPUT, $PAGE;
$mform = new login_forgot_password_form();

if ($mform->is_cancelled()) {
    redirect(get_login_url());
}
// DISPLAY FORM.

echo $OUTPUT->header();
echo $OUTPUT->box(get_string('passwordforgotteninstructions2'), 'generalbox boxwidthnormal boxaligncenter');
$mform->display();

echo $OUTPUT->footer();
