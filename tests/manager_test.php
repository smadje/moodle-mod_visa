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

namespace mod_visa;

use mod_visa\local\manager;

/**
 * Tests of the sign-off business rules.
 *
 * @package    mod_visa
 * @category   test
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(manager::class)]
final class manager_test extends \advanced_testcase {
    /** @var \stdClass Course used by the tests. */
    protected \stdClass $course;

    /** @var \stdClass Activity record. */
    protected \stdClass $visa;

    /** @var \stdClass Teacher who takes the decisions. */
    protected \stdClass $teacher;

    /** @var \stdClass[] Checkpoints of the activity, indexed from 1 in sequence order. */
    protected array $checkpoints = [];

    /**
     * Creates a course with a sign-off activity, four checkpoints worth 2.5 points and a teacher.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $module = $generator->create_module('visa', ['course' => $this->course->id]);
        $this->visa = $DB->get_record('visa', ['id' => $module->id], '*', MUST_EXIST);
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $plugingenerator = $generator->get_plugin_generator('mod_visa');
        for ($i = 1; $i <= 4; $i++) {
            $this->checkpoints[$i] = $plugingenerator->create_checkpoint($this->visa);
        }
    }

    /**
     * Creates a student enrolled in the course.
     *
     * @return \stdClass
     */
    protected function student(): \stdClass {
        return $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    /**
     * Grade of a student in the gradebook.
     *
     * @param int $userid
     * @return float|null null if there is no grade
     */
    protected function gradebook_grade(int $userid): ?float {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $grades = grade_get_grades($this->course->id, 'mod', 'visa', $this->visa->id, $userid);
        $grade = $grades->items[0]->grades[$userid]->grade ?? null;
        return $grade === null ? null : (float)$grade;
    }

    /**
     * Queue as a list of "student key:checkpoint number" entries.
     *
     * @param array $names user id => key
     * @return string[]
     */
    protected function queue_summary(array $names): array {
        $numbers = [];
        foreach ($this->checkpoints as $number => $checkpoint) {
            $numbers[$checkpoint->id] = $number;
        }
        $summary = [];
        foreach (manager::queue($this->visa->id) as $request) {
            $summary[] = $names[$request->userid] . ':' . $numbers[$request->checkpointid];
        }
        return $summary;
    }

    /**
     * Scales and manual grades are read with a comma or a dot.
     */
    public function test_parse_scale_and_points(): void {
        $this->assertSame([2.0, 1.0, 0.5], manager::parse_scale('2 ; 1 ; 0,5'));
        $this->assertNull(manager::parse_scale('2 ; x'));
        $this->assertNull(manager::parse_scale(''));
        $this->assertSame('2;1;0.5', manager::normalise_scale([2.0, 1.0, 0.5]));
        $this->assertSame(0.5, manager::parse_points('0,5'));
        $this->assertSame(0.0, manager::parse_points(''));
        $this->assertNull(manager::parse_points('abc'));
        $this->assertNull(manager::parse_points('-1'));
        $this->assertEqualsWithDelta(10.0, manager::max_grade($this->visa->id), 0.00001);
    }

    /**
     * A validated sign-off earns the points of the attempt and opens the answer key.
     */
    public function test_request_and_decision(): void {
        $student = $this->student();
        $checkpoint = $this->checkpoints[1];
        $this->assertFalse(manager::is_unlocked($checkpoint, manager::result($checkpoint, $student->id)));
        $this->assertSame('ok', manager::request($this->visa, $checkpoint, $student->id));
        $this->assertSame('already', manager::request($this->visa, $checkpoint, $student->id));
        $this->assertCount(1, manager::queue($this->visa->id));

        // First attempt sent back: one attempt used, no points, still locked.
        $this->assertTrue(manager::decide($this->visa, $checkpoint, $student->id, false, 'Try again', $this->teacher->id));
        $result = manager::result($checkpoint, $student->id);
        $this->assertEquals(manager::R_RETRY, $result->status);
        $this->assertEquals(1, $result->attemptsused);
        $this->assertFalse(manager::is_unlocked($checkpoint, $result));
        $this->assertCount(0, manager::queue($this->visa->id));

        // Second attempt validated: points of the second attempt.
        $this->assertSame('ok', manager::request($this->visa, $checkpoint, $student->id));
        $this->assertTrue(manager::decide($this->visa, $checkpoint, $student->id, true, '', $this->teacher->id));
        $result = manager::result($checkpoint, $student->id);
        $this->assertEquals(manager::R_VALIDATED, $result->status);
        $this->assertEqualsWithDelta(1.0, (float)$result->points, 0.00001);
        $this->assertTrue(manager::is_unlocked($checkpoint, $result));
        $this->assertSame('done', manager::request($this->visa, $checkpoint, $student->id));
        $this->assertEqualsWithDelta(1.0, manager::total_points($this->visa->id, $student->id), 0.00001);
        $this->assertEqualsWithDelta(1.0, $this->gradebook_grade($student->id), 0.00001);
    }

    /**
     * When the attempts have run out, the sign-off is worth 0 and the answer key opens.
     */
    public function test_attempts_exhausted(): void {
        $student = $this->student();
        $checkpoint = $this->checkpoints[1];
        manager::decide($this->visa, $checkpoint, $student->id, false, '', $this->teacher->id);
        manager::decide($this->visa, $checkpoint, $student->id, false, '', $this->teacher->id);
        $result = manager::result($checkpoint, $student->id);
        $this->assertEquals(manager::R_EXHAUSTED, $result->status);
        $this->assertTrue(manager::is_unlocked($checkpoint, $result));
        $this->assertFalse(manager::close_with_grade($this->visa, $checkpoint, $student->id, 1.0, '', $this->teacher->id));
        $this->assertFalse(manager::mark_absent($this->visa, $checkpoint, $student->id, $this->teacher->id));
    }

    /**
     * Closing without sign-off awards the grade, closes the sign-off and opens the answer key for that student only.
     */
    public function test_close_with_grade(): void {
        global $DB;
        $student = $this->student();
        $other = $this->student();
        $checkpoint = $this->checkpoints[1];

        $this->assertTrue(manager::close_with_grade($this->visa, $checkpoint, $student->id, 0.0, '', $this->teacher->id));
        $result = manager::result($checkpoint, $student->id);
        $this->assertEquals(manager::R_CLOSED, $result->status);
        $this->assertEquals(0, $result->attemptsused);
        $this->assertTrue(manager::is_unlocked($checkpoint, $result));
        $this->assertSame('done', manager::request($this->visa, $checkpoint, $student->id));
        $this->assertFalse(manager::decide($this->visa, $checkpoint, $student->id, true, '', $this->teacher->id));
        $this->assertFalse(manager::is_unlocked($checkpoint, manager::result($checkpoint, $other->id)));
        $this->assertEqualsWithDelta(0.0, $this->gradebook_grade($student->id), 0.00001);

        $history = $DB->get_records('visa_request', ['userid' => $student->id]);
        $this->assertCount(1, $history);
        $row = reset($history);
        $this->assertEquals(manager::Q_CLOSED_MANUAL, $row->status);
        $this->assertEquals($this->teacher->id, $row->decidedby);

        // The grade is capped at the first-attempt points and can be corrected by closing again.
        $this->assertTrue(manager::close_with_grade($this->visa, $checkpoint, $other->id, 1.5, 'Catch up', $this->teacher->id));
        $this->assertEqualsWithDelta(1.5, (float)manager::result($checkpoint, $other->id)->points, 0.00001);
        $this->assertSame('Catch up', manager::closing_comment($checkpoint, $other->id));
        $this->assertTrue(manager::close_with_grade($this->visa, $checkpoint, $other->id, 5.0, '', $this->teacher->id));
        $this->assertEqualsWithDelta(2.5, (float)manager::result($checkpoint, $other->id)->points, 0.00001);
        $this->assertEqualsWithDelta(2.5, $this->gradebook_grade($other->id), 0.00001);
    }

    /**
     * Closing takes a pending request out of the queue and keeps the attempts already used.
     */
    public function test_close_with_pending_request_and_used_attempt(): void {
        $student = $this->student();
        $checkpoint = $this->checkpoints[1];
        manager::request($this->visa, $checkpoint, $student->id);
        manager::decide($this->visa, $checkpoint, $student->id, false, '', $this->teacher->id);
        $this->assertTrue(manager::is_closable_in_bulk((int)manager::result($checkpoint, $student->id)->status));
        manager::request($this->visa, $checkpoint, $student->id);
        $this->assertFalse(manager::is_closable_in_bulk((int)manager::result($checkpoint, $student->id)->status));
        $this->assertCount(1, manager::queue($this->visa->id));

        $this->assertTrue(manager::close_with_grade($this->visa, $checkpoint, $student->id, 0.0, '', $this->teacher->id));
        $this->assertCount(0, manager::queue($this->visa->id));
        $this->assertEquals(1, manager::result($checkpoint, $student->id)->attemptsused);

        // Giving back an attempt has no effect on a closed sign-off.
        manager::give_back_attempt($this->visa, $checkpoint, $student->id);
        $this->assertEquals(manager::R_CLOSED, manager::result($checkpoint, $student->id)->status);
    }

    /**
     * An absence leaves the sign-off out and rescales the grade to the activity total.
     */
    public function test_absence_rescales_the_grade(): void {
        $student = $this->student();
        manager::decide($this->visa, $this->checkpoints[1], $student->id, true, '', $this->teacher->id);
        manager::decide($this->visa, $this->checkpoints[2], $student->id, true, '', $this->teacher->id);
        $this->assertTrue(manager::mark_absent($this->visa, $this->checkpoints[3], $student->id, $this->teacher->id));
        manager::close_with_grade($this->visa, $this->checkpoints[4], $student->id, 0.0, '', $this->teacher->id);

        $result = manager::result($this->checkpoints[3], $student->id);
        $this->assertEquals(manager::R_ABSENT, $result->status);
        $this->assertTrue(manager::is_unlocked($this->checkpoints[3], $result));
        $this->assertSame('done', manager::request($this->visa, $this->checkpoints[3], $student->id));

        // 5 points out of 7.5 available, rescaled to 10.
        $summary = manager::user_grade($this->visa->id, $student->id);
        $this->assertTrue($summary->adjusted);
        $this->assertEqualsWithDelta(7.5, $summary->possible, 0.00001);
        $this->assertEqualsWithDelta(6.66667, $summary->grade, 0.00001);
        $this->assertEqualsWithDelta(6.66667, $this->gradebook_grade($student->id), 0.00001);

        // Replacing the absence by a graded closing gives a plain sum again.
        manager::close_with_grade($this->visa, $this->checkpoints[3], $student->id, 1.0, '', $this->teacher->id);
        $summary = manager::user_grade($this->visa->id, $student->id);
        $this->assertFalse($summary->adjusted);
        $this->assertEqualsWithDelta(6.0, $summary->grade, 0.00001);
        $this->assertEqualsWithDelta(6.0, $this->gradebook_grade($student->id), 0.00001);
    }

    /**
     * A student absent for every sign-off has no grade; all validated plus one absence gives the maximum.
     */
    public function test_absence_edge_cases(): void {
        $absent = $this->student();
        foreach ($this->checkpoints as $checkpoint) {
            manager::mark_absent($this->visa, $checkpoint, $absent->id, $this->teacher->id);
        }
        $summary = manager::user_grade($this->visa->id, $absent->id);
        $this->assertTrue($summary->adjusted);
        $this->assertNull($summary->grade);
        $this->assertNull($this->gradebook_grade($absent->id));

        $best = $this->student();
        foreach ([1, 2, 3] as $number) {
            manager::decide($this->visa, $this->checkpoints[$number], $best->id, true, '', $this->teacher->id);
        }
        manager::mark_absent($this->visa, $this->checkpoints[4], $best->id, $this->teacher->id);
        $this->assertEqualsWithDelta(10.0, manager::user_grade($this->visa->id, $best->id)->grade, 0.00001);

        // A validated sign-off cannot be turned into an absence.
        $this->assertFalse(manager::mark_absent($this->visa, $this->checkpoints[1], $best->id, $this->teacher->id));
        $this->assertEqualsWithDelta(2.5, (float)manager::result($this->checkpoints[1], $best->id)->points, 0.00001);
    }

    /**
     * Resetting a sign-off undoes a closing or an absence and locks the answer key again.
     */
    public function test_reset_result(): void {
        $student = $this->student();
        $checkpoint = $this->checkpoints[1];
        manager::decide($this->visa, $this->checkpoints[2], $student->id, true, '', $this->teacher->id);
        manager::mark_absent($this->visa, $checkpoint, $student->id, $this->teacher->id);
        manager::reset_result($this->visa, $checkpoint, $student->id, $this->teacher->id);

        $this->assertFalse(manager::is_unlocked($checkpoint, manager::result($checkpoint, $student->id)));
        $summary = manager::user_grade($this->visa->id, $student->id);
        $this->assertFalse($summary->adjusted);
        $this->assertEqualsWithDelta(2.5, $summary->grade, 0.00001);
        $this->assertSame('ok', manager::request($this->visa, $checkpoint, $student->id));
    }

    /**
     * The queue serves the earliest sign-off first; urgency only ranks requests for the same sign-off.
     */
    public function test_queue_order(): void {
        $x = $this->student();
        $y = $this->student();
        $z = $this->student();
        $w = $this->student();
        $names = [$x->id => 'x', $y->id => 'y', $z->id => 'z', $w->id => 'w'];

        // The fast student validates sign-off 1, then requests sign-off 2 and 3 while the others ask for sign-off 1.
        manager::request($this->visa, $this->checkpoints[1], $x->id);
        manager::decide($this->visa, $this->checkpoints[1], $x->id, true, '', $this->teacher->id);
        manager::request($this->visa, $this->checkpoints[1], $y->id);
        manager::request($this->visa, $this->checkpoints[2], $x->id);
        $this->assertSame('urgent', manager::request($this->visa, $this->checkpoints[3], $x->id));
        manager::request($this->visa, $this->checkpoints[1], $z->id);
        $this->assertSame(['y:1', 'z:1', 'x:2'], $this->queue_summary($names));

        // An urgent request moves ahead of the other requests for the same sign-off only.
        manager::request($this->visa, $this->checkpoints[1], $w->id);
        $this->assertSame('urgent', manager::request($this->visa, $this->checkpoints[2], $z->id));
        $this->assertSame(['z:1', 'y:1', 'w:1', 'x:2'], $this->queue_summary($names));
    }

    /**
     * Revealing the answer key opens it for everyone and closes the pending requests without using an attempt.
     */
    public function test_reveal(): void {
        global $DB;
        $student = $this->student();
        $checkpoint = $this->checkpoints[1];
        manager::request($this->visa, $checkpoint, $student->id);
        manager::set_revealed($this->visa, $checkpoint, true, $this->teacher->id);

        $checkpoint = $DB->get_record('visa_checkpoint', ['id' => $checkpoint->id], '*', MUST_EXIST);
        $this->assertCount(0, manager::queue($this->visa->id));
        $result = manager::result($checkpoint, $student->id);
        $this->assertEquals(0, $result->attemptsused);
        $this->assertTrue(manager::is_unlocked($checkpoint, $result));
        $this->assertSame('revealed', manager::request($this->visa, $checkpoint, $student->id));
    }

    /**
     * Markers are unique in a course and a free one is suggested.
     */
    public function test_markers(): void {
        $this->assertTrue(manager::code_taken($this->course->id, $this->checkpoints[1]->code));
        $this->assertFalse(manager::code_taken($this->course->id, $this->checkpoints[1]->code, $this->checkpoints[1]->id));
        $this->assertFalse(manager::code_taken($this->course->id, 'unknown'));
        $othercourse = $this->getDataGenerator()->create_course();
        $this->assertFalse(manager::code_taken($othercourse->id, $this->checkpoints[1]->code));
        $this->assertSame('v1', manager::suggest_code($this->course->id));
    }

    /**
     * Deleting a checkpoint removes its requests and results and updates the grades.
     */
    public function test_delete_checkpoint(): void {
        global $DB;
        $student = $this->student();
        manager::decide($this->visa, $this->checkpoints[1], $student->id, true, '', $this->teacher->id);
        manager::decide($this->visa, $this->checkpoints[2], $student->id, true, '', $this->teacher->id);
        $cm = get_coursemodule_from_instance('visa', $this->visa->id, $this->course->id, false, MUST_EXIST);

        manager::delete_checkpoint($this->visa, $this->checkpoints[1], \context_module::instance($cm->id));
        $this->assertFalse($DB->record_exists('visa_checkpoint', ['id' => $this->checkpoints[1]->id]));
        $this->assertFalse($DB->record_exists('visa_result', ['checkpointid' => $this->checkpoints[1]->id]));
        $this->assertFalse($DB->record_exists('visa_request', ['checkpointid' => $this->checkpoints[1]->id]));
        $this->assertEqualsWithDelta(7.5, manager::max_grade($this->visa->id), 0.00001);
        $this->assertEqualsWithDelta(2.5, $this->gradebook_grade($student->id), 0.00001);
    }
}
