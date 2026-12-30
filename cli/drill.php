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
 * Tries whether the plugin notices something and tells somebody, without changing the site.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unknown] = cli_get_params(['help' => false], ['h' => 'help']);
if ($unknown) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unknown)), 2);
}
if ($options['help']) {
    cli_writeln(get_string('cli_drillhelp', 'local_activeguard'));
    exit(0);
}
$results = \local_activeguard\local\outside\drill::run();
foreach ($results as $step => $isfine) {
    cli_writeln(get_string($isfine ? 'drill_fine' : 'drill_failed', 'local_activeguard') . ': '
        . get_string('drill_' . $step, 'local_activeguard'));
}
cli_writeln(get_string('drill_next', 'local_activeguard'));
exit(in_array(false, $results, true) ? 1 : 0);
