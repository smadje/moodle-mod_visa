<?php
// This file is part of Moodle - http://moodle.org/

namespace mod_visa\event;

/**
 * Consultation de l'activite.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_module_viewed extends \core\event\course_module_viewed {
    /**
     * Initialise l'evenement.
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'visa';
    }

    /**
     * Correspondance pour la restauration.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'visa', 'restore' => 'visa'];
    }
}
