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
 * Takes a role for the whole site away again if somebody else than an administrator has given it.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class role_quarantine {
    /**
     * Runs after a role was given.
     *
     * @param \core\event\role_assigned $event
     */
    public static function check(\core\event\role_assigned $event): void {
        $mode = policy::mode('roles');
        // Roles that a sign-in service or a synchronisation gives carry the name of the plugin.
        $byplugin = !empty($event->other['component']);
        $byadmin = is_siteadmin((int) $event->userid);
        if ($mode === policy::OFF || $byplugin || $byadmin || server_config::is_command()) {
            return;
        }
        recorder::write(
            'role_unapproved',
            severity::CRITICAL,
            ['mode' => $mode, 'roleid' => (int) $event->objectid],
            (int) $event->userid,
            (int) $event->relateduserid
        );
        if ($mode === policy::ENFORCE) {
            role_unassign((int) $event->objectid, (int) $event->relateduserid, (int) $event->contextid, '', 0);
        }
    }
}
