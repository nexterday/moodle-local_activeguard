<?php
// This file is part of Moodle - https://moodle.org/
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

namespace local_activeguard\form;

use local_activeguard\local\identity\privileged;
use local_activeguard\local\privilege\elevation;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Asks why somebody has to be an administrator, and for how long.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class elevate_form extends \moodleform {
    /**
     * Fields of the form.
     */
    protected function definition(): void {
        $form = $this->_form;
        $form->addElement('text', 'reason', get_string('elevate_reason', 'local_activeguard'), ['maxlength' => 255, 'size' => 60]);
        $form->setType('reason', PARAM_TEXT);
        $form->addRule('reason', null, 'required', null, 'client');
        $form->addRule('reason', get_string('maximumchars', '', 255), 'maxlength', 255, 'server');
        $form->addElement('text', 'ticket', get_string('elevate_ticket', 'local_activeguard'), ['maxlength' => 100, 'size' => 20]);
        $form->setType('ticket', PARAM_TEXT);
        $form->addRule('ticket', get_string('maximumchars', '', 100), 'maxlength', 100, 'server');
        $options = [];
        foreach (elevation::MINUTES as $minutes) {
            $options[$minutes] = get_string('numminutes', '', $minutes);
        }
        $form->addElement('select', 'minutes', get_string('elevate_time', 'local_activeguard'), $options);
        $form->setDefault('minutes', 30);
        if (privileged::has_password()) {
            $form->addElement('password', 'password', get_string('elevate_password', 'local_activeguard'), [
                'autocomplete' => 'current-password', 'size' => 20,
            ]);
            $form->setType('password', PARAM_RAW);
            $form->addRule('password', null, 'required', null, 'client');
        }
        $this->add_action_buttons(false, get_string('elevate_start', 'local_activeguard'));
    }

    /**
     * Checks the values.
     *
     * @param array $data
     * @param array $files
     * @return string[]
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim($data['reason']) === '') {
            $errors['reason'] = get_string('required');
        }
        if (!$errors && privileged::has_password() && !privileged::confirm_password((string) ($data['password'] ?? ''))) {
            $errors['password'] = get_string('elevate_wrongpassword', 'local_activeguard');
        }
        return $errors;
    }
}
