<?php
//require_once($CFG->rootdir . '../calendar_system.php');
class calendar_system_gregorian extends calendar_system_base
{
	public function calendar_days_in_month($m, $y)
	{
	    return intval(date('t', mktime(0, 0, 0, $m, 1, $y)));
	}

	public function usergetdate($time, $timezone=99) {
		return usergetdate_old($time, $timezone);
	}

	public function checkdate($m, $d, $y)
	{
		return checkdate($m, $d, $y);
	}

	public function make_timestamp($year, $month=1, $day=1, $hour=0, $minute=0, $second=0, $timezone=99, $applydst=true) {
		return make_timestamp_old($year, $month, $day, $hour, $minute, $second, $timezone, $applydst);
	}

	public function userdate($date, $format='', $timezone=99, $fixday = true) {
		return userdate_old($date, $format, $timezone, $fixday);
	}

	public function today()
	{
		list($y, $m, $d) = explode( "-", date("Y-m-d"));

		return array((int)$m, (int)$d, (int)$y);
	}

	public function getStartWDay()
	{
		return get_user_preferences('calendar_getStartWDay', CALENDAR_STARTING_WEEKDAY);
	}

	public function get_month_names()
	{
		$months = array();

	    for ($i=1; $i<=12; $i++) {
	        $months[$i] = userdate(gmmktime(12, 0, 0, $i, 15, 2000), '%B');
	    }

	    return $months;
	}

	public function get_min_year()
	{
		return 1970;
	}

	public function get_max_year()
	{
		return 2020;
	}

    public function gmmktime($hour=null, $minute=null, $second=null, $month=null, $day=null, $year=null, $dst=null) {
        return gmmktime($hour, $minute, $second, $month, $day, $year, $dst);
    }

    public function mktime($hour=null, $minute=null, $second=null, $month=null, $day=null, $year=null, $dst=null) {
        return mktime($hour, $minute, $second, $month, $day, $year, $dst);
    }

    function dayofweek($day, $month, $year) {
        // I wonder if this is any different from
        // strftime('%w', mktime(12, 0, 0, $month, $daysinmonth, $year, 0));
        return intval(date('w', mktime(12, 0, 0, $month, $day, $year, 0)));
    }
}
?>
