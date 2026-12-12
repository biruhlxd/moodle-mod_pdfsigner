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

namespace mod_pdfsigner\local;

use stdClass;

/**
 * Templates, fields and submissions of one activity.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var stdClass */
    public readonly stdClass $instance;

    /**
     * Constructor.
     *
     * @param \cm_info $cm
     * @param \context_module $context
     * @param stdClass|null $instance pdfsigner record, loaded if not given
     */
    public function __construct(
        /** @var \cm_info */
        public readonly \cm_info $cm,
        /** @var \context_module */
        public readonly \context_module $context,
        ?stdClass $instance = null,
    ) {
        global $DB;
        $this->instance = $instance ?? $DB->get_record('pdfsigner', ['id' => $cm->instance], '*', MUST_EXIST);
    }

    /**
     * Build from a course module id.
     *
     * @param int $cmid
     * @return self
     */
    public static function from_cmid(int $cmid): self {
        [, $cm] = get_course_and_cm_from_cmid($cmid, 'pdfsigner');
        return new self($cm, \context_module::instance($cm->id));
    }

    /**
     * The uploaded template.
     *
     * @return \stored_file|null
     */
    public function get_template(): ?\stored_file {
        $fs = get_file_storage();
        $files = $fs->get_area_files($this->context->id, 'mod_pdfsigner', 'template', 0, 'sortorder, id', false);
        return $files ? reset($files) : null;
    }

    /**
     * URL of the template for the browser viewer.
     *
     * @return \moodle_url|null
     */
    public function get_template_url(): ?\moodle_url {
        $file = $this->get_template();
        if (!$file) {
            return null;
        }
        return \moodle_url::make_pluginfile_url(
            $this->context->id,
            'mod_pdfsigner',
            'template',
            0,
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Placed fields, keyed by id.
     *
     * @return stdClass[]
     */
    public function get_fields(): array {
        global $DB;
        return $DB->get_records('pdfsigner_field', ['pdfsignerid' => $this->instance->id], 'page, sortorder, id');
    }

    /**
     * Replace all fields.
     *
     * @param array $fields arrays with type, label, page, x, y, w, h, required
     */
    public function save_fields(array $fields): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('pdfsigner_field', ['pdfsignerid' => $this->instance->id]);
        $sortorder = 0;
        foreach ($fields as $f) {
            $f = (array)$f;
            if (!field_types::get($f['type'])) {
                throw new \moodle_exception('unknownfieldtype', 'mod_pdfsigner', '', s($f['type']));
            }
            $clamp = fn($v) => max(0.0, min(1.0, (float)$v));
            $DB->insert_record('pdfsigner_field', (object)[
                'pdfsignerid' => $this->instance->id,
                'type' => $f['type'],
                'label' => \core_text::substr(trim(clean_param($f['label'], PARAM_TEXT)), 0, 255),
                'page' => max(1, (int)$f['page']),
                'x' => $clamp($f['x']),
                'y' => $clamp($f['y']),
                'w' => max(0.005, $clamp($f['w'])),
                'h' => max(0.005, $clamp($f['h'])),
                'required' => empty($f['required']) ? 0 : 1,
                'options' => null,
                'sortorder' => $sortorder++,
            ]);
        }
        $transaction->allow_commit();
    }

    /**
     * A user's submission.
     *
     * @param int $userid
     * @return stdClass|null
     */
    public function get_submission(int $userid): ?stdClass {
        global $DB;
        return $DB->get_record('pdfsigner_submission', ['pdfsignerid' => $this->instance->id, 'userid' => $userid]) ?: null;
    }

    /**
     * All submissions, newest first, with the signer's name and identity fields.
     *
     * @return stdClass[]
     */
    public function get_submissions(): array {
        global $DB;
        $userfields = \core_user\fields::for_name()->with_identity($this->context, false)->get_sql('u', false, '', '', true);
        return $DB->get_records_sql(
            "SELECT s.*{$userfields->selects}
               FROM {pdfsigner_submission} s
               JOIN {user} u ON u.id = s.userid
                    {$userfields->joins}
              WHERE s.pdfsignerid = :id
           ORDER BY s.timemodified DESC",
            ['id' => $this->instance->id] + $userfields->params
        );
    }

    /**
     * Send every submission's answers as a spreadsheet: one row per signer, one column per field.
     *
     * @param string $dataformat A dataformat plugin, such as csv or excel.
     */
    public function download_answers(string $dataformat): void {
        [$columns, $rows] = $this->get_answers_table();
        $filename = clean_filename(format_string($this->instance->name, true, ['context' => $this->context])
            . ' - ' . get_string('answers', 'mod_pdfsigner'));
        \core\dataformat::download_data($filename, $dataformat, $columns, $rows);
    }

    /**
     * Every submission's answers: one row per signer, one column per field.
     *
     * @return array [column key => heading, rows of column key => value]
     */
    public function get_answers_table(): array {
        $identity = \core_user\fields::get_identity_fields($this->context, false);
        $fields = $this->get_fields();
        $columns = ['fullname' => get_string('fullname')];
        foreach ($identity as $name) {
            $columns[$name] = \core_user\fields::get_display_name($name);
        }
        $columns += [
            'timesigned' => get_string('timesigned', 'mod_pdfsigner'),
            'version' => get_string('version'),
            'status' => get_string('status'),
            'filehash' => get_string('filehash', 'mod_pdfsigner'),
            'ipaddress' => get_string('ipaddress', 'mod_pdfsigner'),
        ];
        foreach ($fields as $field) {
            $type = field_types::get($field->type);
            $label = $field->label ?: ($type ? $type->get_name() : $field->type);
            $a = ['label' => $label, 'page' => $field->page];
            $columns['field' . $field->id] = get_string('fieldcolumn', 'mod_pdfsigner', $a);
        }

        $rows = [];
        foreach ($this->get_submissions() as $s) {
            $values = json_decode((string)$s->data, true) ?: [];
            $current = $this->is_current($s);
            $row = ['fullname' => fullname($s)];
            foreach ($identity as $name) {
                $row[$name] = $s->$name ?? '';
            }
            $row += [
                'timesigned' => userdate($s->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
                'version' => $s->version,
                'status' => get_string($current ? 'statuscurrent' : 'statusoutdated', 'mod_pdfsigner', $s->version),
                'filehash' => $s->filehash,
                'ipaddress' => $s->ipaddress,
            ];
            foreach ($fields as $field) {
                $type = field_types::get($field->type);
                $value = (string)($values[$field->id] ?? '');
                if ($type && !$type->store_value()) {
                    // Drawn signatures are only in the PDF.
                    $value = get_string('inthepdf', 'mod_pdfsigner');
                } else if ($type && $type->get_input() === fieldtype\base::INPUT_CHECKBOX) {
                    $value = $value === '' ? get_string('no') : get_string('yes');
                }
                $row['field' . $field->id] = $value;
            }
            $rows[] = $row;
        }
        return [$columns, $rows];
    }

    /**
     * The signed PDF of a submission.
     *
     * @param stdClass $submission
     * @return \stored_file|null
     */
    public function get_submission_file(stdClass $submission): ?\stored_file {
        $fs = get_file_storage();
        $files = $fs->get_area_files($this->context->id, 'mod_pdfsigner', 'submission', $submission->id, 'id', false);
        return $files ? reset($files) : null;
    }

    /**
     * Download URL of a submission's PDF.
     *
     * @param stdClass $submission
     * @return \moodle_url|null
     */
    public function get_submission_url(stdClass $submission): ?\moodle_url {
        $file = $this->get_submission_file($submission);
        if (!$file) {
            return null;
        }
        return \moodle_url::make_pluginfile_url(
            $this->context->id,
            'mod_pdfsigner',
            'submission',
            $submission->id,
            $file->get_filepath(),
            $file->get_filename(),
            true
        );
    }

    /**
     * Can this user (re)submit now?
     *
     * @param int $userid
     * @return bool
     */
    public function can_submit(int $userid): bool {
        if (!has_capability('mod/pdfsigner:submit', $this->context, $userid)) {
            return false;
        }
        $submission = $this->get_submission($userid);
        return !$submission || !$this->is_current($submission) || !empty($this->instance->allowresubmit);
    }

    /**
     * Whether a submission signs the current version of the document, not one from before everyone was asked to sign
     * again.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function is_current(stdClass $submission): bool {
        return (int)$submission->version >= (int)$this->instance->version;
    }

    /**
     * Ask everyone to sign again, for example after the document has changed. Signed copies are kept, but count as
     * outdated: completion is reset and each person sees the form again. When they sign, their previous copy is kept
     * as a record.
     */
    public function request_new_signatures(): void {
        global $DB;
        $this->instance->version = (int)$this->instance->version + 1;
        $DB->update_record('pdfsigner', (object)['id' => $this->instance->id, 'version' => $this->instance->version,
            'timemodified' => time()]);

        $completion = new \completion_info($this->cm->get_course());
        if ($completion->is_enabled($this->cm) && $this->instance->completionsubmit) {
            $userids = $DB->get_fieldset_select('pdfsigner_submission', 'userid', 'pdfsignerid = ?', [$this->instance->id]);
            foreach ($userids as $userid) {
                $completion->update_state($this->cm, COMPLETION_INCOMPLETE, $userid);
            }
        }

        \mod_pdfsigner\event\signatures_requested::create([
            'objectid' => $this->instance->id,
            'context' => $this->context,
            'other' => ['version' => $this->instance->version],
        ])->trigger();
    }

    /**
     * Earlier signed copies of a submission, kept when the person signed a newer version of the document.
     *
     * @param stdClass $submission
     * @return \stored_file[]
     */
    public function get_previous_files(stdClass $submission): array {
        return get_file_storage()->get_area_files(
            $this->context->id,
            'mod_pdfsigner',
            'previous',
            $submission->id,
            'filename',
            false
        );
    }

    /**
     * Validate values, generate the signed PDF and store the submission.
     *
     * @param stdClass $user
     * @param array $rawvalues raw strings keyed by field id
     * @param array $extra signing dialog inputs keyed by name
     * @return stdClass the submission record
     */
    public function submit(stdClass $user, array $rawvalues, array $extra = []): stdClass {
        global $DB;

        if (!$this->can_submit($user->id)) {
            throw new \moodle_exception('alreadysubmitted', 'mod_pdfsigner');
        }
        $template = $this->get_template();
        if (!$template) {
            throw new \moodle_exception('notemplate', 'mod_pdfsigner');
        }
        $fields = $this->get_fields();
        if (!$fields) {
            throw new \moodle_exception('nofields', 'mod_pdfsigner');
        }

        $values = [];
        $stored = [];
        foreach ($fields as $field) {
            $type = field_types::get($field->type);
            if (!$type) {
                continue;
            }
            $raw = $type->is_locked() ? $type->get_default_value($field, $user) : ($rawvalues[$field->id] ?? '');
            $value = $type->clean_value($field, (string)$raw);
            if ($value === '' && $field->required) {
                throw new \moodle_exception('fieldrequired', 'mod_pdfsigner', '', s($field->label ?: $type->get_name()));
            }
            $values[$field->id] = $value;
            if ($type->store_value() && $value !== '') {
                $stored[$field->id] = $value;
            }
        }

        \core\di::get(\core\hook\manager::class)->dispatch(
            new \mod_pdfsigner\hook\before_sign($this->instance, $this->context, $user, $extra)
        );

        $content = generator::generate($template, $fields, $values, $this->instance, $this->context, $user, $extra);

        $now = time();
        $transaction = $DB->start_delegated_transaction();
        $submission = $this->get_submission($user->id);
        $isnew = !$submission;
        $fs = get_file_storage();
        if (!$isnew && !$this->is_current($submission) && ($old = $this->get_submission_file($submission))) {
            // Signing a new version: keep the copy of the old one as a record.
            $fs->create_file_from_storedfile([
                'filearea' => 'previous',
                'filename' => clean_filename(get_string('versionprefix', 'mod_pdfsigner', $submission->version)
                    . ' - ' . $old->get_filename()),
            ], $old);
        }
        if ($isnew) {
            $submission = (object)[
                'pdfsignerid' => $this->instance->id,
                'userid' => $user->id,
                'timecreated' => $now,
            ];
        }
        $submission->data = json_encode($stored);
        $submission->filehash = hash('sha256', $content);
        $submission->ipaddress = getremoteaddr();
        $submission->version = (int)$this->instance->version;
        $submission->timemodified = $now;
        if ($isnew) {
            $submission->id = $DB->insert_record('pdfsigner_submission', $submission);
        } else {
            $DB->update_record('pdfsigner_submission', $submission);
        }

        $fs->delete_area_files($this->context->id, 'mod_pdfsigner', 'submission', $submission->id);
        $filename = clean_filename(format_string($this->instance->name, true, ['context' => $this->context])
            . ' - ' . fullname($user) . '.pdf');
        $fs->create_file_from_string([
            'contextid' => $this->context->id,
            'component' => 'mod_pdfsigner',
            'filearea' => 'submission',
            'itemid' => $submission->id,
            'filepath' => '/',
            'filename' => $filename,
            'userid' => $user->id,
            'mimetype' => 'application/pdf',
        ], $content);
        $transaction->allow_commit();

        $event = \mod_pdfsigner\event\submission_created::create([
            'objectid' => $submission->id,
            'context' => $this->context,
            'other' => ['filehash' => $submission->filehash, 'resubmission' => !$isnew],
        ]);
        $event->add_record_snapshot('pdfsigner_submission', $submission);
        $event->trigger();

        $completion = new \completion_info($this->cm->get_course());
        if ($completion->is_enabled($this->cm) && $this->instance->completionsubmit) {
            $completion->update_state($this->cm, COMPLETION_COMPLETE, $user->id);
        }

        return $submission;
    }

    /**
     * Delete a submission, its file and its previous copies.
     *
     * @param stdClass $submission
     */
    public function delete_submission(stdClass $submission): void {
        global $DB;
        $fs = get_file_storage();
        $fs->delete_area_files($this->context->id, 'mod_pdfsigner', 'submission', $submission->id);
        $fs->delete_area_files($this->context->id, 'mod_pdfsigner', 'previous', $submission->id);
        $DB->delete_records('pdfsigner_submission', ['id' => $submission->id]);

        $completion = new \completion_info($this->cm->get_course());
        if ($completion->is_enabled($this->cm) && $this->instance->completionsubmit) {
            $completion->update_state($this->cm, COMPLETION_INCOMPLETE, $submission->userid);
        }
    }

    /**
     * Data for the JavaScript viewer.
     *
     * @param stdClass $user the person filling (for prefilled values)
     * @return array
     */
    public function export_for_js(stdClass $user): array {
        $types = [];
        foreach (field_types::get_all() as $type) {
            $types[] = $type->export_for_js();
        }
        $fields = [];
        foreach ($this->get_fields() as $field) {
            $type = field_types::get($field->type);
            if (!$type) {
                continue;
            }
            $fields[] = [
                'id' => (int)$field->id,
                'type' => $field->type,
                'input' => $type->get_input(),
                'label' => $field->label,
                'page' => (int)$field->page,
                'x' => (float)$field->x,
                'y' => (float)$field->y,
                'w' => (float)$field->w,
                'h' => (float)$field->h,
                'required' => (bool)$field->required,
                'locked' => $type->is_locked(),
                'value' => $type->get_default_value($field, $user),
            ];
        }
        return [
            'cmid' => (int)$this->cm->id,
            'pdfurl' => $this->get_template_url()?->out(false),
            'types' => $types,
            'fields' => $fields,
        ];
    }
}
