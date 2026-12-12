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
 * Main page: sign the document, or see your signed copy.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_pdfsigner\local\manager;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$resign = optional_param('resign', 0, PARAM_BOOL);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'pdfsigner');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/pdfsigner:view', $context);

$manager = new manager($cm, $context);
$instance = $manager->instance;

$PAGE->set_url('/mod/pdfsigner/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$event = \mod_pdfsigner\event\course_module_viewed::create(['objectid' => $instance->id, 'context' => $context]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('pdfsigner', $instance);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);

$template = $manager->get_template();
$fields = $manager->get_fields();
$submission = $manager->get_submission($USER->id);
$cansubmit = has_capability('mod/pdfsigner:submit', $context);
$outdated = $submission && !$manager->is_current($submission);
$showfiller = $cansubmit && $template && $fields && (!$submission || $outdated || ($resign && $instance->allowresubmit));

if (!$showfiller) {
    // The document needs the full page width; everything else reads better narrow.
    $PAGE->add_body_class('limitedwidth');
}

echo $OUTPUT->header();

// Teacher information.
if (has_capability('mod/pdfsigner:managefields', $context)) {
    if (!$template) {
        echo $OUTPUT->notification(get_string('notemplate', 'mod_pdfsigner'), 'warning');
    } else if (!$fields) {
        echo $OUTPUT->notification(get_string(
            'nofieldsteacher',
            'mod_pdfsigner',
            (new moodle_url('/mod/pdfsigner/fields.php', ['id' => $cm->id]))->out()
        ), 'info');
    }
}
if (has_capability('mod/pdfsigner:viewsubmissions', $context)) {
    $count = $DB->count_records('pdfsigner_submission', ['pdfsignerid' => $instance->id]);
    echo html_writer::div(html_writer::link(
        new moodle_url('/mod/pdfsigner/submissions.php', ['id' => $cm->id]),
        get_string('viewsubmissions', 'mod_pdfsigner', $count),
        ['class' => 'btn btn-secondary']
    ), 'mb-3');
}

if ($showfiller && $outdated) {
    $previous = $manager->get_submission_url($submission);
    echo $OUTPUT->notification(get_string('signnewversion', 'mod_pdfsigner', (object)[
        'date' => userdate($submission->timemodified),
        'url' => $previous ? $previous->out() : '#',
    ]), 'warning', false);
}
if ($showfiller) {
    $PAGE->requires->strings_for_js(['drawsignature', 'clear', 'adoptsign', 'signature', 'clicktosign', 'required',
        'progress', 'confirmsigntitle', 'confirmsign', 'signdocument', 'cannotrender'], 'mod_pdfsigner');
    $dialog = new \mod_pdfsigner\hook\sign_dialog_inputs($cm, $context, $USER);
    \core\di::get(\core\hook\manager::class)->dispatch($dialog);
    echo $OUTPUT->render_from_template('mod_pdfsigner/filler', [
        'config' => json_encode($manager->export_for_js($USER)),
        'resign' => (bool)$submission,
        'signinputs' => $dialog->get_html(),
    ]);
    $PAGE->requires->js_call_amd('mod_pdfsigner/filler', 'init', ['[data-region="pdfsigner-filler"]']);
} else if ($submission) {
    $url = $manager->get_submission_url($submission);
    echo $OUTPUT->render_from_template('mod_pdfsigner/signed', [
        'justsigned' => optional_param('signed', 0, PARAM_BOOL),
        'signedmessage' => get_string('youhavesigned', 'mod_pdfsigner', userdate($submission->timemodified)),
        'filehash' => $submission->filehash,
        'downloadurl' => $url ? $url->out(false) : null,
        'resignurl' => $instance->allowresubmit && $cansubmit
            ? (new moodle_url('/mod/pdfsigner/view.php', ['id' => $cm->id, 'resign' => 1]))->out(false) : null,
    ]);
} else if ($cansubmit) {
    echo $OUTPUT->notification(get_string('notready', 'mod_pdfsigner'), 'info');
}

echo $OUTPUT->footer();
