<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Activity settings form.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');
require_once($CFG->dirroot . '/mod/pdfsigner/lib.php');

/**
 * Activity settings form.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_pdfsigner_mod_form extends moodleform_mod {
    /**
     * Definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();

        $mform->addElement(
            'filemanager',
            'template',
            get_string('template', 'mod_pdfsigner'),
            null,
            pdfsigner_template_options()
        );
        $mform->addHelpButton('template', 'template', 'mod_pdfsigner');
        $mform->addRule('template', null, 'required', null, 'client');

        $mform->addElement('advcheckbox', 'allowresubmit', get_string('allowresubmit', 'mod_pdfsigner'));
        $mform->addHelpButton('allowresubmit', 'allowresubmit', 'mod_pdfsigner');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Load the existing template into the draft area.
     *
     * @param array $defaultvalues
     */
    public function data_preprocessing(&$defaultvalues) {
        $draftitemid = file_get_submitted_draft_itemid('template');
        $contextid = $this->context ? $this->context->id : null;
        file_prepare_draft_area($draftitemid, $contextid, 'mod_pdfsigner', 'template', 0, pdfsigner_template_options());
        $defaultvalues['template'] = $draftitemid;
    }

    /**
     * Completion rules.
     *
     * @return array
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $el = 'completionsubmit' . $this->get_suffix();
        $mform->addElement('advcheckbox', $el, '', get_string('completionsubmit', 'mod_pdfsigner'));
        return [$el];
    }

    /**
     * Is a rule enabled.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionsubmit' . $this->get_suffix()]);
    }

    /**
     * Clear rules when automatic completion is off.
     *
     * @param stdClass $data
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $suffix = $this->get_suffix();
            $auto = !empty($data->{'completion' . $suffix})
                && $data->{'completion' . $suffix} == COMPLETION_TRACKING_AUTOMATIC;
            if (!$auto || empty($data->{'completionsubmit' . $suffix})) {
                $data->{'completionsubmit' . $suffix} = 0;
            }
        }
    }
}
