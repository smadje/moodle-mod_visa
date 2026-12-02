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
    if ($oldversion < 2026120207) {
        // The upgrade steps of the first beta versions have been removed.
        throw new upgrade_exception('mod_visa', $oldversion, 'Please upgrade to mod_visa build 2026120207 first.');
    }

    return true;
}
