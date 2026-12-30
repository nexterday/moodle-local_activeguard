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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Asks for the names of new decoys.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class decoys_form extends \moodleform {
    /** @var int The most decoys at once. */
    private const MOST = 10;

    /**
     * Fields of the form.
     */
    protected function definition(): void {
        $form = $this->_form;
        $form->addElement('textarea', 'names', get_string('decoys_names', 'local_activeguard'), ['rows' => 4, 'cols' => 40]);
        $form->setType('names', PARAM_TEXT);
        $form->addHelpButton('names', 'decoys_names', 'local_activeguard');
        $form->addRule('names', null, 'required', null, 'client');
        $this->add_action_buttons(false, get_string('decoys_create', 'local_activeguard'));
    }

    /**
     * Splits the text into names.
     *
     * @param string $text
     * @return string[][] each with first name and last name
     */
    public static function split(string $text): array {
        $names = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $parts = preg_split('/\s+/', trim($line), 2);
            if (count($parts) === 2) {
                $names[] = $parts;
            }
        }
        return $names;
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
        $names = self::split($data['names']);
        $lines = count(array_filter(preg_split('/\R/', $data['names']), static fn(string $line): bool => trim($line) !== ''));
        if (!$names || count($names) !== $lines || $lines > self::MOST) {
            $errors['names'] = get_string('decoys_namesbad', 'local_activeguard', self::MOST);
        }
        return $errors;
    }
}
