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
 * A kind of field a teacher can place on the PDF.
 *
 * Field types are discovered through the {@see \mod_pdfsigner\hook\collect_field_types} hook,
 * so add-on plugins can contribute their own.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /** Single line text input in the browser. */
    public const INPUT_TEXT = 'text';
    /** Text area for several lines in the browser. */
    public const INPUT_TEXTAREA = 'textarea';
    /** Date picker in the browser. */
    public const INPUT_DATE = 'date';
    /** Checkbox in the browser. */
    public const INPUT_CHECKBOX = 'checkbox';
    /** Drawn signature pad in the browser. */
    public const INPUT_SIGNATURE = 'signature';

    /**
     * Unique short name stored in pdfsigner_field.type, [a-z0-9]+.
     *
     * @return string
     */
    abstract public function get_type(): string;

    /**
     * Human readable name shown in the field palette.
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * Which browser widget collects the value: one of the INPUT_ constants.
     *
     * @return string
     */
    abstract public function get_input(): string;

    /**
     * Default box size as fractions of the page [w, h].
     *
     * @return float[]
     */
    public function get_default_size(): array {
        return [0.3, 0.035];
    }

    /**
     * Whether this type comes from an add-on edition. Kept for add-ons written for 1.0; the palette uses
     * {@see get_badge()}.
     *
     * @return bool
     */
    public function is_pro(): bool {
        return false;
    }

    /**
     * A short label shown next to the type in the field palette, such as the name of the add-on that provides it.
     *
     * @return string Empty for no badge.
     */
    public function get_badge(): string {
        return '';
    }

    /**
     * Whether teachers may place new fields of this type (e.g. false when a licence has lapsed).
     * Existing fields keep working either way, so already published documents never break.
     *
     * @return bool
     */
    public function is_available(): bool {
        return true;
    }

    /**
     * Value to prefill for this user, if any.
     *
     * @param stdClass $field pdfsigner_field record
     * @param stdClass $user
     * @return string
     */
    public function get_default_value(stdClass $field, stdClass $user): string {
        return '';
    }

    /**
     * Locked fields always use {@see get_default_value()}; the browser shows them read-only
     * and the server ignores whatever was posted.
     *
     * @return bool
     */
    public function is_locked(): bool {
        return false;
    }

    /**
     * Whether values of this type are stored in pdfsigner_submission.data (not true for images).
     *
     * @return bool
     */
    public function store_value(): bool {
        return true;
    }

    /**
     * Normalise and validate a submitted value.
     *
     * @param stdClass $field
     * @param string $value raw value from the browser
     * @return string the cleaned value ('' means empty)
     * @throws \moodle_exception if the value is not acceptable
     */
    abstract public function clean_value(stdClass $field, string $value): string;

    /**
     * Draw the value into the PDF inside the given box (units: mm, origin top-left).
     *
     * @param \pdf $pdf
     * @param stdClass $field
     * @param string $value cleaned, non-empty value
     * @param float $x
     * @param float $y
     * @param float $w
     * @param float $h
     */
    abstract public function render(\pdf $pdf, stdClass $field, string $value, float $x, float $y, float $w, float $h): void;

    /**
     * Data for the JavaScript editor and filler.
     *
     * @return array
     */
    public function export_for_js(): array {
        [$w, $h] = $this->get_default_size();
        return [
            'type' => $this->get_type(),
            'name' => $this->get_name(),
            'input' => $this->get_input(),
            'badge' => $this->get_badge(),
            'defaultw' => $w,
            'defaulth' => $h,
        ];
    }

    /**
     * Helper: write a single line of text fitted into the box.
     *
     * @param \pdf $pdf
     * @param string $text
     * @param float $x
     * @param float $y
     * @param float $w
     * @param float $h
     * @param string $font
     * @param string $style
     */
    protected function write_text(
        \pdf $pdf,
        string $text,
        float $x,
        float $y,
        float $w,
        float $h,
        string $font = 'freesans',
        string $style = ''
    ): void {
        // Box height in mm -> points, keep some padding; cap so long boxes do not get huge text.
        $size = max(6, min(14, $h * 2.83465 * 0.7));
        $pdf->SetFont($font, $style, $size);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY($x, $y);
        // Stretch mode 1: squeeze horizontally only if the text does not fit.
        $pdf->Cell($w, $h, $text, 0, 0, 'L', false, '', 1, false, 'T', 'M');
    }
}
