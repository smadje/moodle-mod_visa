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
 * Database upgrades.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Applies the upgrades.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_visa_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112200) {
        // Checkpoint marker, to be written in the course material: [[visa:code]].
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
        // A trial version (2026120205, never published) added settings fields to
        // the activity. They are removed where it was installed; no effect elsewhere.
        $table = new xmldb_table('visa');
        foreach (['queueorder', 'urgentmode', 'absentmode', 'sequential', 'confirmclose'] as $name) {
            $field = new xmldb_field($name);
            if ($dbman->field_exists($table, $field)) {
                $dbman->drop_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026120206, 'visa');
    }

    if ($oldversion < 2026120207) {
        // English names for the answer key: fields "corrige" and "corrigeformat" are renamed
        // and the files of the "corrige" and "corrigefiles" areas are copied to the new areas.
        $table = new xmldb_table('visa_checkpoint');
        $field = new xmldb_field('corrige', XMLDB_TYPE_TEXT, null, null, null, null, null, 'scale');
        if ($dbman->field_exists($table, $field) && !$dbman->field_exists($table, 'answerkey')) {
            $dbman->rename_field($table, $field, 'answerkey');
        }
        $field = new xmldb_field('corrigeformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1', 'answerkey');
        if ($dbman->field_exists($table, $field) && !$dbman->field_exists($table, 'answerkeyformat')) {
            $dbman->rename_field($table, $field, 'answerkeyformat');
        }

        // The old files are kept as a safety net: they are no longer used and can be removed later.
        $fs = get_file_storage();
        foreach (['corrige' => 'answerkey', 'corrigefiles' => 'answerkeyfiles'] as $oldarea => $newarea) {
            $fileids = $DB->get_fieldset_select('files', 'id', 'component = ? AND filearea = ?', ['mod_visa', $oldarea]);
            foreach ($fileids as $fileid) {
                $file = $fs->get_file_by_id($fileid);
                if (!$file || $file->is_directory()) {
                    continue;
                }
                $exists = $fs->file_exists(
                    $file->get_contextid(),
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
        }
        upgrade_mod_savepoint(true, 2026120207, 'visa');
    }

    return true;
}
