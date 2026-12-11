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
 * Text field prefilled with the signer's full name.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fullname extends text {
    #[\Override]
    public function get_type(): string {
        return 'fullname';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('fieldtype_fullname', 'mod_pdfsigner');
    }

    #[\Override]
    public function get_default_value(stdClass $field, stdClass $user): string {
        return fullname($user);
    }

    #[\Override]
    public function is_locked(): bool {
        return true;
    }
}
