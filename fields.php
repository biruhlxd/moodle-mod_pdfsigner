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
 * Place fields on the template.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_pdfsigner\local\field_types;
use mod_pdfsigner\local\generator;
use mod_pdfsigner\local\manager;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'pdfsigner');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/pdfsigner:managefields', $context);

$manager = new manager($cm, $context);

$PAGE->set_url('/mod/pdfsigner/fields.php', ['id' => $cm->id]);
$PAGE->set_title(get_string('editfields', 'mod_pdfsigner') . ': ' . format_string($manager->instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editfields', 'mod_pdfsigner'));

$template = $manager->get_template();
if (!$template) {
    echo $OUTPUT->notification(get_string('notemplate', 'mod_pdfsigner'), 'warning');
    echo $OUTPUT->footer();
    exit;
}
if ($error = generator::check_template($template)) {
    echo $OUTPUT->notification(get_string('templateincompatible', 'mod_pdfsigner', s($error)), 'error');
}
$submissions = $DB->count_records('pdfsigner_submission', ['pdfsignerid' => $manager->instance->id]);
if ($submissions) {
    echo $OUTPUT->notification(get_string('fieldswithsubmissions', 'mod_pdfsigner', $submissions), 'warning');
}

$types = [];
foreach (field_types::get_all() as $type) {
    if ($type->is_available()) {
        $types[] = $type->export_for_js();
    }
}
$PAGE->requires->strings_for_js(['fieldssaved', 'cannotrender'], 'mod_pdfsigner');
echo $OUTPUT->render_from_template('mod_pdfsigner/editor', [
    'config' => json_encode($manager->export_for_js($USER)),
    'types' => $types,
    'viewurl' => (new moodle_url('/mod/pdfsigner/view.php', ['id' => $cm->id]))->out(false),
]);
$PAGE->requires->js_call_amd('mod_pdfsigner/editor', 'init', ['[data-region="pdfsigner-editor"]']);

echo $OUTPUT->footer();
