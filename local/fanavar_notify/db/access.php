<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // اجازه مدیریت قوانین/تنظیمات پلاگین
    'local/fanavar_notify:manage' => [
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'manager' => CAP_ALLOW,   // نقش Manager به‌صورت پیش‌فرض دارد
        ],
        // اگر می‌خواهی به معلم‌ها هم بدی، این را اضافه کن (اختیاری):
        // 'clonepermissionsfrom' => 'moodle/site:config',
    ],
];
