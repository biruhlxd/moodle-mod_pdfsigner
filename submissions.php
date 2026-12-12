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
 * List of signed copies, the download of all answers, and asking everyone to sign again.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_pdfsigner\local\manager;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
$requestnew = optional_param('requestnew', 0, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$dataformat = optional_param('download', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'pdfsigner');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/pdfsigner:viewsubmissions', $context);

$manager = new manager($cm, $context);
$baseurl = new moodle_url('/mod/pdfsigner/submissions.php', ['id' => $cm->id]);

$PAGE->set_url($baseurl);
$PAGE->set_title(get_string('submissions', 'mod_pdfsigner') . ': ' . format_string($manager->instance->name));
$PAGE->set_heading(format_string($course->fullname));

if ($dataformat) {
    $manager->download_answers($dataformat);
    exit;
}

if ($delete) {
    require_capability('mod/pdfsigner:deletesubmissions', $context);
    $submission = $DB->get_record(
        'pdfsigner_submission',
        ['id' => $delete, 'pdfsignerid' => $manager->instance->id],
        '*',
        MUST_EXIST
    );
    if ($confirm && confirm_sesskey()) {
        $manager->delete_submission($submission);
        redirect($baseurl, get_string('submissiondeleted', 'mod_pdfsigner'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    $user = core_user::get_user($submission->userid);
    echo $OUTPUT->confirm(
        get_string('confirmdeletesubmission', 'mod_pdfsigner', fullname($user)),
        new moodle_url($baseurl, ['delete' => $delete, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    exit;
}

if ($requestnew) {
    require_capability('mod/pdfsigner:managefields', $context);
    if ($confirm && confirm_sesskey()) {
        $manager->request_new_signatures();
        redirect(
            $baseurl,
            get_string('newsignaturesrequested', 'mod_pdfsigner'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmrequestnew', 'mod_pdfsigner'),
        new moodle_url($baseurl, ['requestnew' => 1, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submissions', 'mod_pdfsigner'));

$submissions = $manager->get_submissions();
$current = array_filter($submissions, fn($s) => $manager->is_current($s));

$buttons = [];
$hook = new \mod_pdfsigner\hook\submissions_page_actions($cm, $context);
\core\di::get(\core\hook\manager::class)->dispatch($hook);
foreach ($hook->get_buttons() as $button) {
    $buttons[] = $OUTPUT->render($button);
}
if ($submissions && has_capability('mod/pdfsigner:managefields', $context)) {
    $buttons[] = $OUTPUT->render(new single_button(
        new moodle_url($baseurl, ['requestnew' => 1]),
        get_string('requestnew', 'mod_pdfsigner'),
        'get'
    ));
}
if ($buttons) {
    echo html_writer::div(implode(' ', $buttons), 'mb-3 d-flex flex-wrap gap-2');
}

// Users who can sign but have not signed the current version.
$signers = get_enrolled_users($context, 'mod/pdfsigner:submit', 0, 'u.id', null, 0, 0, true);
$pending = count(array_diff_key($signers, array_column($current, null, 'userid')));
echo html_writer::tag('p', get_string(
    'submissionsummary',
    'mod_pdfsigner',
    ['signed' => count($current), 'pending' => $pending]
));
if ((int)$manager->instance->version > 1) {
    echo html_writer::tag(
        'p',
        get_string('currentversion', 'mod_pdfsigner', $manager->instance->version),
        ['class' => 'text-muted small']
    );
}

if (!$submissions) {
    echo $OUTPUT->notification(get_string('nosubmissions', 'mod_pdfsigner'), 'info');
} else {
    echo $OUTPUT->download_dataformat_selector(
        get_string('downloadanswers', 'mod_pdfsigner'),
        $baseurl->out_omit_querystring(),
        'download',
        ['id' => $cm->id]
    );
    $candelete = has_capability('mod/pdfsigner:deletesubmissions', $context);
    $table = new html_table();
    $table->head = [get_string('fullname'), get_string('timesigned', 'mod_pdfsigner'),
        get_string('status'), get_string('filehash', 'mod_pdfsigner'), get_string('actions')];
    $table->attributes['class'] = 'generaltable table-sm';
    foreach ($submissions as $s) {
        $actions = [];
        if ($url = $manager->get_submission_url($s)) {
            $actions[] = html_writer::link($url, $OUTPUT->pix_icon('t/download', '') . get_string('download'));
        }
        foreach ($manager->get_previous_files($s) as $file) {
            $actions[] = html_writer::link(
                moodle_url::make_pluginfile_url(
                    $context->id,
                    'mod_pdfsigner',
                    'previous',
                    $s->id,
                    $file->get_filepath(),
                    $file->get_filename(),
                    true
                ),
                $OUTPUT->pix_icon('t/download', '') . s(pathinfo($file->get_filename(), PATHINFO_FILENAME)),
                ['class' => 'text-muted']
            );
        }
        if ($candelete) {
            $actions[] = html_writer::link(
                new moodle_url($baseurl, ['delete' => $s->id]),
                $OUTPUT->pix_icon('t/delete', '') . get_string('delete'),
                ['class' => 'text-danger']
            );
        }
        $status = $manager->is_current($s)
            ? html_writer::span(get_string('statuscurrent', 'mod_pdfsigner', $s->version), 'badge bg-success text-white')
            : html_writer::span(get_string('statusoutdated', 'mod_pdfsigner', $s->version), 'badge bg-warning text-dark');
        $table->data[] = [
            html_writer::link(new moodle_url('/user/view.php', ['id' => $s->userid, 'course' => $course->id]), fullname($s)),
            userdate($s->timemodified),
            $status,
            html_writer::tag('code', s(substr($s->filehash, 0, 16)) . '…', ['title' => $s->filehash]),
            implode(' &nbsp; ', $actions),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
