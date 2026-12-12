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
 * Backup and restore for mod_pdfsigner.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore structure.
 */
class restore_pdfsigner_activity_structure_step extends restore_activity_structure_step {
    /**
     * Paths.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        $paths = [
            new restore_path_element('pdfsigner', '/activity/pdfsigner'),
            new restore_path_element('pdfsigner_field', '/activity/pdfsigner/fields/field'),
        ];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('pdfsigner_submission', '/activity/pdfsigner/submissions/submission');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Instance.
     *
     * @param array $data
     */
    protected function process_pdfsigner($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        $newid = $DB->insert_record('pdfsigner', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Field.
     *
     * @param array $data
     */
    protected function process_pdfsigner_field($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->pdfsignerid = $this->get_new_parentid('pdfsigner');
        $newid = $DB->insert_record('pdfsigner_field', $data);
        $this->set_mapping('pdfsigner_field', $oldid, $newid);
    }

    /**
     * Submission.
     *
     * @param array $data
     */
    protected function process_pdfsigner_submission($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->pdfsignerid = $this->get_new_parentid('pdfsigner');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        // Values are keyed by field id: remap them.
        $values = json_decode($data->data ?? '[]', true) ?: [];
        $mapped = [];
        foreach ($values as $fieldid => $value) {
            if ($newfieldid = $this->get_mappingid('pdfsigner_field', $fieldid)) {
                $mapped[$newfieldid] = $value;
            }
        }
        $data->data = json_encode($mapped);
        $newid = $DB->insert_record('pdfsigner_submission', $data);
        $this->set_mapping('pdfsigner_submission', $oldid, $newid, true);
    }

    /**
     * Files.
     */
    protected function after_execute() {
        $this->add_related_files('mod_pdfsigner', 'intro', null);
        $this->add_related_files('mod_pdfsigner', 'template', null);
        $this->add_related_files('mod_pdfsigner', 'submission', 'pdfsigner_submission');
        $this->add_related_files('mod_pdfsigner', 'previous', 'pdfsigner_submission');
    }
}
