<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    // وقتی کاربر جدید ثبت‌نام می‌کند
    [
        'eventname' => '\core\event\user_created',
        'callback'  => 'local_smsir_observer::user_created',
    ],
    // وقتی کاربر در یک دوره ثبت‌نام می‌شود
    [
        'eventname' => '\core\event\user_enrolled',
        'callback'  => 'local_smsir_observer::user_enrolled',
    ],
    // وقتی کاربر به گروه یا کلاس اضافه می‌شود
    [
        'eventname' => '\core\event\group_member_added',
        'callback'  => 'local_smsir_observer::group_member_added',
    ],
];
