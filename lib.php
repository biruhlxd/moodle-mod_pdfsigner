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
 * Library functions for mod_pdfsigner.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Features supported.
 *
 * @param string $feature FEATURE_xx constant
 * @return mixed
 */
function pdfsigner_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GROUPS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ASSESSMENT;
        default:
            return null;
    }
}

/**
 * Save the template uploaded through the form.
 *
 * @param stdClass $data form data
 */
function pdfsigner_save_template(stdClass $data): void {
    $context = context_module::instance($data->coursemodule);
    file_save_draft_area_files(
        $data->template,
        $context->id,
        'mod_pdfsigner',
        'template',
        0,
        pdfsigner_template_options()
    );
}

/**
 * File manager options for the template.
 *
 * @return array
 */
function pdfsigner_template_options(): array {
    global $CFG;
    // FILE_INTERNAL is defined there; outside the settings form (scripts, imports) nothing has loaded it yet.
    require_once($CFG->dirroot . '/repository/lib.php');
    return ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => ['.pdf'], 'return_types' => FILE_INTERNAL];
}

/**
 * Add an instance.
 *
 * @param stdClass $data
 * @param mod_pdfsigner_mod_form|null $mform
 * @return int new id
 */
function pdfsigner_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->id = $DB->insert_record('pdfsigner', $data);
    pdfsigner_save_template($data);
    return $data->id;
}

/**
 * Update an instance.
 *
 * @param stdClass $data
 * @param mod_pdfsigner_mod_form|null $mform
 * @return bool
 */
function pdfsigner_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    $data->timemodified = time();
    $data->id = $data->instance;
    $DB->update_record('pdfsigner', $data);
    pdfsigner_save_template($data);
    return true;
}

/**
 * Delete an instance.
 *
 * @param int $id
 * @return bool
 */
function pdfsigner_delete_instance($id): bool {
    global $DB;
    if (!$DB->record_exists('pdfsigner', ['id' => $id])) {
        return false;
    }
    // Files are deleted with the context.
    $DB->delete_records('pdfsigner_submission', ['pdfsignerid' => $id]);
    $DB->delete_records('pdfsigner_field', ['pdfsignerid' => $id]);
    $DB->delete_records('pdfsigner', ['id' => $id]);
    return true;
}

/**
 * Info cached in modinfo.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function pdfsigner_get_coursemodule_info($coursemodule) {
    global $DB;
    $instance = $DB->get_record(
        'pdfsigner',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, completionsubmit'
    );
    if (!$instance) {
        return false;
    }
    $result = new cached_cm_info();
    $result->name = $instance->name;
    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('pdfsigner', $instance, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completionsubmit'] = $instance->completionsubmit;
    }
    return $result;
}

/**
 * Serve files.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool false if not found, otherwise the file is sent
 */
function pdfsigner_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB, $USER;

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }
    require_course_login($course, true, $cm);

    if ($filearea === 'template') {
        require_capability('mod/pdfsigner:view', $context);
        $itemid = (int)array_shift($args);
        if ($itemid !== 0) {
            return false;
        }
    } else if ($filearea === 'submission' || $filearea === 'previous') {
        $itemid = (int)array_shift($args);
        $submission = $DB->get_record('pdfsigner_submission', ['id' => $itemid, 'pdfsignerid' => $cm->instance]);
        if (!$submission) {
            return false;
        }
        if ($submission->userid != $USER->id) {
            require_capability('mod/pdfsigner:viewsubmissions', $context);
        }
    } else {
        return false;
    }

    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_pdfsigner', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Settings navigation.
 *
 * @param settings_navigation $settingsnav
 * @param navigation_node $node
 */
function pdfsigner_extend_settings_navigation(settings_navigation $settingsnav, navigation_node $node) {
    $cm = $settingsnav->get_page()->cm;
    if (!$cm) {
        return;
    }
    $context = context_module::instance($cm->id);
    if (has_capability('mod/pdfsigner:managefields', $context)) {
        $node->add(
            get_string('editfields', 'mod_pdfsigner'),
            new moodle_url('/mod/pdfsigner/fields.php', ['id' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'pdfsignerfields'
        );
    }
    if (has_capability('mod/pdfsigner:viewsubmissions', $context)) {
        $node->add(
            get_string('submissions', 'mod_pdfsigner'),
            new moodle_url('/mod/pdfsigner/submissions.php', ['id' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'pdfsignersubmissions'
        );
    }
}

/**
 * Course reset form elements.
 *
 * @param MoodleQuickForm $mform
 */
function pdfsigner_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'pdfsignerheader', get_string('modulenameplural', 'mod_pdfsigner'));
    $mform->addElement('advcheckbox', 'reset_pdfsigner_submissions', get_string('deleteallsubmissions', 'mod_pdfsigner'));
}

/**
 * Course reset defaults.
 *
 * @param stdClass $course
 * @return array
 */
function pdfsigner_reset_course_form_defaults($course) {
    return ['reset_pdfsigner_submissions' => 1];
}

/**
 * Course reset.
 *
 * @param stdClass $data
 * @return array status
 */
function pdfsigner_reset_userdata($data) {
    global $DB;
    $status = [];
    if (empty($data->reset_pdfsigner_submissions)) {
        return $status;
    }
    $fs = get_file_storage();
    $instances = $DB->get_records('pdfsigner', ['course' => $data->courseid]);
    foreach ($instances as $instance) {
        $cm = get_coursemodule_from_instance('pdfsigner', $instance->id, $data->courseid);
        if ($cm) {
            $fs->delete_area_files(context_module::instance($cm->id)->id, 'mod_pdfsigner', 'submission');
            $fs->delete_area_files(context_module::instance($cm->id)->id, 'mod_pdfsigner', 'previous');
        }
        $DB->delete_records('pdfsigner_submission', ['pdfsignerid' => $instance->id]);
    }
    $status[] = [
        'component' => get_string('modulenameplural', 'mod_pdfsigner'),
        'item' => get_string('deleteallsubmissions', 'mod_pdfsigner'),
        'error' => false,
    ];
    return $status;
}
