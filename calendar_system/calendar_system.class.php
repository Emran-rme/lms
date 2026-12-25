<?php
abstract class calendar_system_base
{
	public abstract function calendar_days_in_month($m, $y);
	public abstract function usergetdate($time, $timezone=99);
	public abstract function checkdate($m, $d, $y);
	public abstract function make_timestamp($year, $month=1, $day=1, $hour=0, $minute=0, $second=0, $timezone=99, $applydst=true);
	public abstract function userdate($date, $format='', $timezone=99, $fixday = true);
	public abstract function today();
	public abstract function getStartWDay();
	public abstract function get_month_names();
	public abstract function get_min_year();
	public abstract function get_max_year();
	public abstract function gmmktime($hour=null, $minute=null, $second=null, $month=null, $day=null, $year=null, $dst=null);
	public abstract function mktime($hour=null, $minute=null, $second=null, $month=null, $day=null, $year=null, $dst=null);
	public abstract function dayofweek($day, $month, $year);
}

/**
* calendar_system_factory is used to "manufacture" an instance of required calendar system.
*/

class calendar_system_factory {
    static function factory($system = '') {
        global $CFG;
        if (!$system) {
            $system = $CFG->calendar_system;
        }
        if (file_exists("$CFG->dirroot/calendar_system/$system/calendar_system.php")) {
            require_once("$CFG->dirroot/calendar_system/$system/calendar_system.php");
            $class = "calendar_system_$system";
            return new $class;
        } else {
            trigger_error("$CFG->dirroot/calendar_system/$system/calendar_system.php does not exist");
            notify("Calendar system file $system/calendar_system.php does not exist");
        }
    }
}

function get_list_of_calendars() {
    $calendars = array();
    $calendardirs = get_list_of_plugins('calendar_system');

    foreach ($calendardirs as $calendar) {
        $calendars[$calendar] = get_string('name', "calendar_system_{$calendar}");
    }

    return $calendars;
}
?>
