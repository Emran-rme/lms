<?php

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../config.php');
global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once($CFG->dirroot . '/user/editlib.php');

class login_forgot_password_form extends moodleform
{

    /**
     * Define the forgot password form.
     */
    function definition()
    {
        global $USER, $PAGE;
        $PAGE->requires->jquery();
        $PAGE->requires->js($CFG->wwwroot . '/auth/mobile/UI/handler.js');


        $mform = $this->_form;

        $mform->addElement('header', 'searchbymobile', get_string('searchbymobile', 'auth_mobile'), '');

        $purpose = user_edit_map_field_purpose($USER->id, 'username');
        $mform->addElement('text', 'username', get_string('username', 'auth_mobile'), 'maxlength="11" minlength="11" size="20"' . $purpose);
        $mform->setType('username', PARAM_RAW);

        $mform->addElement('button', 'code', get_string('request_code', 'auth_mobile'), 'onclick="sendPassword()"');
        $mform->addElement('text', 'tempcode', get_string('sent_code', 'auth_mobile'), 'maxlength="6" minlength="6" size="12"');
        $mform->setType('tempcode', PARAM_RAW);
        $mform->addRule('tempcode', get_string('missingtempcode','auth_mobile'), 'required', null, 'client');

        if (!empty($CFG->passwordpolicy)){
            $mform->addElement('static', 'passwordpolicyinfo', '', print_password_policy());
        }
        $mform->addElement('password', 'password', get_string('password'), 'maxlength="32" size="12"');
        $mform->setType('password', core_user::get_property_type('password'));
        $mform->addRule('password', get_string('missingpassword'), 'required', null, 'client');

        $submitlabel = get_string('change', 'auth_mobile');
        $mform->addElement('submit', 'submitbutton', $submitlabel);
    }

    /**
     * Validate user input from the forgot password form.
     * @param array $data array of submitted form fields.
     * @param array $files submitted with the form.
     * @return array errors occuring during validation.
     */
    function validation($data, $files)
    {
        return parent::validation($data, $files);
    }
}
