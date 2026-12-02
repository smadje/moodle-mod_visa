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

/**
 * List of the sign-off activities of a course.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$PAGE->set_url('/mod/visa/index.php', ['id' => $id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('modulenameplural', 'visa'));
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'visa'));
$items = [];
foreach (get_all_instances_in_course('visa', $course) as $instance) {
    $url = new moodle_url('/mod/visa/view.php', ['id' => $instance->coursemodule]);
    $items[] = html_writer::link($url, format_string($instance->name), $instance->visible ? [] : ['class' => 'dimmed']);
}
echo $items ? html_writer::alist($items) : $OUTPUT->notification(get_string(
    'thereareno',
    'moodle',
    get_string('modulenameplural', 'visa')
), 'info');
echo $OUTPUT->footer();
