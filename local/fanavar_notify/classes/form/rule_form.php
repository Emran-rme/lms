<?php
namespace local_fanavar_notify\form;

defined('MOODLE_INTERNAL') || die();

global $CFG; // لازم قبل از require_once
require_once($CFG->libdir . '/formslib.php');

/**
 * Form for creating/editing a notification rule.
 */
class rule_form extends \moodleform {

    public function definition() {
        $m = $this->_form;
        $rule = $this->_customdata['rule'] ?? null;

        // Hidden id (edit vs create)
        $m->addElement('hidden', 'id');
        $m->setType('id', PARAM_INT);

        // Enabled
        $m->addElement('advcheckbox', 'enabled', get_string('field_enabled', 'local_fanavar_notify'));
        $m->setDefault('enabled', $rule ? (int)$rule->enabled : 1);

        // Name
        $m->addElement('text', 'name', get_string('field_name', 'local_fanavar_notify'));
        $m->setType('name', PARAM_TEXT);
        $m->addRule('name', null, 'required', null, 'client');

        // Trigger (stored as eventkey)
        $m->addElement('select', 'trigger', get_string('trigger','local_fanavar_notify'), self::triggers());
        $m->setDefault('trigger', $rule ? ($rule->eventkey ?? 'event_user_enrolled') : 'event_user_enrolled');

        // Channel
        $m->addElement('select', 'channel', get_string('channel','local_fanavar_notify'), [
            'sms'   => 'SMS',
            'email' => 'Email',
            'both'  => 'Both',
        ]);
        $m->setDefault('channel', $rule->channel ?? 'sms');

        // Template
        $m->addElement('textarea', 'template', get_string('template','local_fanavar_notify'), 'wrap="virtual" rows="6"');
        $m->setType('template', PARAM_RAW);
        $m->addRule('template', null, 'required', null, 'client');

        // Template vars hint
        $m->addElement('static', 'tplvars', '', get_string('hint_template_vars','local_fanavar_notify'));

        // Conditions (JSON)
        $m->addElement('textarea', 'conditions', get_string('conditions','local_fanavar_notify'), 'wrap="virtual" rows="3"');
        $m->setType('conditions', PARAM_RAW);
        $m->setDefault('conditions', $rule->conditions ?? '{"courseids":[]}');
        $m->addHelpButton('conditions', 'conditions', 'local_fanavar_notify');

        // Throttle (seconds)
        $m->addElement('text', 'throttle', get_string('throttle','local_fanavar_notify'));
        $m->setType('throttle', PARAM_INT);
        $m->setDefault('throttle', (int)($rule->throttle ?? 0));
        $m->addHelpButton('throttle', 'throttle', 'local_fanavar_notify');

        // Buttons
        $this->add_action_buttons();

        // Prefill when editing
        if ($rule) {
            $data = clone $rule;
            $data->id = $rule->id; // مهم
            $data->trigger = $rule->eventkey ?? 'event_user_enrolled';
            $this->set_data($data);
        }
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // JSON validity for conditions
        if (isset($data['conditions']) && trim((string)$data['conditions']) !== '') {
            json_decode((string)$data['conditions'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors['conditions'] = get_string('invalidjson', 'admin');
            }
        }

        // Template required
        if (empty(trim((string)$data['template']))) {
            $errors['template'] = get_string('required');
        }

        // Throttle non-negative
        if ((string)$data['throttle'] !== '' && (int)$data['throttle'] < 0) {
            $errors['throttle'] = get_string('invalidnum', 'error');
        }

        // Trigger sanity
        $validtrigs = array_keys(self::triggers());
        if (empty($data['trigger']) || !in_array($data['trigger'], $validtrigs, true)) {
            $errors['trigger'] = get_string('invaliddata', 'error');
        }

        return $errors;
    }

    /**
     * Map of trigger keys to labels.
     * کلید ذخیره‌شونده در DB همان key های آرایه است.
     */
    private static function triggers(): array {
        return [
            'event_user_enrolled'             => get_string('trig_user_enrolled','local_fanavar_notify'),
            'schedule_quiz_open_minus1d'      => '۱ روز مانده تا شروع آزمون',
            'schedule_assign_due_minus1d'     => '۱ روز مانده تا مهلت تکلیف',
            'event_assign_comment_by_teacher' => 'نظر استاد روی تکلیف',
            'event_grade_updated_quiz'        => 'ثبت نمره آزمون',
            'event_grade_updated_assign'      => 'ثبت نمره تکلیف',
        ];
    }
}
