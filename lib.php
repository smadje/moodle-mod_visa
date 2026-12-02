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
 * Fonctions appelees par Moodle pour le module mod_visa.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_visa\local\manager;

/**
 * Fonctionnalites prises en charge.
 *
 * @param string $feature
 * @return mixed
 */
function visa_supports($feature) {
    return match ($feature) {
        FEATURE_MOD_INTRO => true,
        FEATURE_SHOW_DESCRIPTION => true,
        FEATURE_BACKUP_MOODLE2 => true,
        FEATURE_GRADE_HAS_GRADE => true,
        FEATURE_GRADE_OUTCOMES => false,
        FEATURE_COMPLETION_TRACKS_VIEWS => true,
        FEATURE_GROUPS => false,
        FEATURE_GROUPINGS => false,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_ASSESSMENT,
        default => null,
    };
}

/**
 * Cree une activite.
 *
 * @param stdClass $data
 * @param mod_visa_mod_form|null $mform
 * @return int
 */
function visa_add_instance($data, $mform = null) {
    global $DB;
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->requestsopen = empty($data->requestsopen) ? 0 : 1;
    $data->id = $DB->insert_record('visa', $data);
    visa_grade_item_update($data);
    return $data->id;
}

/**
 * Met a jour une activite.
 *
 * @param stdClass $data
 * @param mod_visa_mod_form|null $mform
 * @return bool
 */
function visa_update_instance($data, $mform = null) {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = time();
    $data->requestsopen = empty($data->requestsopen) ? 0 : 1;
    $DB->update_record('visa', $data);
    visa_grade_item_update($DB->get_record('visa', ['id' => $data->id], '*', MUST_EXIST));
    return true;
}

/**
 * Supprime une activite et ses donnees.
 *
 * @param int $id
 * @return bool
 */
function visa_delete_instance($id) {
    global $DB;
    $visa = $DB->get_record('visa', ['id' => $id]);
    if (!$visa) {
        return false;
    }
    $DB->delete_records('visa_request', ['visaid' => $id]);
    $DB->delete_records('visa_result', ['visaid' => $id]);
    $DB->delete_records('visa_checkpoint', ['visaid' => $id]);
    $DB->delete_records('visa', ['id' => $id]);
    visa_grade_item_delete($visa);
    return true;
}

/**
 * Cree ou met a jour l'element du carnet de notes.
 *
 * @param stdClass $visa
 * @param mixed $grades
 * @return int
 */
function visa_grade_item_update($visa, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    $params = ['itemname' => $visa->name];
    if (isset($visa->cmidnumber)) {
        $params['idnumber'] = $visa->cmidnumber;
    }
    $max = manager::max_grade($visa->id);
    if ($max > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax'] = $max;
        $params['grademin'] = 0;
    } else {
        $params['gradetype'] = GRADE_TYPE_NONE;
    }
    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/visa', $visa->course, 'mod', 'visa', $visa->id, 0, $grades, $params);
}

/**
 * Supprime l'element du carnet de notes.
 *
 * @param stdClass $visa
 * @return int
 */
function visa_grade_item_delete($visa) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/visa', $visa->course, 'mod', 'visa', $visa->id, 0, null, ['deleted' => 1]);
}

/**
 * Notes des etudiants pour le carnet de notes.
 *
 * Seuls les etudiants ayant au moins un resultat recoivent une note ; des qu'un
 * corrige est devoile a la classe, tous les inscrits en recoivent une (0 par defaut).
 *
 * @param stdClass $visa
 * @param int $userid 0 = tous
 * @return array
 */
