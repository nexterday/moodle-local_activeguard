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
 * Looks for keys and passwords in all texts of courses, and into all packages.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unknown] = cli_get_params(['help' => false, 'packages' => false], ['h' => 'help']);
if ($unknown) {
    cli_error(get_string('cliunknowoption', 'core_admin', implode("\n  ", $unknown)), 2);
}
if ($options['help']) {
    cli_writeln(get_string('cli_scanhelp', 'local_activeguard'));
    exit(0);
}
foreach (array_keys(\local_activeguard\local\content\secret_scanner::TABLES) as $table) {
    cli_writeln("$table: " . \local_activeguard\local\content\secret_scanner::scan($table, []));
}
if ($options['packages']) {
    foreach (['scorm', 'h5pactivity'] as $module) {
        $rows = $DB->get_recordset_sql(
            'SELECT c.id
               FROM {context} c
               JOIN {course_modules} cm ON cm.id = c.instanceid
               JOIN {modules} m ON m.id = cm.module
              WHERE c.contextlevel = ? AND m.name = ?',
            [CONTEXT_MODULE, $module]
        );
        $count = 0;
        foreach ($rows as $row) {
            $count += \local_activeguard\local\content\package_scanner::scan_module($module, (int) $row->id);
        }
        $rows->close();
        cli_writeln("$module: $count");
    }
}
