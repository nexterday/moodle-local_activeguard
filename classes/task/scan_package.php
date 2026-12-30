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

use local_activeguard\local\content\package_scanner;

/**
 * Looks into the package of an activity after it was saved.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class scan_package extends \core\task\adhoc_task {
    /**
     * Runs the task.
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        if (\context::instance_by_id($data->contextid, IGNORE_MISSING)) {
            package_scanner::scan_module($data->module, $data->contextid);
        }
    }
}
