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
 * Mises a jour de la base de donnees.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Applique les mises a jour.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_visa_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112200) {
        // Repere du point de controle, a ecrire dans le support : [[visa:code]].
        $table = new xmldb_table('visa_checkpoint');
        $field = new xmldb_field('code', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, '', 'name');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $rs = $DB->get_recordset_select('visa_checkpoint', "code = ''", null, 'id ASC', 'id');
        foreach ($rs as $record) {
            $DB->set_field('visa_checkpoint', 'code', 'v' . $record->id, ['id' => $record->id]);
        }
        $rs->close();
        upgrade_mod_savepoint(true, 2026112200, 'visa');
    }

    if ($oldversion < 2026120206) {
        // Une version d'essai (2026120205, non publiee) ajoutait des champs de reglage a
        // l'activite. Ils sont retires la ou elle a ete installee ; sans effet ailleurs.
        $table = new xmldb_table('visa');
        foreach (['queueorder', 'urgentmode', 'absentmode', 'sequential', 'confirmclose'] as $name) {
            $field = new xmldb_field($name);
            if ($dbman->field_exists($table, $field)) {
                $dbman->drop_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026120206, 'visa');
    }

    return true;
}
