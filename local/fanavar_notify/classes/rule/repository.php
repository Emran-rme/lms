<?php
namespace local_fanavar_notify\rule;

defined('MOODLE_INTERNAL') || die();

/**
 * Rule repository (read helpers).
 */
class repository {
    /**
     * Return enabled rules for a given event key.
     *
     * @param string $eventkey e.g. 'event_user_enrolled'
     * @return array<int,\stdClass>
     */
    public static function get_enabled_by_trigger(string $eventkey): array {
        global $DB;
        return array_values(
            $DB->get_records('local_fnotify_rules', ['enabled' => 1, 'eventkey' => $eventkey], 'id ASC')
        );
    }

    /**
     * Get a rule by id (or null).
     */
    public static function get_by_id(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record('local_fnotify_rules', ['id' => $id]) ?: null;
    }
}
