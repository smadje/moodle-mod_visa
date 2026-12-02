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
 * Creation or editing of a checkpoint.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\manager;
use mod_visa\form\checkpoint_form;

require('../../config.php');
require_once($CFG->dirroot . '/mod/visa/lib.php');

$id = required_param('id', PARAM_INT);
$cpid = optional_param('cp', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visa');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/visa:manage', $context);
$visa = $DB->get_record('visa', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/visa/checkpoint.php', ['id' => $cm->id] + ($cpid ? ['cp' => $cpid] : []));
$PAGE->set_context($context);
$PAGE->set_title(format_string($visa->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$return = new moodle_url('/mod/visa/view.php', ['id' => $cm->id, 'tab' => 'checkpoints']);
$editoroptions = checkpoint_form::editor_options($context);
$fileoptions = checkpoint_form::files_options($context);

if ($cpid) {
    $checkpoint = $DB->get_record('visa_checkpoint', ['id' => $cpid, 'visaid' => $visa->id], '*', MUST_EXIST);
    $checkpoint->scale = str_replace(['.', ';'], [get_string('decsep', 'langconfig'), ' ; '], $checkpoint->scale);
} else {
    $checkpoint = (object)['id' => null, 'answerkey' => '', 'answerkeyformat' => FORMAT_HTML, 'scale' => '1',
        'code' => manager::suggest_code($course->id)];
}
$checkpoint = file_prepare_standard_editor(
    $checkpoint,
    'answerkey',
    $editoroptions,
    $context,
    'mod_visa',
    'answerkey',
    $checkpoint->id
);
$checkpoint = file_prepare_standard_filemanager(
    $checkpoint,
    'answerkeyfiles',
    $fileoptions,
    $context,
    'mod_visa',
    'answerkeyfiles',
    $checkpoint->id
);
$checkpoint->cp = $cpid;
unset($checkpoint->id);
$checkpoint->id = $cm->id;

$form = new checkpoint_form($PAGE->url, ['editoroptions' => $editoroptions, 'fileoptions' => $fileoptions,
    'courseid' => $course->id]);
$form->set_data($checkpoint);

if ($form->is_cancelled()) {
    redirect($return);
} else if ($data = $form->get_data()) {
    $record = (object)[
        'visaid' => $visa->id,
        'name' => $data->name,
        'code' => core_text::strtolower(trim($data->code)),
        'expected' => $data->expected,
        'memo' => $data->memo,
        'scale' => manager::normalise_scale(manager::parse_scale($data->scale)),
        'timemodified' => time(),
    ];
    if ($cpid) {
        $record->id = $cpid;
        $DB->update_record('visa_checkpoint', $record);
    } else {
        $record->answerkey = '';
        $record->answerkeyformat = FORMAT_HTML;
        $record->sortorder = 1 + (int)$DB->get_field('visa_checkpoint', 'MAX(sortorder)', ['visaid' => $visa->id]);
        $record->id = $DB->insert_record('visa_checkpoint', $record);
    }
    $data->id = $record->id;
    $data = file_postupdate_standard_editor(
        $data,
        'answerkey',
        $editoroptions,
        $context,
        'mod_visa',
        'answerkey',
        $record->id
    );
    file_postupdate_standard_filemanager(
        $data,
        'answerkeyfiles',
        $fileoptions,
        $context,
        'mod_visa',
        'answerkeyfiles',
        $record->id
    );
    $DB->update_record('visa_checkpoint', (object)[
        'id' => $record->id, 'answerkey' => $data->answerkey, 'answerkeyformat' => $data->answerkeyformat,
    ]);
    manager::push_grades($visa);
    redirect($return, get_string('checkpointsaved', 'visa'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string($cpid ? 'editcheckpoint' : 'addcheckpoint', 'visa'), 3);
$form->display();
echo $OUTPUT->footer();
