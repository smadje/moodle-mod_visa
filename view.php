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
 * Page principale : ecran etudiant ou onglets enseignant.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\ui;

require('../../config.php');
require_once($CFG->dirroot . '/mod/visa/lib.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
$tab = optional_param('tab', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visa');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/visa:view', $context);
$visa = $DB->get_record('visa', ['id' => $cm->instance], '*', MUST_EXIST);

$isteacher = has_capability('mod/visa:grant', $context);
$canmanage = has_capability('mod/visa:manage', $context);
$tabs = [];
if ($isteacher) {
    $tabs[] = 'queue';
    $tabs[] = 'grid';
}
if ($canmanage) {
    $tabs[] = 'checkpoints';
}
if ($tabs && !in_array($tab, $tabs)) {
    // Sans point de controle, l'enseignant arrive directement sur le parametrage.
    $empty = !$DB->record_exists('visa_checkpoint', ['visaid' => $visa->id]);
    $tab = ($empty && $canmanage) ? 'checkpoints' : $tabs[0];
}
if (!$tabs) {
    $tab = '';
}

$event = \mod_visa\event\course_module_viewed::create(['objectid' => $visa->id, 'context' => $context]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('visa', $visa);
$event->trigger();
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$PAGE->set_url('/mod/visa/view.php', ['id' => $cm->id] + ($tab ? ['tab' => $tab] : []));
$PAGE->set_title(format_string($visa->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();

if ($tabs) {
    $objects = [];
    foreach ($tabs as $name) {
        $objects[] = new tabobject(
            $name,
            new moodle_url('/mod/visa/view.php', ['id' => $cm->id, 'tab' => $name]),
            get_string('tab' . $name, 'visa')
        );
    }
    echo $OUTPUT->tabtree($objects, $tab);
    if ($tab === 'queue') {
        echo ui::teacher_toolbar($visa, $cm, 'queue');
        echo ui::live_region(ui::queue_view($visa, $cm, $context));
        $PAGE->requires->js_amd_inline(ui::poll_js($cm, 'queue'));
    } else if ($tab === 'grid') {
        echo ui::teacher_toolbar($visa, $cm, 'grid');
        echo ui::live_region(ui::grid_view($visa, $cm, $context));
        $PAGE->requires->js_amd_inline(ui::poll_js($cm, 'grid'));
    } else {
        echo ui::checkpoints_view($visa, $cm, $context);
    }
} else {
    echo ui::live_region(ui::student_view($visa, $cm, $context, $USER->id));
    $PAGE->requires->js_amd_inline(ui::poll_js($cm, 'mine'));
}

echo $OUTPUT->footer();
