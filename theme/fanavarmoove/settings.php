<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $name = 'theme_fanavarmoove/login_bgurl';
    $title = get_string('login_bgurl', 'theme_fanavarmoove');
    $desc = get_string('login_bgurl_desc', 'theme_fanavarmoove');
    $setting = new admin_setting_configtext($name, $title, $desc, '', PARAM_URL);
    $settings->add($setting);

    $name = 'theme_fanavarmoove/login_logo_url';
    $title = get_string('login_logo_url', 'theme_fanavarmoove');
    $desc = get_string('login_logo_url_desc', 'theme_fanavarmoove');
    $setting = new admin_setting_configtext($name, $title, $desc, '', PARAM_URL);
    $settings->add($setting);

    $name = 'theme_fanavarmoove/copyright_html';
    $title = get_string('copyright_html', 'theme_fanavarmoove');
    $desc = get_string('copyright_html_desc', 'theme_fanavarmoove');
    $setting = new admin_setting_confightmleditor($name, $title, $desc, '<span>© ' . date('Y') . ' Your Company</span>');
    $settings->add($setting);
}
