<?php
require('../../config.php');
require_login();

$context = context_system::instance();
// اجازه دسترسی: یا manage یا viewlogs (اگر بعداً افزودی)
$canmanage = has_capability('local/fanavar_notify:manage', $context);
$canview   = $canmanage || has_capability('local/fanavar_notify:viewlogs', $context);
if (!$canview) {
    print_error('nopermissions', 'error', '', 'local/fanavar_notify:viewlogs');
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/fanavar_notify/logs.php'));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('pluginname', 'local_fanavar_notify'));
$PAGE->set_heading(get_string('pluginname', 'local_fanavar_notify'));

global $DB, $OUTPUT;

// فیلترها
$ruleid   = optional_param('ruleid', 0, PARAM_INT);
$status   = optional_param('status', '', PARAM_ALPHA); // pending|sent|failed|cancelled
$userid   = optional_param('userid', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$q        = optional_param('q', '', PARAM_TEXT); // جستجو در response/err
$page     = optional_param('page', 0, PARAM_INT);
$perpage  = optional_param('perpage', 50, PARAM_INT);
$export   = optional_param('export', 0, PARAM_INT);

// ساخت شرط‌ها
$where = [];
$params = [];

if ($ruleid)   { $where[] = 'q.ruleid = :ruleid';     $params['ruleid'] = $ruleid; }
if ($status)   { $where[] = 'q.status = :status';     $params['status'] = $status; }
if ($userid)   { $where[] = 'q.userid = :userid';     $params['userid'] = $userid; }
if ($courseid) { $where[] = 'q.courseid = :courseid'; $params['courseid'] = $courseid; }
if ($q !== '') {
    $where[] = '(q.err LIKE :qq OR ll.response LIKE :qq2)';
    $params['qq']  = "%$q%";
    $params['qq2'] = "%$q%";
}
$whereclause = $where ? ('WHERE '.implode(' AND ', $where)) : '';

// جوین به آخرین لاگ هر صف
// نکته: این کوئری ساده است و روی MySQL/Postgres کار می‌کند؛ برای حجم بالا بهتر است ایندکس داشته باشیم.
$sqlfrom = "
  FROM {local_fnotify_queue} q
  LEFT JOIN (
    SELECT l1.*
    FROM {local_fnotify_log} l1
    JOIN (
      SELECT queueid, MAX(sentat) AS ms
      FROM {local_fnotify_log}
      GROUP BY queueid
    ) t ON t.queueid = l1.queueid AND t.ms = l1.sentat
  ) ll ON ll.queueid = q.id
  $whereclause
";

// شمارش
$total = $DB->count_records_sql("SELECT COUNT(1) $sqlfrom", $params);

// لیست
$records = $DB->get_records_sql("
  SELECT q.*, ll.httpcode, ll.response, ll.sentat
  $sqlfrom
  ORDER BY q.id DESC
", $params, $page * $perpage, $perpage);

// اکسپورت CSV
if ($export) {
    require_once($CFG->libdir . '/csvlib.class.php');
    $csv = new csv_export_writer();
    $csv->set_filename('fanavar_notify_logs');

    $csv->add_data(['id','ruleid','userid','courseid','status','trycount','err','timecreated','timemodified','httpcode','sentat','response']);
    foreach ($DB->get_records_sql("SELECT q.*, ll.httpcode, ll.response, ll.sentat $sqlfrom ORDER BY q.id DESC", $params) as $r) {
        $csv->add_data([
            $r->id, $r->ruleid, $r->userid, $r->courseid, $r->status, $r->trycount, (string)$r->err,
            userdate($r->timecreated), userdate($r->timemodified),
            (string)$r->httpcode, $r->sentat ? userdate($r->sentat) : '',
            core_text::substr((string)$r->response, 0, 500),
        ]);
    }
    $csv->download_file();
    exit;
}

// UI فیلتر
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('viewlogs', 'local_fanavar_notify') ?: 'Notification logs');

$rulesmenu = [0 => get_string('all')] + array_map(function($r){ return $r->name; },
    $DB->get_records_menu('local_fnotify_rules', null, 'name ASC', 'id,name'));

$statusmenu = [
    ''          => get_string('all'),
    'pending'   => 'pending',
    'sent'      => 'sent',
    'failed'    => 'failed',
    'cancelled' => 'cancelled',
];

// فرم ساده فیلتر
$url = new moodle_url('/local/fanavar_notify/logs.php');
echo html_writer::start_tag('form', ['method'=>'get', 'action'=>$url]);
echo html_writer::start_div('fitem fitem_fselect');
echo html_writer::label('Rule', 'id_ruleid', false, ['class'=>'fitemtitle']);
echo html_writer::select($rulesmenu, 'ruleid', $ruleid, null, ['id'=>'id_ruleid']);
echo '&nbsp;&nbsp;';

echo html_writer::label('Status', 'id_status', false, ['class'=>'fitemtitle']);
echo html_writer::select($statusmenu, 'status', $status, null, ['id'=>'id_status']);
echo '&nbsp;&nbsp;';

echo html_writer::empty_tag('input', ['type'=>'text', 'name'=>'q', 'value'=>$q, 'placeholder'=>'search err/response']);
echo '&nbsp;&nbsp;';

echo html_writer::empty_tag('input', ['type'=>'number', 'name'=>'userid', 'value'=>$userid, 'placeholder'=>'userid', 'style'=>'width:100px']);
echo '&nbsp;';
echo html_writer::empty_tag('input', ['type'=>'number', 'name'=>'courseid', 'value'=>$courseid, 'placeholder'=>'courseid', 'style'=>'width:100px']);
echo '&nbsp;&nbsp;';

echo html_writer::empty_tag('input', ['type'=>'submit', 'value'=>get_string('filter')]);
echo '&nbsp;&nbsp;';
echo html_writer::link(new moodle_url($url, array_merge($_GET, ['export'=>1])), 'Export CSV');
echo html_writer::end_div();
echo html_writer::end_tag('form');

// جدول
$table = new html_table();
$table->head = ['#','Rule','User','Course','Status','Try','Err','HTTP','Sent at','Response'];
$table->attributes['class'] = 'generaltable';

if ($records) {
    $usercache = [];
    $coursecache = [];
    foreach ($records as $r) {
        // rule name
        $rulename = $DB->get_field('local_fnotify_rules','name',['id'=>$r->ruleid]) ?: 'Rule#'.$r->ruleid;

        // user link
        if (!isset($usercache[$r->userid])) {
            $usercache[$r->userid] = $DB->get_record('user', ['id'=>$r->userid], 'id,firstname,lastname', IGNORE_MISSING);
        }
        $u = $usercache[$r->userid];
        $userlink = $u ? html_writer::link(new moodle_url('/user/profile.php', ['id'=>$u->id]), fullname($u)) : 'user#'.$r->userid;

        // course link
        if (!isset($coursecache[$r->courseid])) {
            $coursecache[$r->courseid] = $r->courseid ? $DB->get_record('course', ['id'=>$r->courseid], 'id,fullname', IGNORE_MISSING) : null;
        }
        $c = $coursecache[$r->courseid];
        $courselink = $c ? html_writer::link(new moodle_url('/course/view.php', ['id'=>$c->id]), format_string($c->fullname)) : ($r->courseid ? 'course#'.$r->courseid : '-');

        $http = isset($r->httpcode) ? (string)$r->httpcode : '';
        $sent = !empty($r->sentat) ? userdate($r->sentat) : '';

        $resp = core_text::substr((string)($r->response ?? ''), 0, 140);
        $err  = core_text::substr((string)($r->err ?? ''), 0, 100);

        $row = new html_table_row([
            $r->id,
            s($rulename),
            $userlink,
            $courselink,
            s($r->status),
            (int)$r->trycount,
            s($err),
            s($http),
            s($sent),
            s($resp),
        ]);
        $table->data[] = $row;
    }
} else {
    $table->data[] = [html_writer::span(get_string('nothingtodisplay'), 'muted', ['colspan'=>10])];
}

echo html_writer::table($table);

// صفحه‌بندی
$base = new moodle_url($url, ['ruleid'=>$ruleid,'status'=>$status,'userid'=>$userid,'courseid'=>$courseid,'q'=>$q,'perpage'=>$perpage]);
echo $OUTPUT->paging_bar($total, $page, $perpage, $base);

echo $OUTPUT->footer();
