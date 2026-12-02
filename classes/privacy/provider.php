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

namespace mod_visa\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Confidentialite : export et suppression des donnees personnelles.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Donnees enregistrees.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('visa_request', [
            'userid' => 'privacy:metadata:visa_request:userid',
            'attempt' => 'privacy:metadata:visa_request:attempt',
            'status' => 'privacy:metadata:visa_request:status',
            'comment' => 'privacy:metadata:visa_request:comment',
            'timecreated' => 'privacy:metadata:visa_request:timecreated',
            'timedecided' => 'privacy:metadata:visa_request:timedecided',
            'decidedby' => 'privacy:metadata:visa_request:decidedby',
        ], 'privacy:metadata:visa_request');
        $collection->add_database_table('visa_result', [
            'userid' => 'privacy:metadata:visa_result:userid',
            'status' => 'privacy:metadata:visa_result:status',
            'attemptsused' => 'privacy:metadata:visa_result:attemptsused',
            'points' => 'privacy:metadata:visa_result:points',
        ], 'privacy:metadata:visa_result');
        return $collection;
    }

    /**
     * Contextes contenant des donnees de l'utilisateur.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sources = [['visa_request', 'userid'], ['visa_result', 'userid'], ['visa_request', 'decidedby']];
        foreach ($sources as [$table, $field]) {
            $sql = "SELECT ctx.id
                      FROM {context} ctx
                      JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                      JOIN {modules} m ON m.id = cm.module AND m.name = 'visa'
                      JOIN {{$table}} t ON t.visaid = cm.instance
                     WHERE t.$field = :userid";
            $contextlist->add_from_sql($sql, ['level' => CONTEXT_MODULE, 'userid' => $userid]);
        }
        return $contextlist;
    }

    /**
     * Utilisateurs ayant des donnees dans un contexte.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        foreach (['visa_request' => 'userid', 'visa_result' => 'userid'] as $table => $field) {
            $sql = "SELECT t.$field
                      FROM {course_modules} cm
                      JOIN {modules} m ON m.id = cm.module AND m.name = 'visa'
                      JOIN {{$table}} t ON t.visaid = cm.instance
                     WHERE cm.id = :cmid";
            $userlist->add_from_sql($field, $sql, ['cmid' => $context->instanceid]);
        }
    }

    /**
     * Exporte les donnees d'un utilisateur.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('visa', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $names = $DB->get_records_menu('visa_checkpoint', ['visaid' => $cm->instance], '', 'id, name');
            $data = helper::get_context_data($context, $user);
            $data->results = [];
            foreach ($DB->get_records('visa_result', ['visaid' => $cm->instance, 'userid' => $user->id]) as $result) {
                $data->results[] = [
                    'checkpoint' => $names[$result->checkpointid] ?? '',
                    'status' => $result->status,
                    'attemptsused' => $result->attemptsused,
                    'points' => $result->points,
                ];
            }
            $data->requests = [];
            foreach ($DB->get_records('visa_request', ['visaid' => $cm->instance, 'userid' => $user->id]) as $request) {
                $data->requests[] = [
                    'checkpoint' => $names[$request->checkpointid] ?? '',
                    'attempt' => $request->attempt,
                    'status' => $request->status,
                    'comment' => $request->comment,
                    'timecreated' => \core_privacy\local\request\transform::datetime($request->timecreated),
                    'timedecided' => $request->timedecided
                        ? \core_privacy\local\request\transform::datetime($request->timedecided) : null,
                ];
            }
            writer::with_context($context)->export_data([], $data);
            helper::export_context_files($context, $user);
        }
    }

    /**
     * Supprime toutes les donnees d'un contexte.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('visa', $context->instanceid);
        if ($cm) {
            $DB->delete_records('visa_request', ['visaid' => $cm->instance]);
            $DB->delete_records('visa_result', ['visaid' => $cm->instance]);
        }
    }

    /**
     * Supprime les donnees d'un utilisateur.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('visa', $context->instanceid);
            if ($cm) {
                $DB->delete_records('visa_request', ['visaid' => $cm->instance, 'userid' => $userid]);
                $DB->delete_records('visa_result', ['visaid' => $cm->instance, 'userid' => $userid]);
                $DB->set_field('visa_request', 'decidedby', 0, ['visaid' => $cm->instance, 'decidedby' => $userid]);
            }
        }
    }

    /**
     * Supprime les donnees de plusieurs utilisateurs.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('visa', $context->instanceid);
        $userids = $userlist->get_userids();
        if (!$cm || !$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['visaid'] = $cm->instance;
        $DB->delete_records_select('visa_request', "visaid = :visaid AND userid $insql", $params);
        $DB->delete_records_select('visa_result', "visaid = :visaid AND userid $insql", $params);
    }
}
