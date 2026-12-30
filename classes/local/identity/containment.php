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

use local_activeguard\local\accounts;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Stops an account that was probably taken over.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class containment {
    /**
     * Suspends an account, ends its sessions and deletes its tokens. An administrator can open it again in the list of users.
     *
     * Administrators are never locked, because then nobody could undo it.
     *
     * @param int $userid
     * @return bool whether it was locked
     */
    public static function lock(int $userid): bool {
        global $DB;
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, suspended');
        if (!$user || is_siteadmin($userid) || isguestuser($userid)) {
            return false;
        }
        if (!$user->suspended) {
            accounts::update((object) ['id' => $userid, 'suspended' => 1]);
            recorder::write('account_locked', severity::CRITICAL, [], 0, $userid);
        }
        $DB->delete_records('external_tokens', ['userid' => $userid]);
        \core\session\manager::destroy_user_sessions($userid);
        return true;
    }
}
