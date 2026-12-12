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
 * Lets add-ons add inputs (for example a password or a statement to agree to) to the signing dialog.
 *
 * Each input needs a name attribute. Their values reach {@see before_sign} and {@see before_pdf_output}
 * as $extra; a checkbox sends '1' when ticked and '' when not.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add inputs to the PDF signer signing dialog.')]
#[\core\attribute\tags('mod_pdfsigner')]
final class sign_dialog_inputs {
    /** @var string[] HTML fragments */
    private array $html = [];

    /**
     * Constructor.
     *
     * @param \cm_info $cm
     * @param \context_module $context
     * @param \stdClass $user the signer
     */
    public function __construct(
        /** @var \cm_info */
        public readonly \cm_info $cm,
        /** @var \context_module */
        public readonly \context_module $context,
        /** @var \stdClass the signer */
        public readonly \stdClass $user,
    ) {
    }

    /**
     * Add HTML to the dialog.
     *
     * @param string $html
     */
    public function add_html(string $html): void {
        $this->html[] = $html;
    }

    /**
     * HTML added.
     *
     * @return string
     */
    public function get_html(): string {
        return implode("\n", $this->html);
    }
}
