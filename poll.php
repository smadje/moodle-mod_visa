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
 * Rafraichissement automatique : renvoie le HTML courant d'une zone et son empreinte.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\ui;

define('AJAX_SCRIPT', true);

require('../../config.php');
require_once($CFG->dirroot . '/mod/visa/lib.php');

$id = required_param('id', PARAM_INT);
$what = required_param('what', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'visa');
require_login($course, false, $cm);
require_sesskey();
$context = context_module::instance($cm->id);
require_capability('mod/visa:view', $context);
$userid = $USER->id;
\core\session\manager::write_close();

$visa = $DB->get_record('visa', ['id' => $cm->instance], '*', MUST_EXIST);
$PAGE->set_url('/mod/visa/poll.php', ['id' => $cm->id, 'what' => $what]);
$PAGE->set_context($context);

if ($what === 'queue') {
    require_capability('mod/visa:grant', $context);
    $html = ui::queue_view($visa, $cm, $context);
} else if ($what === 'grid') {
    require_capability('mod/visa:viewreport', $context);
    $html = ui::grid_view($visa, $cm, $context);
} else {
    $html = ui::student_view($visa, $cm, $context, $userid);
}

echo json_encode(['hash' => sha1($html), 'html' => $html]);
