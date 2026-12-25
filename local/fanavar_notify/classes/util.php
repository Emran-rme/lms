<?php
namespace local_fanavar_notify;

defined('MOODLE_INTERNAL') || die();

class util {

    public static function now(): int { return time(); }

    public static function debug(string $msg): void {
        if (!get_config('local_fanavar_notify', 'debugmode')) return;
        $line = '[fanavar_notify] ' . $msg;
        if (function_exists('mtrace')) mtrace($line);
        error_log($line);
    }

    /**
     * Normalize Iranian mobile numbers to 11-digit starting with 0.
     * Accepts: 09XXXXXXXXX, +989XXXXXXXXX, 00989XXXXXXXXX, 9XXXXXXXXX
     */
    public static function normalize_mobile(?string $raw): ?string {
        if (!$raw) return null;
        $v = preg_replace('/\D+/', '', $raw); // فقط رقم
        // 0098XXXXXXXXX → 0XXXXXXXXXX
        if (strpos($v, '0098') === 0) $v = '0' . substr($v, 4);
        // 98XXXXXXXXX → 0XXXXXXXXXX
        if (strpos($v, '98') === 0)   $v = '0' . substr($v, 2);
        // 9XXXXXXXXX → 09XXXXXXXXX
        if (strlen($v) === 10 && $v[0] === '9') $v = '0' . $v;
        // قبول فقط 11 رقم و شروع با 0
        if (preg_match('/^09\d{9}$/', $v)) return $v;
        return null;
    }

    /**
     * Pick user mobile from phone1, phone2, username (in this order),
     * unless admin has set a different priority.
     */
    public static function pick_user_mobile(\stdClass $user): ?string {
        $order = get_config('local_fanavar_notify', 'mobilepriority');
        // default order
        $fields = $order ? explode(',', $order) : ['phone1','phone2','username'];
        foreach ($fields as $f) {
            $f = trim($f);
            if (!property_exists($user, $f)) continue;
            $m = self::normalize_mobile((string)($user->$f ?? ''));
            if ($m) return $m;
        }
        return null;
    }
}
