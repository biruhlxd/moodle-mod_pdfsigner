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
 * Admin settings.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    if (core_component::get_component_directory('local_pdfsignerpro')) {
        $info = get_string(
            'pro_installed',
            'mod_pdfsigner',
            (new moodle_url('/admin/settings.php', ['section' => 'local_pdfsignerpro']))->out()
        );
    } else {
        $info = get_string('pro_info', 'mod_pdfsigner');
    }
    $settings->add(new admin_setting_heading('mod_pdfsigner/pro', get_string('pro_heading', 'mod_pdfsigner'), $info));
}
