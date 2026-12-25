<?php
namespace local_fanavar_notify\api;

defined('MOODLE_INTERNAL') || die();

class templater {
    public static function build(string $template, \stdClass $user=null, \stdClass $course=null, array $payload=[]): string {
        global $CFG;
        $map = [
            '{fullname}'  => $user ? trim(($user->firstname ?? '').' '.($user->lastname ?? '')) : '',
            '{firstname}' => $user->firstname ?? '',
            '{lastname}'  => $user->lastname ?? '',
            '{username}'  => $user->username ?? '',
            '{coursename}' => $course->fullname ?? '',
            '{shortname}'  => $course->shortname ?? '',
            '{wwwroot}'   => $CFG->wwwroot,
            '{date}'      => $payload['date'] ?? '',
            '{time}'      => $payload['time'] ?? '',
        ];
        $text = strtr($template, $map);
        // متغیرهای سفارشی payload.variables
        if (!empty($payload['variables']) && is_array($payload['variables'])) {
            foreach ($payload['variables'] as $k=>$v) {
                $text = str_replace('{'.$k.'}', (string)$v, $text);
            }
        }
        return trim($text);
    }
}
