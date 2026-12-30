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

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\server_config;
use local_activeguard\local\severity;

/**
 * Compares the administrators in the database with those that config.php names.
 *
 * Whoever can write to the database can make anybody an administrator, but cannot change config.php.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pinned_admins {
    /** @var int[] Whose rights were taken away in this request. */
    private static array $strangers = [];

    /**
     * Whose rights were taken away in this request.
     *
     * @return int[]
     */
    public static function strangers(): array {
        return self::$strangers;
    }

    /**
     * Whether at least one approved administrator can log in.
     *
     * @return bool
     */
    public static function has_usable(): bool {
        global $DB;
        $approved = self::approved();
        if (!$approved) {
            return false;
        }
        [$insql, $params] = $DB->get_in_or_equal($approved);
        return $DB->record_exists_select('user', "id $insql AND deleted = 0 AND suspended = 0", $params);
    }

    /**
     * Takes away the rights of administrators that nobody has approved, for this request.
     *
     * Nobody is suspended and the database stays as it is, because the person may have been added in the normal way.
     */
    public static function run(): void {
        global $CFG;
        $mode = policy::mode('admins');
        $approved = self::approved();
        self::$strangers = [];
        if ($mode === policy::OFF || !$approved) {
            return;
        }
        $present = array_map('intval', array_filter(explode(',', (string) $CFG->siteadmins)));
        $strangers = array_diff($present, $approved);
        if (!$strangers) {
            return;
        }
        if ($mode === policy::ENFORCE && self::has_usable()) {
            // Never without any administrator.
            $CFG->siteadmins = implode(',', array_intersect($present, $approved) ?: $approved);
            self::$strangers = array_values($strangers);
        }
        foreach ($strangers as $userid) {
            recorder::write_once((string) $userid, DAYSECS, 'admin_unapproved', severity::CRITICAL, ['mode' => $mode], 0, $userid);
        }
    }

    /**
     * Ids of the approved administrators.
     *
     * @return int[] empty if config.php names nobody
     */
    public static function approved(): array {
        return server_config::pinned_admins();
    }

    /**
     * Why it cannot be enforced now.
     *
     * @return string|null
     */
    public static function obstacle(): ?string {
        $approved = self::approved();
        if (!$approved) {
            return get_string('obstacle_admins', 'local_activeguard');
        }
        if (!self::has_usable()) {
            return get_string('pinned_unusable', 'local_activeguard');
        }
        return server_config::is_command() || in_array(privileged::present_id(), $approved, true)
            ? null : get_string('obstacle_adminsself', 'local_activeguard');
    }
}
