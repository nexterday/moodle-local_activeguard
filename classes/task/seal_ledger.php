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

use local_activeguard\local\identity\token_watch;
use local_activeguard\local\ledger\ledger;

/**
 * Signs entries that were written inside of a transaction.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class seal_ledger extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('tasksealledger', 'local_activeguard');
    }

    /**
     * Runs the task.
     */
    public function execute(): void {
        global $DB;
        token_watch::run();
        if ($DB->record_exists_select(ledger::TABLE, 'seq IS NULL') && !ledger::seal()) {
            mtrace('Somebody else is signing. Trying again next time.');
        }
    }
}
