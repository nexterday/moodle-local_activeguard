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
 * Whoever changes the email address of an administrator can ask for a new password and take over the account.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class email_lock {
    /** @var string Page behind the link for confirming a new address. */
    private const LINK_PAGE = '/user/emailupdate.php';

    /**
     * Runs before an account is changed.
     *
     * @param \stdClass $new changed fields with the id
     * @param \stdClass $old
     */
    public static function check(\stdClass $new, \stdClass $old): void {
        $mode = policy::mode('email');
        if ($mode === policy::OFF || !isset($new->email) || $new->email === $old->email || !privileged::is_one((int) $old->id)) {
            return;
        }
        $actor = privileged::present_id();
        $allowed = self::is_allowed($actor);
        recorder::write(
            $allowed ? 'email_changed' : 'login_too_old',
            severity::WARNING,
            ['mode' => $mode],
            $actor,
            (int) $old->id
        );
        if ($mode !== policy::ENFORCE) {
            return;
        }
        if (!$allowed) {
            throw new \moodle_exception('stop_login', 'local_activeguard');
        }
        if (validate_email($old->email)) {
            $task = new \local_activeguard\task\tell_old_address();
            $task->set_custom_data(['userid' => (int) $old->id, 'email' => $old->email]);
            \core\task\manager::queue_adhoc_task($task);
        }
    }

    /**
     * Whether an address may be changed now.
     *
     * @param int $actor
     * @return bool
     */
    private static function is_allowed(int $actor): bool {
        global $SCRIPT;
        if (server_config::is_command()) {
            return true;
        }
        if ($actor) {
            return privileged::has_just_logged_in(session_guard::FRESH);
        }
        // Without a person it is a synchronisation. The link in the message for confirming a new address needs no login
        // either, but whoever has a stolen session has ordered that message.
        return $SCRIPT !== self::LINK_PAGE;
    }
}
