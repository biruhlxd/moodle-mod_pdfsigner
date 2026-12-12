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
 * Fired after all fields have been drawn and before the signed PDF is written out.
 *
 * Callbacks may add pages (for example an audit certificate), stamp the pages,
 * or apply a cryptographic signature with TCPDF's setSignature().
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to change a signed PDF before it is saved.')]
#[\core\attribute\tags('mod_pdfsigner')]
final class before_pdf_output {
    /**
     * Constructor.
     *
     * @param \pdf $pdf the document being produced
     * @param \stdClass $instance pdfsigner record
     * @param \context_module $context
     * @param \stdClass $user the signer
     * @param array $values cleaned values keyed by field id (signature values are PNG bytes)
     * @param \stdClass[] $fields pdfsigner_field records keyed by id
     * @param array $extra signing dialog inputs keyed by name, see {@see sign_dialog_inputs}
     */
    public function __construct(
        /** @var \pdf the document being produced */
        public readonly \pdf $pdf,
        /** @var \stdClass the activity instance */
        public readonly \stdClass $instance,
        /** @var \context_module */
        public readonly \context_module $context,
        /** @var \stdClass the signer */
        public readonly \stdClass $user,
        /** @var array cleaned values keyed by field id */
        public readonly array $values,
        /** @var \stdClass[] field records keyed by id */
        public readonly array $fields,
        /** @var array signing dialog inputs keyed by name */
        public readonly array $extra = [],
    ) {
    }
}
