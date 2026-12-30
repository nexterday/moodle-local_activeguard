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
 * Writes a part of the log into a signed file, or checks such a file.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_activeguard\local\outside\signed_file;

[$options, $unknown] = cli_get_params([
    'help' => false, 'file' => '', 'from' => '', 'to' => '', 'check' => '',
], ['h' => 'help']);
if ($unknown) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unknown)), 2);
}
if ($options['help'] || ($options['file'] === '') === ($options['check'] === '')) {
    cli_writeln(get_string('cli_exporthelp', 'local_activeguard'));
    exit($options['help'] ? 0 : 2);
}
if ($options['check'] !== '') {
    $isgenuine = signed_file::is_genuine((string) $options['check']);
    cli_writeln(get_string($isgenuine ? 'cli_exportgenuine' : 'cli_exportchanged', 'local_activeguard'));
    exit($isgenuine ? 0 : 1);
}
$from = $options['from'] === '' ? 0 : strtotime($options['from']);
$to = $options['to'] === '' ? time() + 1 : strtotime($options['to']);
if ($from === false || $to === false || $from >= $to) {
    cli_error(get_string('cli_exporthelp', 'local_activeguard'), 2);
}
try {
    $count = signed_file::write((string) $options['file'], $from, $to);
} catch (\moodle_exception $e) {
    cli_error($e->getMessage(), 2);
}
cli_writeln(get_string('cli_exported', 'local_activeguard', $count));
