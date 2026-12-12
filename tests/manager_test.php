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

/**
 * Tests for the manager and PDF generation.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_pdfsigner\local\manager
 * @covers     \mod_pdfsigner\local\generator
 */
final class manager_test extends \advanced_testcase {
    /** 1x1 transparent PNG. */
    public const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /**
     * Set up a course, a student and an activity with fields.
     *
     * @param array $instancedata Settings of the activity, such as allowresubmit.
     * @return array
     */
    protected function setup_activity(array $instancedata = []): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Ána', 'lastname' => 'Žák']);
        /** @var \mod_pdfsigner_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_pdfsigner');
        $instance = $gen->create_instance(['course' => $course->id] + $instancedata);
        $fields = [
            'name' => $gen->create_field($instance, ['type' => 'fullname', 'label' => 'Name']),
            'date' => $gen->create_field($instance, ['type' => 'date', 'label' => 'Date', 'y' => 0.2]),
            'agree' => $gen->create_field($instance, ['type' => 'checkbox', 'label' => 'Agree', 'y' => 0.3,
                'w' => 0.03, 'h' => 0.02]),
            'sig' => $gen->create_field($instance, ['type' => 'signature', 'label' => 'Signature', 'y' => 0.5]),
            'allergies' => $gen->create_field($instance, ['type' => 'text', 'label' => 'Allergies', 'page' => 2,
                'required' => 0]),
        ];
        $cm = get_fast_modinfo($course)->get_cm($instance->cmid);
        $manager = new manager($cm, \context_module::instance($cm->id));
        return [$course, $student, $manager, $fields];
    }

    public function test_submit_generates_pdf(): void {
        [$course, $student, $manager, $f] = $this->setup_activity();
        $this->setUser($student);
        $sink = $this->redirectEvents();

        $submission = $manager->submit($student, [
            $f['name']->id => 'Someone Else',
            $f['date']->id => '2026-03-01',
            $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG,
        ]);

        $file = $manager->get_submission_file($submission);
        $this->assertNotNull($file);
        $content = $file->get_content();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertSame(hash('sha256', $content), $submission->filehash);
        // Two template pages, no more.
        $this->assertSame(2, preg_match_all('~/Type\s*/Page[^s]~', $content));
        $stored = json_decode($submission->data, true);
        $this->assertSame('Ána Žák', $stored[$f['name']->id], 'full name comes from the profile, not the posted value');
        $this->assertArrayNotHasKey($f['sig']->id, $stored, 'signature images are not stored outside the PDF');

