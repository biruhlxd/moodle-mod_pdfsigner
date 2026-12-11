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

/**
 * External functions.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_pdfsigner_save_fields' => [
        'classname' => \mod_pdfsigner\external\save_fields::class,
        'description' => 'Replace the fields placed on a PDF signer template.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/pdfsigner:managefields',
    ],
    'mod_pdfsigner_submit' => [
        'classname' => \mod_pdfsigner\external\submit::class,
        'description' => 'Fill and sign the PDF, producing the user\'s signed copy.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/pdfsigner:submit',
    ],
];
