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

namespace mod_pdfsigner\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_pdfsigner\local\manager;

/**
 * Privacy provider: signed copies, earlier copies and answers are found, exported and deleted per person.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_pdfsigner\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * An activity in which two students signed; the first signed twice, so they also have an earlier copy.
     *
     * @return array [manager, first student, second student, long text field]
     */
    protected function setup_signed(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $first = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $second = $this->getDataGenerator()->create_and_enrol($course, 'student');
        /** @var \mod_pdfsigner_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_pdfsigner');
        $instance = $gen->create_instance(['course' => $course->id]);
        $notes = $gen->create_field($instance, ['type' => 'longtext', 'label' => 'Notes', 'h' => 0.1]);
        $cm = get_fast_modinfo($course)->get_cm($instance->cmid);
        $manager = new manager($cm, \context_module::instance($cm->id));
        $manager->submit($first, [$notes->id => 'First version']);
        $manager->submit($second, [$notes->id => 'Second student']);
        $manager->request_new_signatures();
        $manager->submit($first, [$notes->id => 'Second version']);
        return [$manager, $first, $second, $notes];
    }

    /**
     * Number of files of a user's submission in a file area.
     *
     * @param manager $manager
     * @param int $userid
     * @param string $area
     * @return int
     */
    protected function count_files(manager $manager, int $userid, string $area): int {
        global $DB;
        $submissionids = $DB->get_fieldset_select(
            'pdfsigner_submission',
            'id',
            'pdfsignerid = ? AND userid = ?',
            [$manager->instance->id, $userid]
        );
        $count = 0;
        foreach ($submissionids as $id) {
            $count += count(get_file_storage()->get_area_files($manager->context->id, 'mod_pdfsigner', $area, $id, 'id', false));
        }
        return $count;
    }

    public function test_contexts_and_users(): void {
        [$manager, $first, $second] = $this->setup_signed();
        $contexts = provider::get_contexts_for_userid($first->id)->get_contextids();
        $this->assertEquals([$manager->context->id], array_values($contexts));

        $userlist = new userlist($manager->context, 'mod_pdfsigner');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $userlist->get_userids());
    }

    public function test_export_includes_earlier_copies(): void {
        [$manager, $first] = $this->setup_signed();
        $this->export_context_data_for_user($first->id, $manager->context, 'mod_pdfsigner');
        $writer = writer::with_context($manager->context);
        $this->assertTrue($writer->has_any_data());
        $path = [get_string('privacy:submissionpath', 'mod_pdfsigner')];
        $data = $writer->get_data($path);
        $this->assertEquals(2, $data->submission->version);
        $files = $writer->get_files($path);
        $this->assertCount(2, $files, 'the signed copy and the copy of the earlier version');
    }

    public function test_delete_for_one_user(): void {
        [$manager, $first, $second] = $this->setup_signed();
        $this->assertSame(1, $this->count_files($manager, $first->id, 'previous'));
        $contextlist = new approved_contextlist($first, 'mod_pdfsigner', [$manager->context->id]);
        provider::delete_data_for_user($contextlist);
        $this->assertNull($manager->get_submission($first->id));
        $this->assertSame(0, $this->count_files($manager, $first->id, 'previous'));
        $this->assertNotNull($manager->get_submission($second->id));
        $this->assertSame(1, $this->count_files($manager, $second->id, 'submission'));
    }

    public function test_delete_for_users_and_context(): void {
        global $DB;
        [$manager, $first, $second] = $this->setup_signed();
        provider::delete_data_for_users(new approved_userlist($manager->context, 'mod_pdfsigner', [$first->id]));
        $this->assertNull($manager->get_submission($first->id));
        $this->assertNotNull($manager->get_submission($second->id));

        provider::delete_data_for_all_users_in_context($manager->context);
        $this->assertSame(0, $DB->count_records('pdfsigner_submission', ['pdfsignerid' => $manager->instance->id]));
        foreach (['submission', 'previous'] as $area) {
            $this->assertCount(0, get_file_storage()->get_area_files($manager->context->id, 'mod_pdfsigner', $area));
        }
    }
}
