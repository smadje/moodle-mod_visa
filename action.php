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
 * Traitement des actions (demande, decision, devoilement, parametrage).
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\manager;
use core\output\notification;

require('../../config.php');
require_once($CFG->dirroot . '/mod/visa/lib.php');

$id = required_param('id', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);
$tab = optional_param('tab', '', PARAM_ALPHA);
$cpid = optional_param('cp', 0, PARAM_INT);
$userid = optional_param('user', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$back = optional_param('back', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visa');
require_login($course, false, $cm);
require_sesskey();
$context = context_module::instance($cm->id);
$visa = $DB->get_record('visa', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/visa/action.php', ['id' => $cm->id]);
$PAGE->set_context($context);
$PAGE->set_title(format_string($visa->name));
$PAGE->set_heading(format_string($course->fullname));

$return = new moodle_url('/mod/visa/view.php', ['id' => $cm->id] + ($tab ? ['tab' => $tab] : []));
if ($back === 'cell' && $cpid && $userid) {
    $return = new moodle_url('/mod/visa/cell.php', ['id' => $cm->id, 'cp' => $cpid, 'user' => $userid]);
}

$checkpoint = null;
if ($cpid) {
    $checkpoint = $DB->get_record('visa_checkpoint', ['id' => $cpid, 'visaid' => $visa->id], '*', MUST_EXIST);
}

// Page de confirmation avant une action sensible.
$askconfirm = function (string $message, array $params, moodle_url $return) use ($OUTPUT) {
    echo $OUTPUT->header();
    $yes = new moodle_url('/mod/visa/action.php', $params + ['confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->confirm($message, $yes, $return);
    echo $OUTPUT->footer();
    exit;
};

$message = '';
$type = notification::NOTIFY_SUCCESS;

switch ($action) {
    case 'request':
        require_capability('mod/visa:request', $context);
        $code = manager::request($visa, $checkpoint, $USER->id);
        $message = get_string('request_' . $code, 'visa');
        $type = $code === 'ok' ? notification::NOTIFY_SUCCESS : notification::NOTIFY_WARNING;
        break;

    case 'cancel':
        require_capability('mod/visa:request', $context);
        $pending = $DB->get_record(
            'visa_request',
            ['checkpointid' => $checkpoint->id, 'userid' => $USER->id, 'status' => manager::Q_PENDING]
        );
        if ($pending) {
            manager::close_request($pending, manager::Q_CANCELLED_STUDENT, $USER->id);
            $message = get_string('requestcancelled', 'visa');
        }
        break;

    case 'decide':
        require_capability('mod/visa:grant', $context);
        $decision = required_param('decision', PARAM_ALPHA);
        $comment = optional_param('comment', '', PARAM_TEXT);
        $requestid = optional_param('request', 0, PARAM_INT);
        if ($requestid) {
            $request = $DB->get_record('visa_request', ['id' => $requestid, 'visaid' => $visa->id], '*', MUST_EXIST);
            if ((int)$request->status !== manager::Q_PENDING) {
                $message = get_string('alreadydecided', 'visa');
                $type = notification::NOTIFY_WARNING;
                break;
            }
            $checkpoint = $DB->get_record('visa_checkpoint', ['id' => $request->checkpointid], '*', MUST_EXIST);
            $userid = $request->userid;
            if ($decision === 'cancel') {
                manager::close_request($request, manager::Q_CANCELLED_TEACHER, $USER->id);
                $message = get_string('requestcancelled', 'visa');
                break;
            }
        }
        if (!$checkpoint || !$userid || !in_array($decision, ['validate', 'retry'])) {
            throw new moodle_exception('invalidparameter', 'debug');
        }
        if (!is_enrolled($context, $userid)) {
            throw new moodle_exception('usernotincourse');
        }
        $done = manager::decide($visa, $checkpoint, $userid, $decision === 'validate', $comment, $USER->id);
        if ($done) {
            $message = get_string($decision === 'validate' ? 'decisionvalidated' : 'decisionretry', 'visa');
        } else {
            $message = get_string('alreadydecided', 'visa');
            $type = notification::NOTIFY_WARNING;
        }
        break;

    case 'giveback':
        require_capability('mod/visa:grant', $context);
        manager::give_back_attempt($visa, $checkpoint, $userid);
        $message = get_string('attemptgivenback', 'visa');
        break;

    case 'reset':
        require_capability('mod/visa:grant', $context);
        if (!$confirm) {
            $askconfirm(
                get_string('confirmreset', 'visa'),
                ['id' => $cm->id, 'action' => 'reset', 'cp' => $cpid, 'user' => $userid, 'back' => 'cell'],
                $return
            );
        }
        manager::reset_result($visa, $checkpoint, $userid, $USER->id);
        $message = get_string('resultreset', 'visa');
        break;

    case 'close':
        require_capability('mod/visa:grant', $context);
        if (!$checkpoint || !$userid) {
            throw new moodle_exception('invalidparameter', 'debug');
        }
        if (!is_enrolled($context, $userid)) {
            throw new moodle_exception('usernotincourse');
        }
        if ($back !== 'cell' && $tab === 'grid') {
            // Cloture depuis la grille : on revient sur la ligne de l'etudiant.
            $return->set_anchor('mod-visa-u' . $userid);
        }
        if (optional_param('absent', 0, PARAM_BOOL)) {
            // Bouton ABS : visa ferme, corrige ouvert, visa sorti du calcul de la note.
            if (manager::mark_absent($visa, $checkpoint, $userid, $USER->id)) {
                $message = get_string('absentdone', 'visa', [
                    'name' => fullname(core_user::get_user($userid, '*', MUST_EXIST)),
                    'visa' => format_string($checkpoint->name),
                ]);
            } else {
                $message = get_string('alreadydecided', 'visa');
                $type = notification::NOTIFY_WARNING;
            }
            break;
        }
        $points = manager::parse_points(optional_param('points', '0', PARAM_RAW_TRIMMED));
        if ($points === null) {
            $message = get_string('closepointsinvalid', 'visa');
            $type = notification::NOTIFY_ERROR;
            break;
        }
        $comment = optional_param('comment', '', PARAM_TEXT);
        if (manager::close_with_grade($visa, $checkpoint, $userid, $points, $comment, $USER->id)) {
            $message = get_string('closedone', 'visa', [
                'name' => fullname(core_user::get_user($userid, '*', MUST_EXIST)),
                'visa' => format_string($checkpoint->name),
                'points' => manager::format_points((float)manager::result($checkpoint, $userid)->points),
            ]);
        } else {
            $message = get_string('alreadydecided', 'visa');
            $type = notification::NOTIFY_WARNING;
        }
        break;

    case 'closegroup':
        require_capability('mod/visa:grant', $context);
        if (!$checkpoint) {
            throw new moodle_exception('invalidparameter', 'debug');
        }
        $return = new moodle_url('/mod/visa/view.php', ['id' => $cm->id, 'tab' => 'grid']);
        $points = manager::parse_points(optional_param('points', '0', PARAM_RAW_TRIMMED));
        if ($points === null) {
            $return = new moodle_url('/mod/visa/closegroup.php', ['id' => $cm->id, 'cp' => $checkpoint->id]);
            $message = get_string('closepointsinvalid', 'visa');
            $type = notification::NOTIFY_ERROR;
            break;
        }
        $comment = optional_param('comment', '', PARAM_TEXT);
        $closed = 0;
        foreach (optional_param_array('users', [], PARAM_INT) as $targetid) {
            // Seuls les visas ni termines ni en attente dans la file sont clotures en groupe.
            if (
                !is_enrolled($context, $targetid, 'mod/visa:request')
                    || !manager::is_closable_in_bulk((int)manager::result($checkpoint, $targetid)->status)
            ) {
                continue;
            }
            if (manager::close_with_grade($visa, $checkpoint, $targetid, $points, $comment, $USER->id)) {
                $closed++;
            }
        }
        $message = get_string('closegroupdone', 'visa', $closed);
        if ($closed === 0) {
            $type = notification::NOTIFY_WARNING;
        }
        break;

    case 'reveal':
    case 'unreveal':
        require_capability('mod/visa:grant', $context);
        $targets = $checkpoint ? [$checkpoint] : manager::checkpoints($visa->id);
        if ($action === 'reveal' && !$confirm) {
            $askconfirm(
                get_string(
                    $checkpoint ? 'confirmreveal' : 'confirmrevealall',
                    'visa',
                    $checkpoint ? format_string($checkpoint->name) : null
                ),
                ['id' => $cm->id, 'action' => 'reveal', 'cp' => $cpid, 'tab' => $tab],
                $return
            );
        }
        foreach ($targets as $target) {
            manager::set_revealed($visa, $target, $action === 'reveal', $USER->id);
        }
        manager::push_grades($visa);
        $message = get_string($action === 'reveal' ? 'revealdone' : 'unrevealdone', 'visa');
        break;

    case 'toggleopen':
        require_capability('mod/visa:grant', $context);
        $DB->set_field('visa', 'requestsopen', empty($visa->requestsopen) ? 1 : 0, ['id' => $visa->id]);
        break;

    case 'moveup':
    case 'movedown':
        require_capability('mod/visa:manage', $context);
        manager::move_checkpoint($visa, $checkpoint->id, $action === 'moveup' ? -1 : 1);
        break;

    case 'deletecp':
        require_capability('mod/visa:manage', $context);
        if (!$confirm) {
            $askconfirm(
                get_string('confirmdeletecp', 'visa', format_string($checkpoint->name)),
                ['id' => $cm->id, 'action' => 'deletecp', 'cp' => $cpid, 'tab' => 'checkpoints'],
                $return
            );
        }
        manager::delete_checkpoint($visa, $checkpoint, $context);
        $message = get_string('checkpointdeleted', 'visa');
        break;

    default:
        throw new moodle_exception('invalidparameter', 'debug');
}

if ($message !== '') {
    redirect($return, $message, null, $type);
}
redirect($return);
