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

namespace mod_pdfsigner\hook;

use mod_pdfsigner\local\fieldtype\base;

/**
 * Lets add-ons register extra field types.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add field types that can be placed on a PDF signer template.')]
#[\core\attribute\tags('mod_pdfsigner')]
final class collect_field_types {
    /** @var base[] keyed by type */
    private array $types = [];

    /**
     * Register a field type. A later registration with the same type replaces the earlier one.
     *
     * @param base $type
     */
    public function add_type(base $type): void {
        $this->types[$type->get_type()] = $type;
    }

    /**
     * Registered types.
     *
     * @return base[]
     */
    public function get_types(): array {
        return $this->types;
    }
}
