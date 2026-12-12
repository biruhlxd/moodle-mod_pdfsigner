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

namespace mod_pdfsigner\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_pdfsigner\local\manager;

/**
 * Fill and sign.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'values' => new external_multiple_structure(new external_single_structure([
                'fieldid' => new external_value(PARAM_INT, 'Field id'),
                // Raw: each field type validates its own value (signatures are PNG data URLs).
                'value' => new external_value(PARAM_RAW, 'Value'),
            ]), 'Values', VALUE_DEFAULT, []),
            'extra' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_ALPHANUMEXT, 'Input name'),
                // Raw: the add-on that added the input validates it (it may be a password).
                'value' => new external_value(PARAM_RAW, 'Value'),
            ]), 'Signing dialog inputs', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Submit.
     *
     * @param int $cmid
     * @param array $values
     * @param array $extra
     * @return array
     */
    public static function execute(int $cmid, array $values, array $extra = []): array {
        global $USER;
        ['cmid' => $cmid, 'values' => $values, 'extra' => $extra] = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'values' => $values, 'extra' => $extra]
        );
        $manager = manager::from_cmid($cmid);
        self::validate_context($manager->context);
        require_capability('mod/pdfsigner:submit', $manager->context);

        $raw = [];
        foreach ($values as $v) {
            $raw[$v['fieldid']] = $v['value'];
        }
        $submission = $manager->submit($USER, $raw, array_column($extra, 'value', 'name'));
        return [
            'submissionid' => (int)$submission->id,
            'filehash' => $submission->filehash,
            'downloadurl' => $manager->get_submission_url($submission)->out(false),
        ];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'submissionid' => new external_value(PARAM_INT, 'Submission id'),
            'filehash' => new external_value(PARAM_ALPHANUM, 'SHA-256 of the signed PDF'),
            'downloadurl' => new external_value(PARAM_URL, 'Download URL'),
        ]);
    }
}
