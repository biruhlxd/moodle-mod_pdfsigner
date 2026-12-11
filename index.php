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
 * All PDF signer activities in a course.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_course_login($course);

$PAGE->set_url('/mod/pdfsigner/index.php', ['id' => $id]);
$PAGE->set_title(get_string('modulenameplural', 'mod_pdfsigner'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');

\mod_pdfsigner\event\course_module_instance_list_viewed::create(
    ['context' => context_course::instance($course->id)]
)->trigger();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_pdfsigner'));

$table = new html_table();
$table->head = [get_string('name'), get_string('status')];
foreach (get_all_instances_in_course('pdfsigner', $course) as $instance) {
    $signed = $DB->record_exists('pdfsigner_submission', ['pdfsignerid' => $instance->id, 'userid' => $USER->id]);
    $table->data[] = [
        html_writer::link(
            new moodle_url('/mod/pdfsigner/view.php', ['id' => $instance->coursemodule]),
            format_string($instance->name),
            $instance->visible ? [] : ['class' => 'dimmed']
        ),
        $signed ? get_string('signed', 'mod_pdfsigner') : '',
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
