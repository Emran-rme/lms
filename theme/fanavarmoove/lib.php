<?php
defined('MOODLE_INTERNAL') || die();

function theme_fanavarmoove_get_main_scss_content($theme) {
    $scss = '';
    if (function_exists('theme_boost_get_main_scss_content')) {
        $scss = theme_boost_get_main_scss_content($theme);
    }
    $preset = __DIR__ . '/scss/preset/vazir.scss';
    if (is_readable($preset)) {
        $scss .= "\n/* fanavarmoove preset (vazir) */\n";
        $scss .= file_get_contents($preset);
    }
    $extra = theme_fanavarmoove_get_extra_scss($theme);
    if (!empty($extra)) {
        $scss .= "\n/* fanavarmoove extra */\n" . $extra;
    }
    return $scss;
}

function theme_fanavarmoove_get_pre_scss($theme) {
    $vars = [];
    $bgurl = function_exists('theme_get_setting') ? \theme_get_setting('login_bgurl', 'fanavarmoove') : '';
    $logourl = function_exists('theme_get_setting') ? \theme_get_setting('login_logo_url', 'fanavarmoove') : '';
    $copyright = function_exists('theme_get_setting') ? \theme_get_setting('copyright_html', 'fanavarmoove') : '';
    $vars[] = '$login-bg-url: "' . str_replace('"', '\"', (string)$bgurl) . '";';
    $vars[] = '$login-logo-url: "' . str_replace('"', '\"', (string)$logourl) . '";';
    $vars[] = '$custom-copyright-html: "' . str_replace('"', '\"', (string)$copyright) . '";';
    return implode("\n", $vars) . "\n";
}

function theme_fanavarmoove_get_extra_scss($theme) {
    $out = '';
    $extra = __DIR__ . '/scss/extra.scss';
    if (is_readable($extra)) {
        $out .= file_get_contents($extra);
    }
    return $out;
}
