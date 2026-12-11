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
 * Tick box.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checkbox extends base {
    #[\Override]
    public function get_type(): string {
        return 'checkbox';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('fieldtype_checkbox', 'mod_pdfsigner');
    }

    #[\Override]
    public function get_input(): string {
        return self::INPUT_CHECKBOX;
    }

    #[\Override]
    public function get_default_size(): array {
        return [0.03, 0.022];
    }

    #[\Override]
    public function clean_value(stdClass $field, string $value): string {
        return in_array($value, ['1', 'true', 'on'], true) ? '1' : '';
    }

    #[\Override]
    public function render(\pdf $pdf, stdClass $field, string $value, float $x, float $y, float $w, float $h): void {
        // Draw a tick inside the square that fits the box.
        $s = min($w, $h);
        $ox = $x + ($w - $s) / 2;
        $oy = $y + ($h - $s) / 2;
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineStyle(['width' => max(0.3, $s * 0.12), 'cap' => 'round', 'join' => 'round', 'color' => [0, 0, 0]]);
        $pdf->Line($ox + $s * 0.15, $oy + $s * 0.55, $ox + $s * 0.4, $oy + $s * 0.82);
        $pdf->Line($ox + $s * 0.4, $oy + $s * 0.82, $ox + $s * 0.88, $oy + $s * 0.18);
    }
}
