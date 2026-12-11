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
 * Free text field.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text extends base {
    /** Maximum characters accepted. */
    public const MAXLENGTH = 500;

    #[\Override]
    public function get_type(): string {
        return 'text';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('fieldtype_text', 'mod_pdfsigner');
    }

    #[\Override]
    public function get_input(): string {
        return self::INPUT_TEXT;
    }

    #[\Override]
    public function clean_value(stdClass $field, string $value): string {
        $value = trim(clean_param($value, PARAM_TEXT));
        // Single line only.
        $value = preg_replace('/\s+/u', ' ', $value);
        return \core_text::substr($value, 0, self::MAXLENGTH);
    }

    #[\Override]
    public function render(\pdf $pdf, stdClass $field, string $value, float $x, float $y, float $w, float $h): void {
        $this->write_text($pdf, $value, $x, $y, $w, $h);
    }
}
