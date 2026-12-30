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
use local_activeguard\local\outside\alerts;
use local_activeguard\local\outside\forwarder;

/**
 * Sends new entries of the log to the place outside, and messages to the administrators.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_outside extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('tasksendoutside', 'local_activeguard');
    }

    /**
     * Runs the task. The messages go out first, because the place outside may be the thing that does not work.
     */
    public function execute(): void {
        if (policy::is_paused()) {
            return;
        }
        $people = alerts::run();
        if ($people) {
            mtrace("People told about critical entries: $people");
        }
        $count = forwarder::run();
        if ($count) {
            mtrace("Entries sent: $count");
        }
    }
}
