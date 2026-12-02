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
 * Cloture en groupe : note commune pour les etudiants qui n'ont pas demande un visa.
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

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visa');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/visa:grant', $context);
$visa = $DB->get_record('visa', ['id' => $cm->instance], '*', MUST_EXIST);
$checkpoint = $DB->get_record('visa_checkpoint', ['id' => $cpid, 'visaid' => $visa->id], '*', MUST_EXIST);

$PAGE->set_url('/mod/visa/closegroup.php', ['id' => $cm->id, 'cp' => $cpid]);
$PAGE->set_context($context);
$PAGE->set_title(format_string($visa->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$users = get_enrolled_users($context, 'mod/visa:request', 0, 'u.*', 'u.lastname ASC, u.firstname ASC', 0, 0, true);
$results = $DB->get_records('visa_result', ['checkpointid' => $checkpoint->id], '', 'userid, status, attemptsused');
$targets = [];
$pending = 0;
foreach ($users as $user) {
    $status = isset($results[$user->id]) ? (int)$results[$user->id]->status : manager::R_TODO;
    if (manager::is_closable_in_bulk($status)) {
        $targets[$user->id] = $status;
    } else if ($status === manager::R_PENDING) {
        $pending++;
    }
}
$scale = manager::scale_of($checkpoint);
$gridurl = new moodle_url('/mod/visa/view.php', ['id' => $cm->id, 'tab' => 'grid']);

echo $OUTPUT->header();
echo html_writer::div(html_writer::link($gridurl, '← ' . get_string('backtogrid', 'visa')), 'mb-3');
echo $OUTPUT->heading(get_string('closegrouptitle', 'visa', format_string($checkpoint->name)), 3);

if ($pending > 0) {
    echo html_writer::div(get_string('closegrouppending', 'visa', $pending), 'alert alert-warning');
}
if (!$targets) {
    echo html_writer::div(get_string('closegroupnone', 'visa'), 'alert alert-info');
    echo $OUTPUT->footer();
    exit;
}

$inner = html_writer::div(get_string('closegroupinfo', 'visa'), 'alert alert-info');
$inner .= html_writer::tag(
    'label',
    get_string('closepoints', 'visa', manager::format_points($scale[0])),
    ['for' => 'mod-visa-closepoints', 'class' => 'form-label mb-1']
);
$inner .= html_writer::empty_tag('input', [
    'type' => 'text', 'inputmode' => 'decimal', 'name' => 'points', 'id' => 'mod-visa-closepoints',
    'value' => '0', 'class' => 'form-control mb-2', 'style' => 'max-width: 8rem;',
]);
$inner .= html_writer::tag('textarea', '', [
    'name' => 'comment', 'rows' => 2, 'class' => 'form-control mb-3',
    'placeholder' => get_string('commentplaceholder', 'visa'),
    'aria-label' => get_string('teachercomment', 'visa'),
]);

$toggle = html_writer::empty_tag('input', [
    'type' => 'checkbox', 'id' => 'mod-visa-closeall', 'class' => 'form-check-input me-2', 'checked' => 'checked',
]);
$inner .= html_writer::div($toggle . html_writer::tag(
    'label',
    get_string('closegroupall', 'visa'),
    ['for' => 'mod-visa-closeall', 'class' => 'form-check-label fw-bold']
), 'form-check mb-2');
foreach ($targets as $targetid => $status) {
    $box = html_writer::empty_tag('input', [
        'type' => 'checkbox', 'name' => 'users[]', 'value' => $targetid, 'id' => 'mod-visa-close-' . $targetid,
        'class' => 'form-check-input me-2 mod-visa-closebox', 'checked' => 'checked',
    ]);
    $label = html_writer::tag(
        'label',
        fullname($users[$targetid]) . ' ' . ui::badge($status),
        ['for' => 'mod-visa-close-' . $targetid, 'class' => 'form-check-label']
    );
    $inner .= html_writer::div($box . $label, 'form-check mb-1');
}
$inner .= html_writer::div(
    ui::button(get_string('closegroupsubmit', 'visa'), 'btn btn-primary') .
    html_writer::link($gridurl, get_string('cancel'), ['class' => 'btn btn-secondary']),
    'd-flex flex-wrap gap-2 mt-3'
);
echo ui::form($cm, 'closegroup', ['cp' => $cpid], $inner, 'grid', '');

$PAGE->requires->js_amd_inline(<<<JS
(function() {
    var all = document.getElementById('mod-visa-closeall');
    if (!all) {
        return;
    }
    all.addEventListener('change', function() {
        document.querySelectorAll('.mod-visa-closebox').forEach(function(box) {
            box.checked = all.checked;
        });
    });
})();
JS);

echo $OUTPUT->footer();
