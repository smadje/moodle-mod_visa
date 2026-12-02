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

use mod_visa\local\inline;

/**
 * Tests of the sign-off markers written in the course material.
 *
 * @package    mod_visa
 * @category   test
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(inline::class)]
final class inline_test extends \advanced_testcase {
    /**
     * Markers received from the browser are cleaned.
     */
    public function test_clean_codes(): void {
        $this->assertSame(['ex4', 'v2'], inline::clean_codes('EX4, v2 ,ex4,<script>,'));
        $this->assertSame([], inline::clean_codes(''));
        $this->assertSame('[[visa:ex4]]', inline::marker('ex4'));
    }

    /**
     * Checkpoints are found from their markers, in their own course only.
     */
    public function test_find(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $plugingenerator = $generator->get_plugin_generator('mod_visa');
        $course = $generator->create_course();
        $module = $generator->create_module('visa', ['course' => $course->id]);
        $visa = $DB->get_record('visa', ['id' => $module->id], '*', MUST_EXIST);
        $first = $plugingenerator->create_checkpoint($visa, ['code' => 'ex4']);
        $plugingenerator->create_checkpoint($visa, ['code' => 'ex5']);
        $othercourse = $generator->create_course();
        $othermodule = $generator->create_module('visa', ['course' => $othercourse->id]);
        $plugingenerator->create_checkpoint((object)['id' => $othermodule->id], ['code' => 'ex9']);

        $found = inline::find($course, ['ex4', 'ex9', 'unknown']);
        $this->assertSame(['ex4'], array_keys($found));
        [$foundvisa, $cm, $context, $checkpoint] = $found['ex4'];
        $this->assertEquals($visa->id, $foundvisa->id);
        $this->assertEquals($module->cmid, $cm->id);
        $this->assertEquals(\context_module::instance($module->cmid)->id, $context->id);
        $this->assertEquals($first->id, $checkpoint->id);
        $this->assertSame([], inline::find($course, []));
    }
}
