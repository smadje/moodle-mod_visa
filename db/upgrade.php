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

    if ($oldversion < 2026120207) {
        // The upgrade steps of the first beta versions have been removed.
        throw new upgrade_exception('mod_visa', $oldversion, 'Please upgrade to mod_visa 1.0-beta5 (2026120207) first.');
    }

    if ($oldversion < 2026120208) {
        // The upgrade to 2026120207 copied the answer key files to the "answerkey" and "answerkeyfiles"
        // areas and kept the files of the legacy areas. These legacy files are now deleted,
        // after making sure that each of them has its copy.
        $fs = get_file_storage();
        foreach (['corrige' => 'answerkey', 'corrigefiles' => 'answerkeyfiles'] as $oldarea => $newarea) {
            $fileids = $DB->get_fieldset_select('files', 'id', 'component = ? AND filearea = ?', ['mod_visa', $oldarea]);
            foreach ($fileids as $fileid) {
                $file = $fs->get_file_by_id($fileid);
                if (!$file) {
                    continue;
                }
                if (!$file->is_directory()) {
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
                $file->delete();
            }
        }
        upgrade_mod_savepoint(true, 2026120208, 'visa');
    }

    return true;
}
