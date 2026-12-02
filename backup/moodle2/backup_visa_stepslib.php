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
 * Structure de la sauvegarde de l'activite Visas.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure de la sauvegarde.
 */
class backup_visa_activity_structure_step extends backup_activity_structure_step {
    /**
     * Definit la structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $visa = new backup_nested_element(
            'visa',
            ['id'],
            ['name', 'intro', 'introformat', 'requestsopen', 'timecreated', 'timemodified']
        );
        $checkpoints = new backup_nested_element('checkpoints');
        $checkpoint = new backup_nested_element(
            'checkpoint',
            ['id'],
            ['name', 'code', 'expected', 'memo', 'scale', 'corrige', 'corrigeformat', 'sortorder', 'revealed', 'timemodified']
        );
        $requests = new backup_nested_element('requests');
        $request = new backup_nested_element(
            'request',
            ['id'],
            ['userid', 'attempt', 'status', 'urgent', 'comment', 'timecreated', 'timedecided', 'decidedby']
        );
        $results = new backup_nested_element('results');
        $result = new backup_nested_element(
            'result',
            ['id'],
            ['userid', 'status', 'attemptsused', 'points', 'timemodified']
        );

        $visa->add_child($checkpoints);
        $checkpoints->add_child($checkpoint);
        $checkpoint->add_child($requests);
        $requests->add_child($request);
        $checkpoint->add_child($results);
        $results->add_child($result);

        $visa->set_source_table('visa', ['id' => backup::VAR_ACTIVITYID]);
        $checkpoint->set_source_table('visa_checkpoint', ['visaid' => backup::VAR_PARENTID], 'sortorder ASC, id ASC');
        if ($userinfo) {
            $request->set_source_table('visa_request', ['checkpointid' => backup::VAR_PARENTID], 'id ASC');
            $result->set_source_table('visa_result', ['checkpointid' => backup::VAR_PARENTID], 'id ASC');
        }

        $request->annotate_ids('user', 'userid');
        $request->annotate_ids('user', 'decidedby');
        $result->annotate_ids('user', 'userid');

        $visa->annotate_files('mod_visa', 'intro', null);
        $checkpoint->annotate_files('mod_visa', 'corrige', 'id');
        $checkpoint->annotate_files('mod_visa', 'corrigefiles', 'id');

        return $this->prepare_activity_structure($visa);
    }
}
