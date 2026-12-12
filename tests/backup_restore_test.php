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

namespace mod_pdfsigner;

use mod_pdfsigner\local\manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Backup and restore of the activity, its fields, signed copies and earlier copies.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_pdfsigner_activity_structure_step
 * @covers     \restore_pdfsigner_activity_structure_step
 */
final class backup_restore_test extends \advanced_testcase {
    public function test_backup_and_restore_with_users(): void {
        global $CFG, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        /** @var \mod_pdfsigner_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_pdfsigner');
        $instance = $gen->create_instance(['course' => $course->id, 'allowresubmit' => 1]);
        $name = $gen->create_field($instance, ['type' => 'fullname', 'label' => 'Name']);
        $notes = $gen->create_field($instance, ['type' => 'longtext', 'label' => 'Notes', 'y' => 0.3, 'h' => 0.1]);
        $cm = get_fast_modinfo($course)->get_cm($instance->cmid);
        $manager = new manager($cm, \context_module::instance($cm->id));
        $manager->submit($student, [$notes->id => "First line\nSecond line"]);
        $manager->request_new_signatures();
        $signed = $manager->submit($student, [$notes->id => 'Signed again']);
        $previoushash = hash('sha256', current($manager->get_previous_files($signed))->get_content());

        // As core's activity restore tests do: no file log (Windows cannot delete it), and MODE_IMPORT so the backup
        // stays an unzipped folder that the restore reads.
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourseid = \restore_dbops::create_new_course('Restored', 'R1', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $newcm = current(get_fast_modinfo($newcourseid)->get_instances_of('pdfsigner'));
        $restored = new manager($newcm, \context_module::instance($newcm->id));
        $this->assertEquals(2, $restored->instance->version);
        $this->assertEquals(1, $restored->instance->allowresubmit);
        $this->assertNotNull($restored->get_template());
        $this->assertSame(['fullname', 'longtext'], array_values(array_map(fn($f) => $f->type, $restored->get_fields())));

        $submission = $restored->get_submission($student->id);
        $this->assertNotNull($submission);
        $this->assertEquals(2, $submission->version);
        $this->assertTrue($restored->is_current($submission));
        $this->assertSame($signed->filehash, $submission->filehash);
        $this->assertSame($signed->filehash, hash('sha256', $restored->get_submission_file($submission)->get_content()));
        $previous = $restored->get_previous_files($submission);
        $this->assertCount(1, $previous);
        $this->assertSame($previoushash, hash('sha256', current($previous)->get_content()));
        $this->assertSame('Signed again', json_decode($submission->data, true)[current(array_filter(
            $restored->get_fields(),
            fn($f) => $f->type === 'longtext'
        ))->id]);
    }
}
