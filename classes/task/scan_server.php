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

namespace local_activeguard\task;

use local_activeguard\local\control\policy;
use local_activeguard\local\server\data_scanner;
use local_activeguard\local\server\database_scanner;
use local_activeguard\local\server\plugin_scanner;
use local_activeguard\local\server\web_scanner;

/**
 * Looks once a day at the server: data folder, database, code of plugins and web server.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scan_server extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskscanserver', 'local_activeguard');
    }

    /**
     * Runs the task. A fault in one part must not stop the others.
     */
    public function execute(): void {
        if (policy::mode('server') === policy::OFF) {
            return;
        }
        $parts = [
            'data folder' => [data_scanner::class, 'scan'],
            'database' => [database_scanner::class, 'scan'],
            'plugins' => [plugin_scanner::class, 'scan_installed'],
            'web server' => [web_scanner::class, 'scan'],
        ];
        foreach ($parts as $name => $scan) {
            try {
                mtrace("$name: " . (int) $scan());
            } catch (\Throwable $e) {
                mtrace("$name: " . $e->getMessage());
            }
        }
    }
}
