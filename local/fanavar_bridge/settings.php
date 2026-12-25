<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) { // Only show to site admins.
    $settings = new admin_settingpage(
        'local_fanavar_bridge',
        get_string('pluginname', 'local_fanavar_bridge')
    );

    $settings->add(new admin_setting_heading(
        'local_fanavar_bridge_heading',
        'تنظیمات پیامک داخلی',
        'اتصال به سرویس احراز هویت موبایل (auth_mobile) برای ارسال پیامک درون مودل'
    ));

    $settings->add(new admin_setting_configtext(
        'local_fanavar_bridge/sendername',
        'نام فرستنده (اختیاری)',
        'اگر بخواهید پیام‌ها با نام مشخصی ثبت شوند.',
        '',
        PARAM_TEXT
    ));

    $ADMIN->add('localplugins', $settings);
}
