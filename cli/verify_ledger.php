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
 * Checks the signatures of the security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unknown] = cli_get_params(['help' => false, 'expect' => ''], ['h' => 'help']);
if ($unknown) {
    cli_error(get_string('cliunknowoption', 'admin', implode(PHP_EOL, $unknown)), 2);
}
if ($options['help']) {
    cli_writeln(get_string('cli_help', 'local_activeguard'));
    exit(0);
}
$seq = 0;
$hash = '';
if ($options['expect'] !== '') {
    if (!preg_match('/^([1-9][0-9]{0,9}):([0-9a-f]{64})$/D', (string) $options['expect'], $match)) {
        cli_error(get_string('cli_badexpect', 'local_activeguard'), 2);
    }
    [, $seq, $hash] = $match;
}

if (!\local_activeguard\local\ledger\ledger::seal()) {
    cli_error(get_string('cli_busy', 'local_activeguard'), 2);
}
$report = (new \local_activeguard\local\ledger\verifier())->run((int) $seq, $hash);
cli_writeln(get_string('cli_count', 'local_activeguard', $report));
foreach ($report->problems as [$code, $place]) {
    cli_writeln(get_string('cli_problem', 'local_activeguard', [
        'seq' => $place,
        'text' => get_string('problem_' . $code, 'local_activeguard'),
    ]));
}
if ($report->ok) {
    cli_writeln(get_string('cli_ok', 'local_activeguard'));
    cli_writeln(get_string('cli_end', 'local_activeguard', $report->seq . ':' . $report->rowhash));
}
exit($report->ok ? 0 : 1);
