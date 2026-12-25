<?php
defined('MOODLE_INTERNAL') || die();

class local_smsir_observer {

    // ✅ وقتی کاربر جدید ساخته می‌شود
    public static function user_created($event) {
        global $DB;
        $user = $DB->get_record('user', ['id' => $event->objectid]);
        if (!empty($user->phone1)) {
            self::send_sms($user->phone1, "🎉 خوش آمدید {$user->firstname}! حساب شما با موفقیت ایجاد شد.");
        }
    }

    // ✅ وقتی کاربر در دوره‌ای ثبت‌نام می‌شود
    public static function user_enrolled($event) {
        global $DB;
        $user = $DB->get_record('user', ['id' => $event->relateduserid]);
        $course = $DB->get_record('course', ['id' => $event->courseid]);
        if (!empty($user->phone1)) {
            self::send_sms($user->phone1, "📘 شما در دوره '{$course->fullname}' ثبت‌نام شدید.");
        }
    }

    // ✅ وقتی کاربر به گروه یا کلاس اضافه می‌شود
    public static function group_member_added($event) {
        global $DB;
        $user = $DB->get_record('user', ['id' => $event->relateduserid]);
        $group = $DB->get_record('groups', ['id' => $event->objectid]);
        if (!empty($user->phone1)) {
            self::send_sms($user->phone1, "👥 شما به گروه '{$group->name}' اضافه شدید.");
        }
    }

    // 📨 تابع ارسال پیامک
    private static function send_sms($mobile, $message) {
        $apikey = 'QQKQqd4nQ9pqIf2Nx5bqgGvdpmNq5RQeJegqghMDQqCirgbc';
        $url = 'https://api.sms.ir/v1/send';
        $postData = [
            "mobileNumbers" => [$mobile],
            "messages" => [$message],
            "lineNumber" => "30007732000000"
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "x-api-key: $apikey"
            ],
            CURLOPT_POSTFIELDS => json_encode($postData),
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        mtrace("📤 ارسال پیامک به {$mobile}: {$response}");
    }
}
