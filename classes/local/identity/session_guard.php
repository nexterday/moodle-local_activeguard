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
use local_activeguard\local\edge\stop;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Watches the sessions of privileged people.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class session_guard {
    /** @var int Seconds after the login in which sensitive changes are possible. */
    public const FRESH = 300;

    /** @var string[] Pages that connect an account with a sign-in service. */
    private const SENSITIVE = ['/auth/oauth2/linkedlogins.php'];

    /**
     * Checks the session of this request.
     */
    public static function run(): void {
        if (CLI_SCRIPT || WS_SERVER || !privileged::present_id() || !privileged::is_present()) {
            return;
        }
        self::check_place();
        self::check_binding();
        self::check_sensitive();
    }

    /**
     * Privileged people work only from the networks in the settings.
     */
    public static function check_place(): void {
        $mode = policy::mode('fence');
        if ($mode === policy::OFF || self::is_inside()) {
            return;
        }
        $userid = privileged::present_id();
        recorder::write_once((string) $userid, HOURSECS, 'outside_network', severity::WARNING, ['mode' => $mode], $userid, $userid);
        if ($mode === policy::ENFORCE) {
            self::end(get_string('stop_fence', 'local_activeguard'));
        }
    }

    /**
     * Whether the address of the request is in the networks of the settings. Without any network everything is inside.
     *
     * @param string|null $ranges other networks, to try them out
     * @return bool
     */
    public static function is_inside(?string $ranges = null): bool {
        $ranges ??= (string) get_config('local_activeguard', 'fence_ranges');
        $ranges = implode(',', array_filter(array_map('trim', preg_split('/[\s,]+/', $ranges))));
        return $ranges === '' || address_in_subnet(getremoteaddr(''), $ranges);
    }

    /**
     * A session belongs to one network and one browser. A stolen cookie is used with another network and another browser.
     */
    public static function check_binding(): void {
        global $SESSION;
        $mode = policy::mode('binding');
        if ($mode === policy::OFF) {
            return;
        }
        $present = [self::network(getremoteaddr('')), sha1(\core_useragent::get_user_agent_string() ?: '')];
        $known = $SESSION->local_activeguard_binding ?? $present;
        $SESSION->local_activeguard_binding = $present;
        $changes = count(array_diff_assoc($present, $known));
        if (!$changes) {
            return;
        }
        // Phones change the network all day, and browsers update themselves. Only both together are suspicious.
        $both = $changes === 2;
        $userid = privileged::present_id();
        recorder::write_once(
            $userid . '/' . $changes,
            $both ? 1 : DAYSECS,
            $both ? 'session_moved' : 'session_changed',
            $both ? severity::CRITICAL : severity::INFO,
            ['mode' => $mode],
            $userid,
            $userid
        );
        if ($both && $mode === policy::ENFORCE) {
            self::end(get_string('stop_binding', 'local_activeguard'));
        }
    }

    /**
     * Connecting a sign-in service gives access to the account, so it needs a new login.
     */
    private static function check_sensitive(): void {
        global $SCRIPT;
        $mode = policy::mode('email');
        if ($mode === policy::OFF || !in_array($SCRIPT, self::SENSITIVE, true) || privileged::has_just_logged_in(self::FRESH)) {
            return;
        }
        $userid = privileged::present_id();
        recorder::write_once($SCRIPT . $userid, HOURSECS, 'login_too_old', severity::WARNING, ['mode' => $mode], $userid, $userid);
        if ($mode === policy::ENFORCE) {
            stop::request(get_string('stop_login', 'local_activeguard'));
        }
    }

    /**
     * After a login all other sessions of a privileged person end.
     *
     * @param int $userid
     */
    public static function logged_in(int $userid): void {
        $mode = policy::mode('sessions');
        if ($mode === policy::OFF || !privileged::is_one($userid)) {
            return;
        }
        $others = array_filter(
            \core\session\manager::get_sessions_by_userid($userid),
            static fn(\stdClass $session): bool => $session->sid !== session_id()
        );
        if (!$others) {
            return;
        }
        recorder::write('second_session', severity::INFO, ['mode' => $mode, 'count' => count($others)], $userid, $userid);
        if ($mode === policy::ENFORCE) {
            \core\session\manager::destroy_user_sessions($userid, session_id());
        }
    }

    /**
     * The network of an address: the first three numbers of IPv4, the first 48 bits of IPv6.
     *
     * @param string $address
     * @return string
     */
    public static function network(string $address): string {
        $packed = @inet_pton($address);
        return $packed === false ? '' : bin2hex(substr($packed, 0, strlen($packed) === 4 ? 3 : 6));
    }

    /**
     * Logs out and stops.
     *
     * @param string $text
     */
    private static function end(string $text): never {
        if (!PHPUNIT_TEST) {
            \core\session\manager::terminate_current();
        }
        stop::request($text);
    }
}
