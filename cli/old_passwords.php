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

/**
 * Removes passwords that are stored in an old way, of people who have not been here for a long time.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unknown] = cli_get_params(['help' => false, 'days' => 365, 'apply' => false], ['h' => 'help']);
if ($unknown) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unknown)), 2);
}
$days = (int) $options['days'];
if ($options['help'] || $days < 30) {
    cli_writeln(get_string('cli_oldpasswordshelp', 'local_activeguard'));
    exit($options['help'] ? 0 : 2);
}
$count = \local_activeguard\local\identity\old_passwords::remove($days, (bool) $options['apply']);
cli_writeln(get_string($options['apply'] ? 'cli_oldpasswordsdone' : 'cli_oldpasswordsfound', 'local_activeguard', $count));
