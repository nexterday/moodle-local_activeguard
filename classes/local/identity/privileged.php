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

use local_activeguard\local\server_config;

/**
 * People who can take over the site: administrators, those who can become one for a time, and everybody with a role that can
 * change settings or give roles.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class privileged {
    /** @var string[] Rights that make a role privileged when it is given for the whole site. */
    private const RIGHTS = ['moodle/site:config', 'moodle/role:assign'];

    /** @var string[] Sign-in methods where Moodle can check a password. With the others, only a new login is possible. */
    private const WITH_PASSWORD = ['manual', 'email', 'ldap', 'db'];

    /** @var string Page of the Moodle App that opens a session in the browser without a password. */
    private const AUTOLOGIN_PAGE = '/admin/tool/mobile/autologin.php';

    /** @var int Seconds after which a session asks again. */
    private const REMEMBER = 300;

    /**
     * Ids of all privileged people.
     *
     * @return int[]
     */
    public static function ids(): array {
        global $CFG, $DB;
        [$insql, $params] = $DB->get_in_or_equal(self::RIGHTS, SQL_PARAMS_NAMED);
        $system = \context_system::instance()->id;
        $holders = $DB->get_fieldset_sql(
            "SELECT DISTINCT ra.userid
               FROM {role_assignments} ra
               JOIN {role_capabilities} rc ON rc.roleid = ra.roleid
              WHERE ra.contextid = :place AND rc.contextid = :defined AND rc.permission = :allow AND rc.capability $insql",
            $params + ['place' => $system, 'defined' => $system, 'allow' => CAP_ALLOW]
        );
        $admins = array_merge(array_filter(explode(',', $CFG->siteadmins)), server_config::elevatable());
        return array_values(array_unique(array_map('intval', array_merge($admins, $holders))));
    }

    /**
     * Whether a person is privileged.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_one(int $userid): bool {
        return $userid > 0 && (is_siteadmin($userid) || in_array($userid, self::ids(), true));
    }

    /**
     * Whether the person of this session is privileged. For "log in as" the real person counts.
     *
     * @return bool
     */
    public static function is_present(): bool {
        global $SESSION;
        $userid = self::present_id();
        if (is_siteadmin($userid)) {
            return true;
        }
        $now = \core\di::get(\core\clock::class)->time();
        $known = $SESSION->local_activeguard_privileged ?? null;
        if (!is_array($known) || $known[0] !== $userid || $known[1] < $now) {
            $known = [$userid, $now + self::REMEMBER, self::is_one($userid)];
            $SESSION->local_activeguard_privileged = $known;
        }
        return $known[2];
    }

    /**
     * Id of the real person of this session.
     *
     * @return int 0 for nobody and guests
     */
    public static function present_id(): int {
        if (!isloggedin() || isguestuser()) {
            return 0;
        }
        return (int) \core\session\manager::get_realuser()->id;
    }

    /**
     * Whether the person of this session has entered the password a short time ago.
     *
     * @param int $seconds
     * @return bool
     */
    public static function has_just_logged_in(int $seconds): bool {
        global $SESSION, $USER;
        return !\core\session\manager::is_loggedinas() && empty($SESSION->local_activeguard_autologin)
            && ($USER->currentlogin ?? 0) >= \core\di::get(\core\clock::class)->time() - $seconds;
    }

    /**
     * Notes how this session has begun.
     */
    public static function logged_in(): void {
        global $SCRIPT, $SESSION;
        $SESSION->local_activeguard_autologin = ($SCRIPT ?? '') === self::AUTOLOGIN_PAGE;
    }

    /**
     * Whether the person of this session has a password that Moodle can check.
     *
     * @return bool
     */
    public static function has_password(): bool {
        global $USER;
        return in_array($USER->auth ?? '', self::WITH_PASSWORD, true);
    }

    /**
     * Checks the password of the person of this session. Wrong ones count like those on the login page.
     *
     * @param string $password
     * @return bool
     */
    public static function confirm_password(string $password): bool {
        global $USER;
        $user = $password === '' ? false : authenticate_user_login($USER->username, $password);
        return $user && (int) $user->id === (int) $USER->id;
    }
}
