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

namespace local_activeguard\local\edge;

use local_activeguard\local\control\policy;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Limits how often pages can be called that are expensive or send messages.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rate_limits {
    /** @var array[] By page: what is counted (address or token), whether only forms count, how often, in how many seconds. */
    private const RULES = [
        '/login/forgot_password.php' => ['address', true, 60, 600],
        '/login/signup.php' => ['address', true, 120, 600],
        '/login/token.php' => ['address', false, 600, 600],
        '/calendar/export_execute.php' => ['authtoken', false, 60, 600],
        '/webservice/rest/server.php' => ['wstoken', false, 1200, 60],
        '/webservice/soap/server.php' => ['wstoken', false, 1200, 60],
    ];

    /** @var int How many times more a whole network may ask than one address. A campus can have many people in one. */
    private const NETWORK = 10;

    /**
     * One address. For IPv6 the first 64 bits, because one device has all the others.
     *
     * @param string $address
     * @return string
     */
    private static function address(string $address): string {
        $packed = @inet_pton($address);
        return $packed === false ? '' : bin2hex(substr($packed, 0, 8));
    }

    /**
     * Counts the request.
     */
    public static function run(): void {
        global $SCRIPT;
        $mode = policy::mode('limits');
        $rule = self::RULES[$SCRIPT ?? ''] ?? null;
        if ($mode === policy::OFF || !$rule || CLI_SCRIPT && !PHPUNIT_TEST) {
            return;
        }
        [$what, $onlyforms, $limit, $seconds] = $rule;
        if ($onlyforms && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }
        $limit *= max(1, (int) get_config('local_activeguard', 'limitfactor'));
        $network = session_guard::network(getremoteaddr(''));
        [$count, $wait] = counter::add("$SCRIPT/$network", $seconds);
        if ($count <= self::NETWORK * $limit) {
            // Without a token the address counts. Whoever changes the token each time meets the limit of the network.
            $token = $what === 'address' ? '' : optional_param($what, '', PARAM_ALPHANUM);
            $source = $token !== '' ? $token : self::address(getremoteaddr(''));
            [$count, $wait] = counter::add("$SCRIPT/one/$source", $seconds);
            if ($count <= $limit) {
                return;
            }
        }
        recorder::write_once("$SCRIPT/$network", HOURSECS, 'too_many_requests', severity::WARNING, [
            'mode' => $mode, 'page' => $SCRIPT, 'limit' => $limit,
        ]);
        if ($mode === policy::ENFORCE) {
            stop::request(get_string('stop_limits', 'local_activeguard'), 429, $wait);
        }
    }
}
