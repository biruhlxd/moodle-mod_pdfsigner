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

use mod_pdfsigner\hook\before_pdf_output;
use setasign\Fpdi\Tcpdf\Fpdi;
use stdClass;

/**
 * Builds the filled and signed PDF from the template.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generator {
    /**
     * Load FPDI (bundled with core's assignfeedback_editpdf) and TCPDF.
     */
    public static function require_libs(): void {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        // Newer Moodle releases keep FPDI's autoloader in src/; older ones have it in the fpdi folder itself.
        $fpdi = $CFG->dirroot . '/mod/assign/feedback/editpdf/fpdi';
        require_once(file_exists($fpdi . '/src/autoload.php') ? $fpdi . '/src/autoload.php' : $fpdi . '/autoload.php');
    }

    /**
     * Open a template, converting it with Ghostscript if FPDI cannot parse it directly.
     *
     * @param string $path local path of the template
     * @return array [Fpdi $pdf, int $pagecount]
     * @throws \moodle_exception if the PDF cannot be read
     */
    public static function open(string $path): array {
        global $CFG;
        self::require_libs();
        raise_memory_limit(MEMORY_EXTRA);
        try {
            $pdf = new Fpdi();
            $pagecount = $pdf->setSourceFile($path);
            return [$pdf, $pagecount];
        } catch (\Throwable $e) {
            // Typically compressed cross-reference streams (PDF 1.5+), which free FPDI cannot read.
            if (!empty($CFG->pathtogs) && class_exists(\assignfeedback_editpdf\pdf::class)) {
                $converted = \assignfeedback_editpdf\pdf::ensure_pdf_file_compatible($path);
                if ($converted) {
                    try {
                        $pdf = new Fpdi();
                        $pagecount = $pdf->setSourceFile($converted);
                        return [$pdf, $pagecount];
                    } catch (\Throwable $e2) {
                        $e = $e2;
                    }
                }
            }
            throw new \moodle_exception('cannotreadtemplate', 'mod_pdfsigner', '', null, $e->getMessage());
        }
    }

    /**
     * Check a template can be processed.
     *
     * @param \stored_file $file
     * @return string|null error message, or null if fine
     */
    public static function check_template(\stored_file $file): ?string {
        $path = $file->copy_content_to_temp('mod_pdfsigner');
        try {
            self::open($path);
            return null;
        } catch (\moodle_exception $e) {
            return $e->getMessage() . (empty($e->debuginfo) ? '' : ' (' . $e->debuginfo . ')');
        } finally {
            @unlink($path);
        }
    }

    /**
     * Produce the signed PDF.
     *
     * @param \stored_file $template
     * @param stdClass[] $fields keyed by id
     * @param array $values cleaned values keyed by field id
     * @param stdClass $instance
     * @param \context_module $context
     * @param stdClass $user
     * @param array $extra signing dialog inputs keyed by name
     * @return string PDF bytes
     */
    public static function generate(
        \stored_file $template,
        array $fields,
        array $values,
        stdClass $instance,
        \context_module $context,
        stdClass $user,
        array $extra = []
    ): string {
        $path = $template->copy_content_to_temp('mod_pdfsigner');
        try {
            [$pdf, $pagecount] = self::open($path);

            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->SetMargins(0, 0, 0);
            $pdf->SetAutoPageBreak(false, 0);
            $pdf->SetCreator('Moodle mod_pdfsigner');
            $pdf->SetAuthor(fullname($user));
            $pdf->SetTitle(format_string($instance->name, true, ['context' => $context]));

            $bypage = [];
            foreach ($fields as $field) {
                $bypage[(int)$field->page][] = $field;
            }

            for ($i = 1; $i <= $pagecount; $i++) {
                $tpl = $pdf->importPage($i);
                $size = $pdf->getTemplateSize($tpl);
                $pdf->AddPage($size['orientation'], $size);
                $pdf->useTemplate($tpl);
                $pw = $size['width'];
                $ph = $size['height'];
                foreach ($bypage[$i] ?? [] as $field) {
                    $value = $values[$field->id] ?? '';
                    $type = field_types::get($field->type);
                    if ($value === '' || !$type) {
                        continue;
                    }
                    $type->render(
                        $pdf,
                        $field,
                        $value,
                        (float)$field->x * $pw,
                        (float)$field->y * $ph,
                        (float)$field->w * $pw,
                        (float)$field->h * $ph
                    );
                }
            }

            \core\di::get(\core\hook\manager::class)->dispatch(
                new before_pdf_output($pdf, $instance, $context, $user, $values, $fields, $extra)
            );

            return $pdf->Output('', 'S');
        } finally {
            @unlink($path);
        }
    }
}