function visa_get_user_grades($visa, $userid = 0) {
    global $DB;
    $params = ['visaid' => $visa->id];
    $where = 'visaid = :visaid';
    if ($userid) {
        $where .= ' AND userid = :userid';
        $params['userid'] = $userid;
    }
    $byuser = [];
    $dates = [];
    foreach ($DB->get_records_select('visa_result', $where, $params) as $result) {
        $byuser[$result->userid][$result->checkpointid] = $result;
        $dates[$result->userid] = max($dates[$result->userid] ?? 0, (int)$result->timemodified);
    }
    $checkpoints = manager::checkpoints($visa->id);
    $grades = [];
    foreach ($byuser as $uid => $results) {
        // Les visas « Absent » sortent du calcul : la note est ramenee au total de l'activite.
        $summary = manager::grade_summary($checkpoints, $results);
        $grades[$uid] = (object)[
            'userid' => $uid,
            'rawgrade' => $summary->grade,
            'dategraded' => $dates[$uid],
            'feedback' => $summary->adjusted ? get_string('gradeadjusted', 'visa') : null,
            'feedbackformat' => FORMAT_PLAIN,
        ];
    }
    if ($DB->record_exists('visa_checkpoint', ['visaid' => $visa->id, 'revealed' => 1])) {
        $cm = get_coursemodule_from_instance('visa', $visa->id, $visa->course);
        if ($cm) {
            $context = context_module::instance($cm->id);
            $users = get_enrolled_users($context, 'mod/visa:request', 0, 'u.id', null, 0, 0, true);
            foreach ($users as $user) {
                if (($userid && $userid != $user->id) || isset($grades[$user->id])) {
                    continue;
                }
                $grades[$user->id] = (object)['userid' => $user->id, 'rawgrade' => 0.0];
            }
        }
    }
    return $grades;
}

/**
 * Recalcule les notes du carnet.
 *
 * @param stdClass $visa
 * @param int $userid 0 = tous
 * @param bool $nullifnone
 */
function visa_update_grades($visa, $userid = 0, $nullifnone = true) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    if (manager::max_grade($visa->id) <= 0) {
        visa_grade_item_update($visa);
        return;
    }
    $grades = visa_get_user_grades($visa, $userid);
    if ($grades) {
        visa_grade_item_update($visa, $grades);
    } else if ($userid && $nullifnone) {
        visa_grade_item_update($visa, (object)['userid' => $userid, 'rawgrade' => null]);
    } else {
        visa_grade_item_update($visa);
    }
}

/**
 * Sert les fichiers des corriges, uniquement si le corrige est ouvert pour l'utilisateur.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function visa_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB, $USER;
    if ($context->contextlevel != CONTEXT_MODULE || !in_array($filearea, ['corrige', 'corrigefiles'])) {
        return false;
    }
    require_login($course, false, $cm);
    $checkpointid = (int)array_shift($args);
    $checkpoint = $DB->get_record('visa_checkpoint', ['id' => $checkpointid, 'visaid' => $cm->instance]);
    if (!$checkpoint) {
        return false;
    }
    $isteacher = has_any_capability(['mod/visa:grant', 'mod/visa:manage'], $context);
    if (!$isteacher) {
        if (
            !has_capability('mod/visa:view', $context)
                || !manager::is_unlocked($checkpoint, manager::result($checkpoint, $USER->id))
        ) {
            return false;
        }
    }
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_visa', $filearea, $checkpointid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    if ($filearea === 'corrigefiles') {
        // Les pieces jointes du corrige sont toujours telechargees.
        $forcedownload = true;
    }
    // Pas de cache partage : l'acces depend de l'etat du visa.
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Remise a zero du cours : supprime demandes et resultats.
 *
 * @param stdClass $data
 * @return array
 */
function visa_reset_userdata($data) {
    global $DB;
    $status = [];
    if (!empty($data->reset_visa)) {
        $visas = $DB->get_records('visa', ['course' => $data->courseid]);
        foreach ($visas as $visa) {
            $DB->delete_records('visa_request', ['visaid' => $visa->id]);
            $DB->delete_records('visa_result', ['visaid' => $visa->id]);
            $DB->set_field('visa_checkpoint', 'revealed', 0, ['visaid' => $visa->id]);
            visa_grade_item_update($visa, 'reset');
        }
        $status[] = [
            'component' => get_string('modulenameplural', 'visa'),
            'item' => get_string('resetvisa', 'visa'),
            'error' => false,
        ];
    }
    return $status;
}

/**
 * Case a cocher dans le formulaire de reinitialisation du cours.
 *
 * @param MoodleQuickForm $mform
 */
function visa_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'visaheader', get_string('modulenameplural', 'visa'));
    $mform->addElement('advcheckbox', 'reset_visa', get_string('resetvisa', 'visa'));
}

/**
 * Valeurs par defaut de la reinitialisation.
 *
 * @param stdClass $course
 * @return array
 */
function visa_reset_course_form_defaults($course) {
    return ['reset_visa' => 1];
}
