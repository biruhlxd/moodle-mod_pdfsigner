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
 * Save the fields placed by the teacher.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_fields extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'fields' => new external_multiple_structure(new external_single_structure([
                'type' => new external_value(PARAM_ALPHANUM, 'Field type'),
                'label' => new external_value(PARAM_TEXT, 'Label shown to the signer', VALUE_DEFAULT, ''),
                'page' => new external_value(PARAM_INT, 'Page number, from 1'),
                'x' => new external_value(PARAM_FLOAT, 'Left as a fraction of page width'),
                'y' => new external_value(PARAM_FLOAT, 'Top as a fraction of page height'),
                'w' => new external_value(PARAM_FLOAT, 'Width as a fraction of page width'),
                'h' => new external_value(PARAM_FLOAT, 'Height as a fraction of page height'),
                'required' => new external_value(PARAM_BOOL, 'Required', VALUE_DEFAULT, true),
            ]), 'Fields', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Save.
     *
     * @param int $cmid
     * @param array $fields
     * @return array
     */
    public static function execute(int $cmid, array $fields): array {
        ['cmid' => $cmid, 'fields' => $fields] = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'fields' => $fields]
        );
        $manager = manager::from_cmid($cmid);
        self::validate_context($manager->context);
        require_capability('mod/pdfsigner:managefields', $manager->context);
        $manager->save_fields($fields);
        return ['count' => count($fields)];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'count' => new external_value(PARAM_INT, 'Number of fields saved'),
        ]);
    }
}
