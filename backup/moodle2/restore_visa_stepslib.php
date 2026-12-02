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
 * Restore structure of the sign-off activity.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore structure.
 */
class restore_visa_activity_structure_step extends restore_activity_structure_step {
    /**
     * Defines the paths to process.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');
        $paths[] = new restore_path_element('visa', '/activity/visa');
        $paths[] = new restore_path_element('visa_checkpoint', '/activity/visa/checkpoints/checkpoint');
        if ($userinfo) {
            $paths[] = new restore_path_element(
                'visa_request',
                '/activity/visa/checkpoints/checkpoint/requests/request'
            );
            $paths[] = new restore_path_element(
                'visa_result',
                '/activity/visa/checkpoints/checkpoint/results/result'
            );
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the activity.
     *
     * @param array $data
     */
    protected function process_visa($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        $newid = $DB->insert_record('visa', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restores a checkpoint.
     *
     * @param array $data
     */
    protected function process_visa_checkpoint($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->visaid = $this->get_new_parentid('visa');
        if (property_exists($data, 'corrige')) {
            // Backups made before version 2026120207 use the legacy field names.
            $data->answerkey = $data->answerkey ?? $data->corrige;
            $data->answerkeyformat = $data->answerkeyformat ?? ($data->corrigeformat ?? FORMAT_HTML);
            unset($data->corrige, $data->corrigeformat);
        }
        if (!$this->get_setting_value('userinfo')) {
            // Without student data, the answer key starts locked again.
            $data->revealed = 0;
        }
        $newid = $DB->insert_record('visa_checkpoint', $data);
        $this->set_mapping('visa_checkpoint', $oldid, $newid, true);
    }

    /**
     * Restores a request.
     *
     * @param array $data
     */
    protected function process_visa_request($data) {
        global $DB;
        $data = (object)$data;
        $data->visaid = $this->get_new_parentid('visa');
        $data->checkpointid = $this->get_new_parentid('visa_checkpoint');
        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->decidedby = $data->decidedby ? (int)$this->get_mappingid('user', $data->decidedby) : 0;
        if ($data->userid) {
            $DB->insert_record('visa_request', $data);
        }
    }

    /**
     * Restores a result.
     *
     * @param array $data
     */
    protected function process_visa_result($data) {
        global $DB;
        $data = (object)$data;
        $data->visaid = $this->get_new_parentid('visa');
        $data->checkpointid = $this->get_new_parentid('visa_checkpoint');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->userid) {
            $DB->insert_record('visa_result', $data);
        }
    }

    /**
     * Restores the files.
     */
    protected function after_execute() {
        $this->add_related_files('mod_visa', 'intro', null);
        $this->add_related_files('mod_visa', 'answerkey', 'visa_checkpoint');
        $this->add_related_files('mod_visa', 'answerkeyfiles', 'visa_checkpoint');

        // Backups made before version 2026120207 use the legacy file areas: their files are moved to the new ones.
        $this->add_related_files('mod_visa', 'corrige', 'visa_checkpoint');
        $this->add_related_files('mod_visa', 'corrigefiles', 'visa_checkpoint');
        $fs = get_file_storage();
        $contextid = $this->task->get_contextid();
        foreach (['corrige' => 'answerkey', 'corrigefiles' => 'answerkeyfiles'] as $oldarea => $newarea) {
            foreach ($fs->get_area_files($contextid, 'mod_visa', $oldarea, false, 'id', false) as $file) {
                $exists = $fs->file_exists(
                    $contextid,
                    'mod_visa',
                    $newarea,
                    $file->get_itemid(),
                    $file->get_filepath(),
                    $file->get_filename()
                );
                if (!$exists) {
                    $fs->create_file_from_storedfile(['filearea' => $newarea], $file);
                }
            }
            $fs->delete_area_files($contextid, 'mod_visa', $oldarea);
        }
    }
}
