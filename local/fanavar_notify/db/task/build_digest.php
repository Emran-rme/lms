<?php
namespace local_fanavar_notify\task;

defined('MOODLE_INTERNAL') || die();

class build_digest extends \core\task\scheduled_task {

  public function get_name() { return 'Build notify digests (T-1d)'; }

  public function execute() {
    global $DB, $CFG;

    $now     = time();
    $from    = $now + 23*3600;   // بازه 23..25 ساعت آینده (تلورانس)
    $to      = $now + 25*3600;

    // 1) قوانین فعال برای quiz-open -1d
    $rulesQuiz = $DB->get_records('local_fnotify_rules', ['enabled'=>1,'eventkey'=>'schedule_quiz_open_minus1d']);
    if ($rulesQuiz) {
      list($insql,$params) = $DB->get_in_or_equal(array_keys($rulesQuiz), SQL_PARAMS_NAMED, 'rid');
      // کوییزهایی که timeopen در این بازه است
      $quizzes = $DB->get_records_select('quiz', 'timeopen BETWEEN :f AND :t', ['f'=>$from,'t'=>$to], '', 'id,course,name,timeopen');
      foreach ($quizzes as $qz) {
        $cm = get_coursemodule_from_instance('quiz', $qz->id, $qz->course, false, MUST_EXIST);
        $users = self::enrolled_students($cm->context);
        foreach ($users as $u) {
          foreach ($rulesQuiz as $rule) {
            self::enqueue($rule, $u->id, $qz->course, [
              'variables'=>[
                'quizname'=>$qz->name,
                'openat'=> userdate($qz->timeopen, get_string('strftimedatetime'))
              ],
            ]);
          }
        }
      }
    }

    // 2) قوانین فعال برای assign-due -1d
    $rulesAssign = $DB->get_records('local_fnotify_rules', ['enabled'=>1,'eventkey'=>'schedule_assign_due_minus1d']);
    if ($rulesAssign) {
      // تکالیف با duedate در بازه
      $assigns = $DB->get_records_select('assign', 'duedate BETWEEN :f AND :t', ['f'=>$from,'t'=>$to], '', 'id,course,name,duedate');
      foreach ($assigns as $as) {
        $cm = get_coursemodule_from_instance('assign', $as->id, $as->course, false, MUST_EXIST);
        $users = self::enrolled_students($cm->context);
        foreach ($users as $u) {
          foreach ($rulesAssign as $rule) {
            self::enqueue($rule, $u->id, $as->course, [
              'variables'=>[
                'assignname'=>$as->name,
                'dueat'=> userdate($as->duedate, get_string('strftimedatetime'))
              ],
            ]);
          }
        }
      }
    }
  }

  private static function enrolled_students(\context_module $ctx): array {
    $users = get_enrolled_users($ctx, 'mod/assign:submit'); // برای quiz هم ok است؛ دانشجوها
    return array_values($users);
  }

  private static function enqueue($rule, int $userid, int $courseid, array $payload) {
    global $DB;
    $rec = (object)[
      'ruleid'=>$rule->id, 'userid'=>$userid, 'courseid'=>$courseid,
      'payload'=> json_encode($payload, JSON_UNESCAPED_UNICODE),
      'status'=>'pending', 'trycount'=>0,
      'timecreated'=>time(), 'timemodified'=>time(),
    ];
    $DB->insert_record('local_fnotify_queue', $rec);
  }
}
