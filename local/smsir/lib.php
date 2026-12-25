<?php
defined('MOODLE_INTERNAL') || die();

/**
 * تابع ارسال پیامک از طریق SMS.ir
 */
function local_smsir_send_sms($mobile, $message) {
    global $CFG;

    // گرفتن تنظیمات از تنظیمات افزونه
    $apikey = get_config('local_smsir', 'apikey');
    $templateid = get_config('local_smsir', 'templateid');

    if (empty($apikey) || empty($templateid)) {
        error_log('❌ SMSIR: تنظیمات API یا Template ID تنظیم نشده است.');
        return false;
    }

    // آماده‌سازی داده‌ها
    $url = 'https://api.sms.ir/v1/send/verify';
    $postData = [
        "mobile" => $mobile,
        "templateId" => (int)$templateid,
        "parameters" => [
            ["name" => "code", "value" => $message]
        ]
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

    error_log("📨 SMSIR response: " . $response);
    return $response;
}
