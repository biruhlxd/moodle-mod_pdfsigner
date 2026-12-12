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

namespace mod_pdfsigner\local\fieldtype;

use stdClass;

/**
 * Text over several lines, for answers such as a self-assessment or a description of a role.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class longtext extends base {
    /** Maximum characters accepted. */
    public const MAXLENGTH = 3000;

    /** Largest font size in points; the text shrinks from here until it fits the box. */
    protected const MAXFONTSIZE = 11;

    /** Smallest font size in points; text that still does not fit is cut off at the bottom of the box. */
    protected const MINFONTSIZE = 6;

    #[\Override]
    public function get_type(): string {
        return 'longtext';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('fieldtype_longtext', 'mod_pdfsigner');
    }

    #[\Override]
    public function get_input(): string {
        return self::INPUT_TEXTAREA;
    }

    #[\Override]
    public function get_default_size(): array {
        return [0.6, 0.12];
    }

    #[\Override]
    public function clean_value(stdClass $field, string $value): string {
        $value = str_replace(["\r\n", "\r"], "\n", clean_param($value, PARAM_TEXT));
        // Keep line breaks, but no more than one empty line in a row.
        $value = trim(preg_replace(["/[ \t]+/u", "/\n{3,}/"], [' ', "\n\n"], $value));
        return \core_text::substr($value, 0, self::MAXLENGTH);
    }

    #[\Override]
    public function render(\pdf $pdf, stdClass $field, string $value, float $x, float $y, float $w, float $h): void {
        $pdf->SetTextColor(0, 0, 0);
        for ($size = self::MAXFONTSIZE; $size > self::MINFONTSIZE; $size -= 0.5) {
            $pdf->SetFont('freesans', '', $size);
            if ($pdf->getStringHeight($w, $value) <= $h) {
                break;
            }
        }
        // Maxh cuts off what still does not fit, so the text never runs over the rest of the page.
        $pdf->MultiCell($w, $h, $value, 0, 'L', false, 1, $x, $y, true, 0, false, true, $h, 'T');
    }
}
