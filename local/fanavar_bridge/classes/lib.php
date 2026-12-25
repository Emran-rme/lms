<?php
namespace local_fanavar_bridge;
defined('MOODLE_INTERNAL') || die();

class lib {
    public static function normalize_mobile(?string $s): ?string {
        if (!$s) return null;
        $s = trim($s);
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $en = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
        $s = str_replace($fa, $en, $s);
        $s = preg_replace('/[^0-9+]/', '', $s);
        if (preg_match('/^09\d{9}$/', $s)) return $s;
        if (preg_match('/^\+?989\d{9}$/', $s)) return ($s[0] === '+') ? $s : '+'.$s;
        if (preg_match('/^9\d{9}$/', $s)) return '0'.$s;
        return null;
    }

    public static function pick_user_mobile(\stdClass $u, array $cols): ?string {
        foreach (['username','phone2','phone1'] as $f) {
            if (!array_key_exists($f, $cols)) continue;
            if (!isset($u->$f)) continue;
            $m = self::normalize_mobile($u->$f);
            if ($m) return $m;
        }
        return null;
    }

    public static function fill_template(string $tpl, \stdClass $user, ?\stdClass $course, string $wwwroot): string {
        $map = [
            '{fullname}' => fullname($user),
            '{firstname}' => $user->firstname ?? '',
            '{lastname}' => $user->lastname ?? '',
            '{coursename}' => $course ? format_string($course->fullname) : '',
            '{wwwroot}' => $wwwroot
        ];
        return strtr($tpl, $map);
    }

    public static function send_borka_sms(string $mobile, string $message): array {
        // Read auth_mobile config (use existing plugin settings)
        $url = (string) (get_config('auth_mobile','borka_url') ?? '');
        $key = (string) (get_config('auth_mobile','borka_api_key') ?? '');
        if (empty($url) || empty($key)) {
            return ['http_code'=>0, 'response'=>'auth_mobile not configured'];
        }
        $payload = json_encode(['mobiles'=>$mobile, 'message'=>$message], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['token: '.$key, 'Content-Type: application/json', 'Expect:'],
            CURLOPT_TIMEOUT => 30,
        ]);
        $resp = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['http_code'=>$http,'response'=>$resp];
    }
}
