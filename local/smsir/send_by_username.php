<?php
define('CLI_SCRIPT', true);
require_once('/var/www/html/config.php');

$username = 'm.ashkbous';
$message  = 'سلام! حساب کاربری شما در سامانه LMS فعال است.'; // پیام دلخواه

$user = $DB->get_record('user', ['username' => $username]);
if (!$user) die("❌ کاربری با این یوزرنیم پیدا نشد.\n");

$mobile = $user->phone2 ?: $user->phone1;
if (empty($mobile)) die("❌ شماره موبایل برای این کاربر ثبت نشده است.\n");

$apikey = 'QQKQqd4nQ9pqIf2Nx5bqgGvdpmNq5RQeJegqghMDQqCirgbc';

function send_smsir($mobile, $message, $apikey) {
    $url = 'https://api.sms.ir/v1/send/verify';
    $postData = [
        "mobile" => $mobile,
        "templateId" => 566185, // آیدی قالبی که در پنل داری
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
    return $response;
}




echo "📨 در حال ارسال پیامک به {$user->firstname} {$user->lastname} ({$mobile}) ...\n";
$response = send_smsir($mobile, $message, $apikey);
echo "✅ پاسخ سامانه: {$response}\n";

