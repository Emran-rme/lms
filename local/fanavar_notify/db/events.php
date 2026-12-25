<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Event observers for local_fanavar_notify.
 */
$observers = [
    // ثبت‌نام کاربر در درس
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback'  => '\local_fanavar_notify\observer::user_enrolment_created',
        'internal'  => false,
        'priority'  => 9999,
    ],

    // ثبت نظر روی تکلیف (در observer فیلتر می‌کنیم فقط کامنت‌های assign/assignfeedback_comments)
    [
        'eventname' => '\core\event\comment_created',
        'callback'  => '\local_fanavar_notify\observer::assign_comment_created',
        'internal'  => false,
        'priority'  => 9999,
    ],

    // ثبت/به‌روزرسانی نمره (در observer فیلتر می‌کنیم فقط آیتم‌های quiz و assign)
    [
        'eventname' => '\core\event\grade_updated',
        'callback'  => '\local_fanavar_notify\observer::grade_updated',
        'internal'  => false,
        'priority'  => 9999,
    ],
];
