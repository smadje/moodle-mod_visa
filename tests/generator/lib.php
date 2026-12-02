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
 * Data generator for the mod_visa module.
 *
 * @package    mod_visa
 * @category   test
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_visa_generator extends testing_module_generator {
    /** @var int Number of checkpoints created, used to build unique names and markers. */
    protected int $checkpointcount = 0;

    /**
     * Resets the generator between tests.
     */
    public function reset() {
        $this->checkpointcount = 0;
        parent::reset();
    }

    /**
     * Creates an activity.
     *
     * @param array|stdClass|null $record
     * @param array|null $options
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (array)$record + ['requestsopen' => 1];
        return parent::create_instance($record, $options);
    }

    /**
     * Creates a checkpoint in an activity.
     *
     * @param stdClass $visa activity record, or any object with its id in "id"
     * @param array $record fields to override
     * @return stdClass the checkpoint record
     */
    public function create_checkpoint(stdClass $visa, array $record = []): stdClass {
        global $DB;
        $this->checkpointcount++;
        $record += [
            'visaid' => $visa->id,
            'name' => 'Checkpoint ' . $this->checkpointcount,
            'code' => 'cp' . $this->checkpointcount,
            'expected' => '',
            'memo' => '',
            'scale' => '2.5;1',
            'answerkey' => '<p>Answer key ' . $this->checkpointcount . '</p>',
            'answerkeyformat' => FORMAT_HTML,
            'sortorder' => 1 + (int)$DB->get_field('visa_checkpoint', 'MAX(sortorder)', ['visaid' => $visa->id]),
            'revealed' => 0,
            'timemodified' => time(),
        ];
        $id = $DB->insert_record('visa_checkpoint', (object)$record);
        return $DB->get_record('visa_checkpoint', ['id' => $id], '*', MUST_EXIST);
    }
}
