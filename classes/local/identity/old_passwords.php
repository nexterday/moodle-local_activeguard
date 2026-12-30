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

namespace local_activeguard\local\identity;

use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Finds accounts whose password is stored in an old way.
 *
 * Moodle stores a password in the present way at the next login. Whoever never comes back keeps the old one, and that is
 * easier to guess if somebody gets a copy of the database.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class old_passwords {
    /**
     * Number of accounts with an old password.
     *
     * @return int
     */
    public static function count(): int {
        global $DB;
        [$where, $params] = self::condition();
        return $DB->count_records_select('user', $where, $params);
    }

    /**
     * Removes the old passwords of people who have not been here for a long time. They choose a new one with the link for
     * forgotten passwords. People with many rights are left alone.
     *
     * @param int $days
     * @param bool $apply false only counts
     * @return int number of accounts
     */
    public static function remove(int $days, bool $apply): int {
        global $DB;
        [$where, $params] = self::condition();
        $params['since'] = \core\di::get(\core\clock::class)->time() - $days * DAYSECS;
        $where .= ' AND lastaccess < :since AND timecreated < :since2';
        $params['since2'] = $params['since'];
        $ids = array_diff($DB->get_fieldset_select('user', 'id', $where, $params), privileged::ids());
        if ($apply && $ids) {
            foreach (array_chunk($ids, 1000) as $chunk) {
                [$insql, $inparams] = $DB->get_in_or_equal($chunk);
                $DB->set_field_select('user', 'password', AUTH_PASSWORD_NOT_CACHED, "id $insql", $inparams);
            }
            recorder::write('old_passwords_removed', severity::WARNING, ['count' => count($ids), 'days' => $days]);
        }
        return count($ids);
    }

    /**
     * What an old password looks like: bcrypt, or the 32 characters of MD5.
     *
     * @return array SQL and parameters
     */
    private static function condition(): array {
        global $DB;
        $like = $DB->sql_like('password', ':bcrypt');
        return ["deleted = 0 AND ($like OR " . $DB->sql_length('password') . ' = 32)', ['bcrypt' => '$2%']];
    }
}
