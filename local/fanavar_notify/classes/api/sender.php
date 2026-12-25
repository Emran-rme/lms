<?php
namespace local_fanavar_notify\api;

defined('MOODLE_INTERNAL') || die();

class sender {
    public static function send_sms(string $mobile, string $message): array {
        global $CFG;

        $mobile = \local_fanavar_notify\util::normalize_mobile($mobile);
        if (!$mobile || $message==='') {
            return ['http_code'=>0,'response'=>'invalid mobile or empty message'];
        }

        $mode = get_config('local_fanavar_notify','smssender') ?? 'auth_mobile';

        if ($mode === 'auth_mobile') {
            // خواندن تنظیمات برکا از auth_mobile (به‌صورت مرسوم)
            $url  = get_config('auth_mobile', 'borka_url') ?: '';
            $key  = get_config('auth_mobile', 'borka_api_key') ?: '';
            if (!$url || !$key) {
                return ['http_code'=>0,'response'=>'borka config missing in auth_mobile'];
            }

            $payload = json_encode(['mobiles'=>[$mobile], 'message'=>$message], JSON_UNESCAPED_UNICODE);
            $curl = new \curl();
            $curl->setHeader(['Content-Type: application/json', 'token: '.$key]);
            $resp = $curl->post($url, $payload);
            $info = $curl->get_info();
            return ['http_code'=>$info['http_code'] ?? 0, 'response'=>$resp];
        }

        return ['http_code'=>0,'response'=>'unknown sender mode'];
    }

    public static function send_email(\stdClass $user, string $subject, string $body): array {
        $ok = email_to_user($user, core_user::get_noreply_user(), $subject, $body);
        return ['http_code'=>$ok?200:500, 'response'=>$ok?'sent':'failed'];
    }
}
