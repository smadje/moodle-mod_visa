<?php
// This file is part of Moodle - http://moodle.org/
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

namespace mod_visa\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use mod_visa\local\manager;

/**
 * Tests of the privacy provider.
 *
 * @package    mod_visa
 * @category   test
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Requests, results and decisions are found, then deleted for one user only.
     */
    public function test_contexts_users_and_deletion(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $module = $generator->create_module('visa', ['course' => $course->id]);
        $visa = $DB->get_record('visa', ['id' => $module->id], '*', MUST_EXIST);
        $context = \context_module::instance($module->cmid);
        $checkpoint = $generator->get_plugin_generator('mod_visa')->create_checkpoint($visa);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $other = $generator->create_and_enrol($course, 'student');
        $outsider = $generator->create_user();

        manager::request($visa, $checkpoint, $student->id);
        manager::decide($visa, $checkpoint, $student->id, true, 'Well done', $teacher->id);
        manager::request($visa, $checkpoint, $other->id);

        // The student, the other student and the teacher who decided all have data in the activity.
        foreach ([$student, $other, $teacher] as $user) {
            $this->assertEquals([$context->id], provider::get_contexts_for_userid($user->id)->get_contextids());
        }
        $this->assertEmpty(provider::get_contexts_for_userid($outsider->id)->get_contextids());

        $userlist = new userlist($context, 'mod_visa');
        provider::get_users_in_context($userlist);
        $userids = $userlist->get_userids();
        sort($userids);
        $this->assertEquals([$student->id, $other->id], $userids);

        // Deleting the data of one student leaves the other student untouched.
        provider::delete_data_for_user(new approved_contextlist($student, 'mod_visa', [$context->id]));
        $this->assertFalse($DB->record_exists('visa_request', ['userid' => $student->id]));
        $this->assertFalse($DB->record_exists('visa_result', ['userid' => $student->id]));
        $this->assertTrue($DB->record_exists('visa_request', ['userid' => $other->id]));
        $this->assertTrue($DB->record_exists('visa_result', ['userid' => $other->id]));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertFalse($DB->record_exists('visa_request', ['visaid' => $visa->id]));
        $this->assertFalse($DB->record_exists('visa_result', ['visaid' => $visa->id]));
    }
}
