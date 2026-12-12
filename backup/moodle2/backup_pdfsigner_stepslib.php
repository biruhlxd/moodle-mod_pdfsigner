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
 * Backup structure.
 */
class backup_pdfsigner_activity_structure_step extends backup_activity_structure_step {
    /**
     * Structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $pdfsigner = new backup_nested_element('pdfsigner', ['id'], [
            'name', 'intro', 'introformat', 'allowresubmit', 'completionsubmit', 'version', 'timecreated', 'timemodified']);
        $fields = new backup_nested_element('fields');
        $field = new backup_nested_element('field', ['id'], [
            'type', 'label', 'page', 'x', 'y', 'w', 'h', 'required', 'options', 'sortorder']);
        $submissions = new backup_nested_element('submissions');
        $submission = new backup_nested_element('submission', ['id'], [
            'userid', 'data', 'filehash', 'ipaddress', 'version', 'timecreated', 'timemodified']);

        $pdfsigner->add_child($fields);
        $fields->add_child($field);
        $pdfsigner->add_child($submissions);
        $submissions->add_child($submission);

        $pdfsigner->set_source_table('pdfsigner', ['id' => backup::VAR_ACTIVITYID]);
        $field->set_source_table('pdfsigner_field', ['pdfsignerid' => backup::VAR_PARENTID], 'sortorder ASC');
        if ($userinfo) {
            $submission->set_source_table('pdfsigner_submission', ['pdfsignerid' => backup::VAR_PARENTID]);
        }
        $submission->annotate_ids('user', 'userid');

        $pdfsigner->annotate_files('mod_pdfsigner', 'intro', null);
        $pdfsigner->annotate_files('mod_pdfsigner', 'template', null);
        $submission->annotate_files('mod_pdfsigner', 'submission', 'id');
        $submission->annotate_files('mod_pdfsigner', 'previous', 'id');

        return $this->prepare_activity_structure($pdfsigner);
    }
}
