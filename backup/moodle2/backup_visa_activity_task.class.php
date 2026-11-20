<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Tache de sauvegarde de l'activite Visas.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/visa/backup/moodle2/backup_visa_stepslib.php');

/**
 * Tache de sauvegarde de l'activite Visas.
 */
class backup_visa_activity_task extends backup_activity_task {
    /**
     * Pas de reglage particulier.
     */
    protected function define_my_settings() {
    }

    /**
     * Etapes de la sauvegarde.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_visa_activity_structure_step('visa_structure', 'visa.xml'));
    }

    /**
     * Encode les liens vers l'activite.
     *
     * @param string $content
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace('/(' . $base . '\/mod\/visa\/index.php\?id\=)([0-9]+)/', '$@VISAINDEX*$2@$', $content);
        $content = preg_replace('/(' . $base . '\/mod\/visa\/view.php\?id\=)([0-9]+)/', '$@VISAVIEWBYID*$2@$', $content);
        return $content;
    }
}
