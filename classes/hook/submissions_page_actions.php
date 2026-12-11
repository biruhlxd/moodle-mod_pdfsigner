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
 * Lets add-ons add buttons above the submissions table (for example "Download all as ZIP").
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add actions to the PDF signer submissions page.')]
#[\core\attribute\tags('mod_pdfsigner')]
final class submissions_page_actions {
    /** @var \single_button[] */
    private array $buttons = [];

    /**
     * Constructor.
     *
     * @param \cm_info $cm
     * @param \context_module $context
     */
    public function __construct(
        /** @var \cm_info */
        public readonly \cm_info $cm,
        /** @var \context_module */
        public readonly \context_module $context,
    ) {
    }

    /**
     * Add a button.
     *
     * @param \single_button $button
     */
    public function add_button(\single_button $button): void {
        $this->buttons[] = $button;
    }

    /**
     * Buttons added.
     *
     * @return \single_button[]
     */
    public function get_buttons(): array {
        return $this->buttons;
    }
}
