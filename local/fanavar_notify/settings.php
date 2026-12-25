<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // صفحه تنظیمات پلاگین
    $settings = new admin_settingpage('local_fanavar_notify',
        get_string('pluginname', 'local_fanavar_notify'));

    // افزودن به درخت ادمین
    $ADMIN->add('localplugins', $settings);

    // گزینه‌ها
    if ($ADMIN->fulltree) {
        // تعداد پردازش در هر اجرای کرون
        $settings->add(new admin_setting_configtext(
            'local_fanavar_notify/batchsize',
            get_string('batchsize', 'local_fanavar_notify'),
            get_string('batchsize_desc', 'local_fanavar_notify'),
            200,
            PARAM_INT
        ));

        // ایمیل جایگزین هنگام خطای SMS
        $settings->add(new admin_setting_configcheckbox(
            'local_fanavar_notify/enableemailfallback',
            get_string('enableemailfallback', 'local_fanavar_notify'),
            get_string('enableemailfallback_desc', 'local_fanavar_notify'),
            0
        ));

        // انتخاب روش ارسال SMS
        $settings->add(new admin_setting_configselect(
            'local_fanavar_notify/smssender',
            get_string('smssender', 'local_fanavar_notify'),
            get_string('smssender_desc', 'local_fanavar_notify'),
            'auth_mobile',
            [
                'auth_mobile' => 'Auth Mobile (Borka)',
                'custom_api'  => 'Custom API',
            ]
        ));

        // حالت دیباگ (mtrace + error_log)
        $settings->add(new admin_setting_configcheckbox(
            'local_fanavar_notify/debugmode',
            'Debug mode',
            'Log reasons to error_log and cron output (mtrace).',
            1
        ));

        // ترتیب اولویت فیلد موبایل
        $settings->add(new admin_setting_configtext(
            'local_fanavar_notify/mobilepriority',
            'Mobile fields priority',
            'Comma separated: choose order of fields to read mobile from (e.g. phone1,phone2,username).',
            'phone1,phone2,username',
            PARAM_RAW_TRIMMED
        ));
    }
}
