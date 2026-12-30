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
use local_activeguard\local\dataloss\decoys;

/**
 * Has somebody touched a decoy?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class decoycheck extends check {
    /**
     * Where to solve it.
     *
     * @return \action_link
     */
    public function get_action_link(): ?\action_link {
        $url = new \moodle_url('/local/activeguard/decoys.php');
        return new \action_link($url, get_string('decoyspage', 'local_activeguard'));
    }

    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        global $DB;
        if (!decoys::ids()) {
            return new result(result::INFO, get_string('decoys_none', 'local_activeguard'));
        }
        $since = \core\di::get(\core\clock::class)->time() - 7 * DAYSECS;
        $touched = $DB->count_records_select(decoys::TABLE, 'timetriggered > ?', [$since]);
        if ($touched) {
            return new result(result::WARNING, get_string('decoys_touched', 'local_activeguard', $touched));
        }
        return new result(result::OK, get_string('decoys_quiet', 'local_activeguard'));
    }
}
