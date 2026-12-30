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
use local_activeguard\local\severity;

/**
 * Watches calls of web services. A token needs no second factor, so it should not open the account of an administrator.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class service_guard {
    /**
     * Checks a call, after Moodle has found out whose token it is.
     */
    public static function check(): void {
        global $USER;
        $userid = (int) $USER->id;
        $mode = policy::mode('services');
        if ($mode !== policy::OFF && is_siteadmin($userid)) {
            self::record('admin_service', $mode, $userid);
            if ($mode === policy::ENFORCE) {
                throw new \moodle_exception('stop_service', 'local_activeguard');
            }
        }
        $mode = policy::mode('fence');
        if ($mode !== policy::OFF && !session_guard::is_inside() && privileged::is_one($userid)) {
            self::record('outside_network', $mode, $userid);
            if ($mode === policy::ENFORCE) {
                throw new \moodle_exception('stop_fence', 'local_activeguard');
            }
        }
    }

    /**
     * Records a call, once an hour.
     *
     * @param string $type
     * @param int $mode
     * @param int $userid
     */
    private static function record(string $type, int $mode, int $userid): void {
        recorder::write_once($userid . '/ws', HOURSECS, $type, severity::WARNING, ['mode' => $mode], $userid, $userid);
    }
}
