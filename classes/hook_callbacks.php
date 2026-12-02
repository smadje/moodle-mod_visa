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

use core\hook\output\before_footer_html_generation;
use mod_visa\local\inline;

/**
 * Hooks the sign-off display into the course pages.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * On the pages of a course that contains a sign-off activity, loads the script
     * that replaces the [[visa:code]] markers with the sign-off block.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE, $DB;
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        $course = $PAGE->course ?? null;
        if (empty($course->id) || $course->id == SITEID) {
            return;
        }
        if (!$DB->record_exists('visa', ['course' => $course->id])) {
            return;
        }
        $PAGE->requires->js_amd_inline(inline::js((int)$course->id));
    }
}
