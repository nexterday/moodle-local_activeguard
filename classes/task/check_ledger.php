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

use local_activeguard\local\ledger\last_check;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\ledger\verifier;
use local_activeguard\local\severity;

/**
 * Checks the security log every night and deletes what is older than the retention period.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_ledger extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskcheckledger', 'local_activeguard');
    }

    /**
     * Runs the task.
     */
    public function execute(): void {
        if (!ledger::seal()) {
            mtrace('Somebody else is signing. Trying again next time.');
            return;
        }
        // The end of the last correct check has to be there still, else a shortened log would look fine from now on.
        if (last_check::is_suspicious()) {
            recorder::write('check_tampered', severity::CRITICAL);
            ledger::seal();
        }
        $last = last_check::read();
        $report = (new verifier())->run($last->seq ?? 0, $last->rowhash ?? '');
        $now = \core\di::get(\core\clock::class)->time();
        last_check::store([
            'time' => $now,
            'ok' => $report->ok,
            'count' => $report->count,
            'seq' => $report->ok ? $report->seq : ($last->seq ?? 0),
            'rowhash' => $report->ok ? $report->rowhash : ($last->rowhash ?? ''),
        ]);
        mtrace("Entries: {$report->count}, problems: " . count($report->problems));
        if (!$report->ok) {
            // What was changed is evidence, so nothing is deleted until somebody has looked at it.
            mtrace('The log was changed or is incomplete. Nothing was deleted. Run cli/verify_ledger.php for the details.');
            return;
        }
        $days = (int) get_config('local_activeguard', 'retentiondays');
        if ($days > 0) {
            mtrace('Deleted: ' . ledger::prune($now - $days * DAYSECS));
        }
    }
}
