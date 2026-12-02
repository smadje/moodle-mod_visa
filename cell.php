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
 * Details of a grid cell: status, history and teacher actions.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\manager;
use mod_visa\local\ui;

require('../../config.php');
require_once($CFG->dirroot . '/mod/visa/lib.php');

$id = required_param('id', PARAM_INT);
$cpid = required_param('cp', PARAM_INT);
$userid = required_param('user', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visa');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/visa:grant', $context);
$visa = $DB->get_record('visa', ['id' => $cm->instance], '*', MUST_EXIST);
$checkpoint = $DB->get_record('visa_checkpoint', ['id' => $cpid, 'visaid' => $visa->id], '*', MUST_EXIST);
$user = core_user::get_user($userid, '*', MUST_EXIST);
if (!is_enrolled($context, $user)) {
    throw new moodle_exception('usernotincourse');
}

$PAGE->set_url('/mod/visa/cell.php', ['id' => $cm->id, 'cp' => $cpid, 'user' => $userid]);
$PAGE->set_context($context);
$PAGE->set_title(format_string($visa->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$result = manager::result($checkpoint, $userid);
$status = (int)$result->status;
$scale = manager::scale_of($checkpoint);
$gridurl = new moodle_url('/mod/visa/view.php', ['id' => $cm->id, 'tab' => 'grid']);

echo $OUTPUT->header();
echo html_writer::div(html_writer::link($gridurl, '← ' . get_string('backtogrid', 'visa')), 'mb-3');
echo $OUTPUT->heading(fullname($user) . ' — ' . format_string($checkpoint->name), 3);

$summary = ui::badge($status);
$summary .= ' ' . get_string('attemptsusedof', 'visa', ['used' => $result->attemptsused, 'max' => count($scale)]);
$summary .= ' · ' . get_string('pointsobtained', 'visa', manager::format_points((float)$result->points));
echo html_writer::div($summary, 'mb-2');
echo html_writer::div(
    get_string('labelcolon', 'visa', get_string('scale', 'visa')) . ' ' . ui::scale_text($checkpoint),
    'small text-muted mb-3'
);
if (trim((string)$checkpoint->memo) !== '') {
    echo html_writer::div(html_writer::tag('strong', get_string('labelcolon', 'visa', get_string('memo', 'visa')) . ' ') .
        format_text($checkpoint->memo, FORMAT_PLAIN, ['context' => $context]), 'alert alert-secondary');
}

$hidden = ['cp' => $cpid, 'user' => $userid, 'back' => 'cell'];
if (!in_array($status, [manager::R_VALIDATED, manager::R_CLOSED, manager::R_ABSENT])) {
    $inner = html_writer::tag('textarea', '', [
        'name' => 'comment', 'rows' => 2, 'class' => 'form-control mb-2',
        'placeholder' => get_string('commentplaceholder', 'visa'),
        'aria-label' => get_string('teachercomment', 'visa'),
    ]);
    $buttons = ui::button(
        get_string('validate', 'visa'),
        'btn btn-success',
        ['name' => 'decision', 'value' => 'validate']
    );
    if ($status !== manager::R_EXHAUSTED) {
        $buttons .= ui::button(
            get_string('retry', 'visa'),
            'btn btn-warning',
            ['name' => 'decision', 'value' => 'retry']
        );
    }
    $inner .= html_writer::div($buttons, 'd-flex flex-wrap gap-2');
    echo ui::form($cm, 'decide', $hidden, $inner, 'grid', 'mb-3');
}
if (!in_array($status, [manager::R_VALIDATED, manager::R_EXHAUSTED])) {
    // Manual closing: grade entered by hand (0 by default), sign-off closed, answer key open.
    $isclosed = $status === manager::R_CLOSED;
    $inner = html_writer::tag('h4', get_string($isclosed ? 'closeedit' : 'closetitle', 'visa'), ['class' => 'h6']);
    $inner .= html_writer::div(get_string('closehelp', 'visa'), 'small text-muted mb-2');
    $inner .= html_writer::tag(
        'label',
        get_string('closepoints', 'visa', manager::format_points($scale[0])),
        ['for' => 'mod-visa-closepoints', 'class' => 'form-label mb-1']
    );
    $inner .= html_writer::empty_tag('input', [
        'type' => 'text', 'inputmode' => 'decimal', 'name' => 'points', 'id' => 'mod-visa-closepoints',
        'value' => $isclosed ? manager::format_points((float)$result->points) : '0',
        'class' => 'form-control mb-2', 'style' => 'max-width: 8rem;',
    ]);
    $inner .= html_writer::tag('textarea', $isclosed ? s(manager::closing_comment($checkpoint, $userid)) : '', [
        'name' => 'comment', 'rows' => 2, 'class' => 'form-control mb-2',
        'placeholder' => get_string('commentplaceholder', 'visa'),
        'aria-label' => get_string('teachercomment', 'visa'),
    ]);
    $buttons = ui::button(get_string($isclosed ? 'closeupdate' : 'closebutton', 'visa'), 'btn btn-primary');
    if ($status !== manager::R_ABSENT) {
        $buttons .= ui::button(get_string('absentbutton', 'visa'), 'btn btn-outline-secondary', [
            'name' => 'absent', 'value' => 1, 'title' => get_string('absenthelp', 'visa'),
            'style' => 'color: ' . ui::ORANGE . '; border-color: ' . ui::ORANGE . ';',
        ]);
    }
    $inner .= html_writer::div($buttons, 'd-flex flex-wrap gap-2');
    $inner .= html_writer::div(get_string('absenthelp', 'visa'), 'small text-muted mt-2');
    echo html_writer::div(ui::form($cm, 'close', $hidden, $inner, 'grid', ''), 'card card-body mb-3');
}
$other = '';
if (
    $result->attemptsused > 0
        && !in_array($status, [manager::R_PENDING, manager::R_VALIDATED, manager::R_CLOSED, manager::R_ABSENT])
) {
    $other .= ui::form(
        $cm,
        'giveback',
        $hidden,
        ui::button(get_string('giveback', 'visa'), 'btn btn-outline-secondary btn-sm'),
        'grid'
    );
}
if (!empty($result->id)) {
    $other .= ui::form(
        $cm,
        'reset',
        $hidden,
        ui::button(get_string('resetresult', 'visa'), 'btn btn-outline-danger btn-sm'),
        'grid'
    );
}
if ($other !== '') {
    echo html_writer::div($other, 'd-flex flex-wrap gap-2 mb-4');
}

echo $OUTPUT->heading(get_string('history', 'visa'), 4);
$requests = $DB->get_records('visa_request', ['checkpointid' => $cpid, 'userid' => $userid], 'timecreated ASC, id ASC');
if (!$requests) {
    echo html_writer::div(get_string('nohistory', 'visa'), 'text-muted');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'table table-sm';
    $table->head = [
        get_string('attempt', 'visa'), get_string('requestedat', 'visa'), get_string('decision', 'visa'),
        get_string('decidedat', 'visa'), get_string('decidedby', 'visa'), get_string('teachercomment', 'visa'),
    ];
    $format = get_string('strftimedatetimeshort', 'langconfig');
    foreach ($requests as $request) {
        $by = $request->decidedby ? core_user::get_user($request->decidedby) : null;
        $table->data[] = [
            in_array((int)$request->status, [manager::Q_CLOSED_MANUAL, manager::Q_ABSENT]) ? '—' : $request->attempt,
            userdate($request->timecreated, $format),
            get_string('qstatus' . (int)$request->status, 'visa') .
                ($request->urgent ? ' (' . get_string('urgent', 'visa') . ')' : ''),
            $request->timedecided ? userdate($request->timedecided, $format) : '',
            $by ? fullname($by) : '',
            s((string)$request->comment),
        ];
    }
    echo html_writer::div(html_writer::table($table), 'table-responsive');
}

echo $OUTPUT->footer();
