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
 * Visas affiches dans le support de cours : etat des blocs, demande et annulation.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\inline;
use mod_visa\local\manager;

define('AJAX_SCRIPT', true);

require('../../config.php');
require_once($CFG->dirroot . '/mod/visa/lib.php');

$courseid = required_param('course', PARAM_INT);
$codes = inline::clean_codes(optional_param('codes', '', PARAM_RAW_TRIMMED));
$action = optional_param('action', '', PARAM_ALPHA);
$code = core_text::strtolower(optional_param('code', '', PARAM_ALPHANUMEXT));

$course = get_course($courseid);
require_login($course, false);
require_sesskey();
$userid = $USER->id;
\core\session\manager::write_close();

$PAGE->set_url('/mod/visa/inline.php', ['course' => $course->id]);
$PAGE->set_context(context_course::instance($course->id));

$message = null;
if ($action !== '') {
    $found = inline::find($course, [$code]);
    if (!isset($found[$code])) {
        throw new moodle_exception('invalidparameter', 'debug');
    }
    [$visa, $cm, $context, $checkpoint] = $found[$code];
    if (!$cm->uservisible) {
        throw new required_capability_exception($context, 'mod/visa:view', 'nopermissions', '');
    }
    require_capability('mod/visa:request', $context);
    if ($action === 'request') {
        $result = manager::request($visa, $checkpoint, $userid);
        $message = [
            'code' => $code,
            'text' => get_string('request_' . $result, 'visa'),
            'type' => $result === 'ok' ? 'success' : 'warning',
        ];
    } else if ($action === 'cancel') {
        $pending = $DB->get_record(
            'visa_request',
            ['checkpointid' => $checkpoint->id, 'userid' => $userid, 'status' => manager::Q_PENDING]
        );
        if ($pending) {
            manager::close_request($pending, manager::Q_CANCELLED_STUDENT, $userid);
            $message = ['code' => $code, 'text' => get_string('requestcancelled', 'visa'), 'type' => 'info'];
        }
    } else {
        throw new moodle_exception('invalidparameter', 'debug');
    }
}

echo json_encode(['blocks' => inline::blocks($course, $codes, $userid), 'message' => $message]);
