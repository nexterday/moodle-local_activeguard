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

namespace local_activeguard\local\privilege;

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Finds far-reaching roles of people who have not been on the site for a long time.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dormant_roles {
    /** @var int The most roles that one run takes away. */
    private const BATCH = 500;

    /** @var int Days, if the setting has no valid value. */
    private const DAYS = 45;

    /**
     * Looks for such roles.
     *
     * Roles that another plugin has given are left out, because it would give them again.
     *
     * @param int $limit 0 for all
     * @return \stdClass[] with id, roleid, userid and contextid
     */
    public static function find(int $limit = 0): array {
        global $DB;
        $since = \core\di::get(\core\clock::class)->time() - self::days() * DAYSECS;
        return $DB->get_records_sql(
            "SELECT ra.id, ra.roleid, ra.userid, ra.contextid
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
               JOIN {context} c ON c.id = ra.contextid
               JOIN {user} u ON u.id = ra.userid
              WHERE r.archetype IN ('manager', 'coursecreator') AND c.contextlevel IN (:site, :category) AND ra.component = ''
                    AND u.lastaccess < :access AND u.timecreated < :created AND ra.timemodified < :given
                    AND NOT EXISTS (SELECT 1 FROM {external_tokens} t WHERE t.userid = u.id AND t.lastaccess >= :token)
           ORDER BY ra.id",
            [
                'site' => CONTEXT_SYSTEM, 'category' => CONTEXT_COURSECAT,
                'access' => $since, 'created' => $since, 'given' => $since,
                // A call of a web service does not count as a visit of the account.
                'token' => $since,
            ],
            0,
            $limit
        );
    }

    /**
     * Records the roles, or takes them away.
     *
     * @return int number of roles found
     */
    public static function check(): int {
        $mode = policy::mode('dormant');
        if ($mode === policy::OFF) {
            return 0;
        }
        $found = self::find(self::BATCH);
        foreach ($found as $assignment) {
            $new = recorder::write_once(
                $assignment->id . '/' . $mode,
                30 * DAYSECS,
                'dormant_role',
                severity::WARNING,
                ['mode' => $mode, 'roleid' => (int) $assignment->roleid, 'contextid' => (int) $assignment->contextid],
                0,
                (int) $assignment->userid
            );
            if ($mode === policy::ENFORCE) {
                role_unassign($assignment->roleid, $assignment->userid, $assignment->contextid);
            } else if ($new) {
                mtrace("Role $assignment->roleid of person $assignment->userid");
            }
        }
        return count($found);
    }

    /**
     * Days without a visit after which a role counts as not used.
     *
     * @return int
     */
    public static function days(): int {
        $days = (int) get_config('local_activeguard', 'dormantdays');
        return $days >= 14 ? $days : self::DAYS;
    }
}