        $events = array_filter($sink->get_events(), fn($e) => $e instanceof event\submission_created);
        $this->assertCount(1, $events);
    }

    public function test_before_sign_hook(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        $values = [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG];
        $seen = null;
        $this->redirectHook(hook\before_sign::class, function (hook\before_sign $hook) use (&$seen) {
            $seen = $hook->extra;
            if (empty($hook->extra['agree'])) {
                throw new \moodle_exception('nopermissions', 'error', '', 'sign');
            }
        });

        try {
            $manager->submit($student, $values, ['agree' => '']);
            $this->fail('a callback can refuse the signature');
        } catch (\moodle_exception $e) {
            $this->assertNull($manager->get_submission($student->id));
        }
        $manager->submit($student, $values, ['agree' => '1']);
        $this->assertSame(['agree' => '1'], $seen);
        $this->assertNotNull($manager->get_submission($student->id));
    }

    public function test_required_field_missing(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        $this->expectException(\moodle_exception::class);
        $manager->submit($student, [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1']);
    }

    public function test_invalid_signature_rejected(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        $this->expectExceptionMessage(get_string('invalidsignature', 'mod_pdfsigner'));
        $manager->submit($student, [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . base64_encode('<svg onload=alert(1)>')]);
    }

    public function test_invalid_date_rejected(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        $this->expectException(\moodle_exception::class);
        $manager->submit($student, [$f['name']->id => 'X', $f['date']->id => '2026-02-31', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG]);
    }

    public function test_resubmission(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        $values = [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG];
        $manager->submit($student, $values);
        try {
            $manager->submit($student, $values);
            $this->fail('Resubmission should be refused');
        } catch (\moodle_exception $e) {
            $this->assertSame('alreadysubmitted', $e->errorcode);
        }

        [, $student, $manager, $f] = $this->setup_activity(['allowresubmit' => 1]);
        $values = [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG];
        $first = $manager->submit($student, $values);
        $second = $manager->submit($student, $values);
        $this->assertEquals($first->id, $second->id);
    }

    public function test_long_text(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        /** @var \mod_pdfsigner_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_pdfsigner');
        $long = $gen->create_field($manager->instance, ['type' => 'longtext', 'label' => 'Strengths', 'y' => 0.5,
            'h' => 0.1, 'w' => 0.6]);
        $type = local\field_types::get('longtext');
        $this->assertSame("One two\n\nThree", $type->clean_value($long, "  One \t two\r\n\n\n\nThree  "));
        $cleaned = $type->clean_value($long, str_repeat('a', 4000));
        $this->assertSame(local\fieldtype\longtext::MAXLENGTH, \core_text::strlen($cleaned));

        $submission = $manager->submit($student, [$f['name']->id => 'X', $f['date']->id => '2026-03-01',
            $f['agree']->id => '1', $f['sig']->id => 'data:image/png;base64,' . self::PNG,
            $long->id => str_repeat("I can explain the safety rules to a new colleague.\n", 40)]);
        $this->assertStringStartsWith('%PDF-', $manager->get_submission_file($submission)->get_content());
        $stored = json_decode($submission->data, true)[$long->id];
        $this->assertStringContainsString("safety rules to a new colleague.\nI can", $stored);
    }

    public function test_request_new_signatures(): void {
        [, $student, $manager, $f] = $this->setup_activity(['completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmit' => 1]);
        $values = [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG];
        $first = $manager->submit($student, $values);
        $completion = new completion\custom_completion($manager->cm, $student->id);
        $this->assertSame(COMPLETION_COMPLETE, $completion->get_state('completionsubmit'));
        $this->assertFalse($manager->can_submit($student->id));

        $sink = $this->redirectEvents();
        $manager->request_new_signatures();
        $this->assertCount(1, array_filter($sink->get_events(), fn($e) => $e instanceof event\signatures_requested));
        $first = $manager->get_submission($student->id);
        $this->assertFalse($manager->is_current($first));
        $this->assertTrue($manager->can_submit($student->id));
        $this->assertSame(COMPLETION_INCOMPLETE, $completion->get_state('completionsubmit'));
        $this->assertCount(0, $manager->get_previous_files($first), 'the old copy is only kept once the new one is signed');

        $second = $manager->submit($student, $values);
        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(2, $second->version);
        $this->assertTrue($manager->is_current($second));
        $this->assertSame(COMPLETION_COMPLETE, $completion->get_state('completionsubmit'));
        $previous = $manager->get_previous_files($second);
        $this->assertCount(1, $previous);
        $this->assertStringStartsWith('Version 1 - ', reset($previous)->get_filename());
        $this->assertSame($first->filehash, hash('sha256', reset($previous)->get_content()));
        $this->assertFalse($manager->can_submit($student->id), 'signed the current version, so no more signing');

        $manager->delete_submission($second);
        $this->assertCount(0, $manager->get_previous_files($second));
    }

    public function test_answers_table(): void {
        [, $student, $manager, $f] = $this->setup_activity();
        $manager->submit($student, [$f['name']->id => 'X', $f['date']->id => '2026-03-01', $f['agree']->id => '1',
            $f['sig']->id => 'data:image/png;base64,' . self::PNG]);
        $manager->request_new_signatures();
        [$columns, $rows] = $manager->get_answers_table();
        $this->assertSame('Name (p.1)', $columns['field' . $f['name']->id]);
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame('Ána Žák', $row['fullname']);
        $this->assertSame('Ána Žák', $row['field' . $f['name']->id]);
        $this->assertSame('2026-03-01', $row['field' . $f['date']->id]);
        $this->assertSame(get_string('yes'), $row['field' . $f['agree']->id]);
        $this->assertSame(get_string('inthepdf', 'mod_pdfsigner'), $row['field' . $f['sig']->id]);
        $this->assertSame(get_string('statusoutdated', 'mod_pdfsigner', 1), $row['status']);
    }

    public function test_save_fields_clamps(): void {
        [, , $manager] = $this->setup_activity();
        $manager->save_fields([['type' => 'text', 'label' => '<b>Hi</b>', 'page' => 0, 'x' => -1, 'y' => 2,
            'w' => 0.5, 'h' => 0, 'required' => true]]);
        $fields = array_values($manager->get_fields());
        $this->assertCount(1, $fields);
        $this->assertEquals(0, $fields[0]->x);
        $this->assertEquals(1, $fields[0]->y);
        $this->assertEquals(1, $fields[0]->page);
        $this->assertGreaterThan(0, $fields[0]->h);
        $this->assertSame('Hi', $fields[0]->label);

        $this->expectException(\moodle_exception::class);
        $manager->save_fields([['type' => 'nope', 'label' => '', 'page' => 1, 'x' => 0, 'y' => 0, 'w' => 0.1, 'h' => 0.1]]);
    }
}
