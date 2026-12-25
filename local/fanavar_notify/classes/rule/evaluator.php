<?php
namespace local_fanavar_notify\rule;

defined('MOODLE_INTERNAL') || die();

class evaluator {
    /**
     * Checks if rule applies to userid/courseid.
     * Supported condition (v0.1): courseids = [] | [id,...]
     */
    public static function match(\stdClass $rule, int $userid, ?int $courseid): bool {
        $conds = json_decode((string)($rule->conditions ?? '{}'), true) ?: [];
        $courseids = $conds['courseids'] ?? [];
        if (is_array($courseids) && count($courseids) > 0) {
            $ok = $courseid && in_array((int)$courseid, array_map('intval', $courseids), true);
            \local_fanavar_notify\util::debug("eval rule#{$rule->id} courseid=$courseid in=[".implode(',',$courseids)."] -> ".($ok?'YES':'NO'));
            return $ok;
        }
        \local_fanavar_notify\util::debug("eval rule#{$rule->id} courseid=$courseid -> NO FILTER");
        return true; // بدون فیلتر
    }
}
