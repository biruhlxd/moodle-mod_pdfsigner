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
 * Date field (defaults to today, printed using the user's locale).
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class date extends base {
    #[\Override]
    public function get_type(): string {
        return 'date';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('fieldtype_date', 'mod_pdfsigner');
    }

    #[\Override]
    public function get_input(): string {
        return self::INPUT_DATE;
    }

    #[\Override]
    public function get_default_size(): array {
        return [0.18, 0.035];
    }

    #[\Override]
    public function get_default_value(stdClass $field, stdClass $user): string {
        return userdate(time(), '%Y-%m-%d', 99, false);
    }

    #[\Override]
    public function clean_value(stdClass $field, string $value): string {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new \moodle_exception('invaliddate', 'mod_pdfsigner', '', s($field->label));
        }
        return $value;
    }

    #[\Override]
    public function render(\pdf $pdf, stdClass $field, string $value, float $x, float $y, float $w, float $h): void {
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        // Noon avoids the date shifting across timezones.
        $timestamp = make_timestamp($year, $month, $day, 12);
        $this->write_text($pdf, userdate($timestamp, get_string('strftimedate', 'langconfig')), $x, $y, $w, $h);
    }
}
