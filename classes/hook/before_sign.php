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

/**
 * Fired when someone signs, after the field values are checked and before the PDF is made.
 *
 * Callbacks may stop the signing by throwing a \moodle_exception (for example a wrong password).
 * $extra holds the inputs that add-ons put in the signing dialog with {@see sign_dialog_inputs}.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to check or refuse a signature before the signed PDF is made.')]
#[\core\attribute\tags('mod_pdfsigner')]
final class before_sign {
    /**
     * Constructor.
     *
     * @param \stdClass $instance pdfsigner record
     * @param \context_module $context
     * @param \stdClass $user the signer
     * @param array $extra signing dialog inputs keyed by name
     */
    public function __construct(
        /** @var \stdClass the activity instance */
        public readonly \stdClass $instance,
        /** @var \context_module */
        public readonly \context_module $context,
        /** @var \stdClass the signer */
        public readonly \stdClass $user,
        /** @var array signing dialog inputs keyed by name */
        public readonly array $extra,
    ) {
    }
}
