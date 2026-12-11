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
 * Data generator.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Data generator for mod_pdfsigner.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_pdfsigner_generator extends testing_module_generator {
    /**
     * Create an instance. Pass 'templatecontent' (PDF bytes) to use your own template.
     *
     * @param array|stdClass|null $record
     * @param array|null $options
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        global $USER;
        $record = (object)(array)$record;
        $record->allowresubmit = $record->allowresubmit ?? 0;
        $record->completionsubmit = $record->completionsubmit ?? 0;
        if (!isset($record->template)) {
            $draftid = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string([
                'contextid' => context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => '/',
                'filename' => 'template.pdf',
            ], $record->templatecontent ?? self::sample_pdf());
            $record->template = $draftid;
        }
        unset($record->templatecontent);
        return parent::create_instance($record, (array)$options);
    }

    /**
     * Add a field.
     *
     * @param stdClass $instance
     * @param array $field type, label, page, x, y, w, h, required
     * @return stdClass
     */
    public function create_field(stdClass $instance, array $field): stdClass {
        global $DB;
        $record = (object)array_merge([
            'pdfsignerid' => $instance->id,
            'label' => ucfirst($field['type']),
            'page' => 1, 'x' => 0.1, 'y' => 0.1, 'w' => 0.3, 'h' => 0.04,
            'required' => 1, 'options' => null, 'sortorder' => 0,
        ], $field);
        $record->id = $DB->insert_record('pdfsigner_field', $record);
        return $record;
    }

    /**
     * A two page consent form, used when no template is given.
     *
     * @return string PDF bytes
     */
    public static function sample_pdf(): string {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        $pdf = new pdf();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(20, 20, 20);
        $pdf->AddPage('P', 'A4');
        $pdf->SetFont('helvetica', 'B', 18);
        $pdf->Cell(0, 12, 'Field Trip Consent Form', 0, 1);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->MultiCell(0, 6, "Please complete this form so that the student named below can take part in the " .
            "geology field trip on 15 March. Return it before 1 March.", 0, 'L');
        $pdf->Ln(10);
        foreach (['Student name' => 70, 'Date' => 90, 'Emergency contact' => 110] as $label => $y) {
            $pdf->SetXY(20, $y);
            $pdf->Cell(50, 8, $label . ':');
            $pdf->Line(70, $y + 8, 190, $y + 8);
        }
        $pdf->Rect(20, 130, 5, 5);
        $pdf->SetXY(28, 129);
        $pdf->Cell(0, 7, 'I give permission for the student to take part in the trip.');
        $pdf->SetXY(20, 160);
        $pdf->Cell(50, 8, 'Signature:');
        $pdf->Line(70, 175, 190, 175);
        $pdf->AddPage('L', 'A4');
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Medical information (landscape page)', 0, 1);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->SetXY(20, 40);
        $pdf->Cell(50, 8, 'Allergies:');
        $pdf->Line(70, 48, 270, 48);
        return $pdf->Output('', 'S');
    }
}
