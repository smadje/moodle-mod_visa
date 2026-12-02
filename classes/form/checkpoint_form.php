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

namespace mod_visa\form;

use mod_visa\local\manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Formulaire d'un point de controle.
 *
 * @package    mod_visa
 * @copyright  2026 Saint Joseph La Salle Troyes
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checkpoint_form extends \moodleform {
    /**
     * Options de l'editeur du corrige.
     *
     * @param \context_module $context
     * @return array
     */
    public static function editor_options(\context_module $context): array {
        global $CFG;
        return [
            'subdirs' => 0,
            'maxbytes' => $CFG->maxbytes,
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'context' => $context,
            'noclean' => true,
            'trusttext' => false,
        ];
    }

    /**
     * Options de la zone des pieces jointes du corrige.
     *
     * @param \context_module $context
     * @return array
     */
    public static function files_options(\context_module $context): array {
        global $CFG;
        return [
            'subdirs' => 0,
            'maxbytes' => $CFG->maxbytes,
            'maxfiles' => 20,
            'accepted_types' => '*',
            'context' => $context,
        ];
    }

    /**
     * Definition des champs.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'cp');
        $mform->setType('cp', PARAM_INT);

        $mform->addElement('text', 'name', get_string('checkpointname', 'visa'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'checkpointname', 'visa');

        $mform->addElement('text', 'code', get_string('code', 'visa'), ['size' => 20]);
        $mform->setType('code', PARAM_ALPHANUMEXT);
        $mform->addRule('code', null, 'required', null, 'client');
        $mform->addRule('code', get_string('maximumchars', '', 40), 'maxlength', 40, 'client');
        $mform->addHelpButton('code', 'code', 'visa');

        $mform->addElement('text', 'scale', get_string('scale', 'visa'), ['size' => 30]);
        $mform->setType('scale', PARAM_TEXT);
        $mform->addRule('scale', null, 'required', null, 'client');
        $mform->addHelpButton('scale', 'scale', 'visa');

        $mform->addElement('textarea', 'expected', get_string('expected', 'visa'), ['rows' => 3, 'cols' => 70]);
        $mform->setType('expected', PARAM_TEXT);
        $mform->addHelpButton('expected', 'expected', 'visa');

        $mform->addElement('textarea', 'memo', get_string('memo', 'visa'), ['rows' => 4, 'cols' => 70]);
        $mform->setType('memo', PARAM_TEXT);
        $mform->addHelpButton('memo', 'memo', 'visa');

        $mform->addElement(
            'editor',
            'corrige_editor',
            get_string('corrige', 'visa'),
            null,
            $this->_customdata['editoroptions']
        );
        $mform->setType('corrige_editor', PARAM_RAW);
        $mform->addHelpButton('corrige_editor', 'corrige', 'visa');

        $mform->addElement(
            'filemanager',
            'corrigefiles_filemanager',
            get_string('corrigefiles', 'visa'),
            null,
            $this->_customdata['fileoptions']
        );
        $mform->addHelpButton('corrigefiles_filemanager', 'corrigefiles', 'visa');

        $this->add_action_buttons();
    }

    /**
     * Controle du bareme.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (manager::parse_scale((string)$data['scale']) === null) {
            $errors['scale'] = get_string('scaleinvalid', 'visa');
        }
        $code = \core_text::strtolower(trim((string)$data['code']));
        if ($code === '') {
            $errors['code'] = get_string('required');
        } else if (manager::code_taken($this->_customdata['courseid'], $code, (int)$data['cp'])) {
            $errors['code'] = get_string('codetaken', 'visa');
        }
        return $errors;
    }
}
