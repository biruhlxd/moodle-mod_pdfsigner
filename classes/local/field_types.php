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

use mod_pdfsigner\hook\collect_field_types;
use mod_pdfsigner\local\fieldtype;

/**
 * Registry of available field types (built-in plus those from add-ons).
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class field_types {
    /** @var fieldtype\base[]|null */
    private static ?array $types = null;

    /**
     * All available types keyed by type name.
     *
     * @return fieldtype\base[]
     */
    public static function get_all(): array {
        if (self::$types === null) {
            $hook = new collect_field_types();
            foreach (
                [
                new fieldtype\signature(),
                new fieldtype\fullname(),
                new fieldtype\text(),
                new fieldtype\longtext(),
                new fieldtype\date(),
                new fieldtype\checkbox(),
                ] as $type
            ) {
                $hook->add_type($type);
            }
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            self::$types = $hook->get_types();
        }
        return self::$types;
    }

    /**
     * Get one type.
     *
     * @param string $type
     * @return fieldtype\base|null null when the type is unknown (e.g. the add-on providing it was removed)
     */
    public static function get(string $type): ?fieldtype\base {
        return self::get_all()[$type] ?? null;
    }

    /**
     * Forget the cached list (tests).
     */
    public static function reset_caches(): void {
        self::$types = null;
    }
}
