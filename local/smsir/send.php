<?php
// Simple SMS.ir Send Script for Moodle (template-based)

$apikey = "QQKQqd4nQ9pqIf2Nx5bqgGvdpmNq5RQeJegqghMDQqCirgbc"; // API key شما
$mobile = "09039737136"; // شماره تست (با 09 شروع)
$templateId = 566185;
$parameters = [
    ["name" => "code", "value" => "123456"]  // اگر قالب شما #code# داره اینو بزار
];

$url = "https://api.sms.ir/v1/send/verify"; // endpoint برای ارسال با قالب (verify)
$data = [
    "mobile" => $mobile,
    "templateId" => (int)$templateId,
    "parameters" => $parameters
];

$headers = [
    "Content-Type: application/json",
    "Accept: application/json",
    "x-api-key: $apikey"
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP: $httpcode\n";
echo "Response:\n$response\n";

