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
 * Tache de restauration de l'activite Visas.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/visa/backup/moodle2/restore_visa_stepslib.php');

/**
 * Tache de restauration de l'activite Visas.
 */
class restore_visa_activity_task extends restore_activity_task {
    /**
     * Pas de reglage particulier.
     */
    protected function define_my_settings() {
    }

    /**
     * Etapes de la restauration.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_visa_activity_structure_step('visa_structure', 'visa.xml'));
    }

    /**
     * Contenus a decoder.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content('visa', ['intro'], 'visa'),
            new restore_decode_content('visa_checkpoint', ['corrige'], 'visa_checkpoint'),
        ];
    }

    /**
     * Regles de decodage des liens.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('VISAVIEWBYID', '/mod/visa/view.php?id=$1', 'course_module'),
            new restore_decode_rule('VISAINDEX', '/mod/visa/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Regles de restauration des journaux.
     *
     * @return array
     */
    public static function define_restore_log_rules() {
        return [];
    }
}
