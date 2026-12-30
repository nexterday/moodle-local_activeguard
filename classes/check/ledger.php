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

namespace local_activeguard\check;

use core\check\check;
use core\check\result;
use local_activeguard\local\ledger\last_check;
use local_activeguard\local\ledger\ledger as log;

/**
 * Is the security log on, complete and checked regularly?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ledger extends check {
    /**
     * Where to solve it.
     *
     * @return \action_link
     */
    public function get_action_link(): ?\action_link {
        $url = new \moodle_url('/admin/settings.php', ['section' => 'local_activeguard']);
        return new \action_link($url, get_string('solve', 'local_activeguard'));
    }

    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        if (!get_config('local_activeguard', 'recording')) {
            return new result(result::WARNING, get_string('ledger_off', 'local_activeguard'));
        }
        if (last_check::is_suspicious()) {
            return new result(result::CRITICAL, get_string('ledger_unsigned', 'local_activeguard'));
        }
        $last = last_check::read();
        if (!$last) {
            return new result(result::INFO, get_string('ledger_new', 'local_activeguard'));
        }
        if (!$last->ok) {
            return new result(result::CRITICAL, get_string('ledger_broken', 'local_activeguard'));
        }
        // The log only grows. An end before the one of the last check means that entries were deleted.
        if (log::head()->seq < $last->seq) {
            return new result(result::CRITICAL, get_string('ledger_shorter', 'local_activeguard'));
        }
        if ($last->time < \core\di::get(\core\clock::class)->time() - 2 * DAYSECS) {
            return new result(result::WARNING, get_string('ledger_old', 'local_activeguard', userdate($last->time)));
        }
        return new result(result::OK, get_string('ledger_ok', 'local_activeguard', $last->count));
    }
}
