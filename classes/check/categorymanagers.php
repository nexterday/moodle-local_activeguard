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

/**
 * Can people who manage only a category reach everybody on the site?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class categorymanagers extends check {
    /**
     * Where to solve it.
     *
     * @return \action_link
     */
    public function get_action_link(): ?\action_link {
        $url = new \moodle_url('/admin/search.php', ['query' => 'messagingallusers']);
        return new \action_link($url, get_string('solve', 'local_activeguard'));
    }

    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        global $CFG, $DB;
        $count = $DB->count_records_sql(
            'SELECT COUNT(DISTINCT ra.userid)
               FROM {role_assignments} ra
               JOIN {context} c ON c.id = ra.contextid
              WHERE c.contextlevel = ?',
            [CONTEXT_COURSECAT]
        );
        if (!$count) {
            return new result(result::NA, get_string('categorymanagers_none', 'local_activeguard'));
        }
        if (!empty($CFG->messaging) && !empty($CFG->messagingallusers)) {
            return new result(result::WARNING, get_string('categorymanagers_all', 'local_activeguard', $count));
        }
        return new result(result::INFO, get_string('categorymanagers_some', 'local_activeguard', $count));
    }
}
