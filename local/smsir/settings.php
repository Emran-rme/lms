<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_smsir', get_string('pluginname', 'local_smsir'));

    $settings->add(new admin_setting_configtext(
        'local_smsir/apikey',
        'API Key',
        'کلید API دریافتی از پنل sms.ir را وارد کنید',
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_smsir/templateid',
        'Template ID',
        'شماره قالب تأیید شده در سامانه sms.ir',
        '',
        PARAM_INT
    ));

    $ADMIN->add('localplugins', $settings);
}
