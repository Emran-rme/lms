<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Scheduled tasks for local_fanavar_notify
 */
$tasks = [
    // صف ارسال پیام‌ها
    [
        'classname' => 'local_fanavar_notify\task\process_queue',
        'blocking'  => 0,
        'minute'    => '*/5',   // هر 5 دقیقه
        'hour'      => '*',
        'day'       => '*',
        'dayofweek' => '*',
        'month'     => '*',
    ],

    // ساخت آیتم‌های زمان‌محور (T-1d برای آزمون/تکلیف)
    [
        'classname' => 'local_fanavar_notify\task\build_digest',
        'blocking'  => 0,
        'minute'    => '*/15',  // هر 15 دقیقه (نه فقط دقیقه 15 هر ساعت)
        'hour'      => '*',
        'day'       => '*',
        'dayofweek' => '*',
        'month'     => '*',
    ],
];
