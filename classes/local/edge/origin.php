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
use local_activeguard\local\server_config;
use local_activeguard\local\severity;

/**
 * Refuses requests that went around the proxy in front of the site.
 *
 * The proxy adds a header with a secret that stands in config.php. A plugin runs after Moodle has connected to the
 * database, so this is a second line behind a rule in the web server or the firewall.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class origin {
    /** @var string Name of the header as PHP shows it. */
    private const HEADER = 'HTTP_X_ORIGIN_VERIFY';

    /**
     * Checks the request.
     */
    public static function run(): void {
        $mode = policy::mode('origin');
        if ($mode === policy::OFF || CLI_SCRIPT || self::is_allowed()) {
            return;
        }
        recorder::write_once(
            // Headers with an address are worth nothing here, because the request did not come through the proxy.
            session_guard::network($_SERVER['REMOTE_ADDR'] ?? ''),
            HOURSECS,
            'origin_bypassed',
            severity::WARNING,
            ['mode' => $mode]
        );
        if ($mode === policy::ENFORCE) {
            stop::request(get_string('stop_origin', 'local_activeguard'));
        }
    }

    /**
     * Whether the request came through the proxy, or from an address that needs none.
     *
     * @return bool
     */
    public static function is_allowed(): bool {
        $secrets = server_config::origin_secrets();
        if (!$secrets) {
            return true;
        }
        $given = $_SERVER[self::HEADER] ?? '';
        foreach ($secrets as $secret) {
            if (is_string($given) && hash_equals($secret, $given)) {
                return true;
            }
        }
        // Checks of a load balancer reach the server directly. Only the address of the connection counts, no header.
        $exempt = server_config::origin_exempt();
        return $exempt !== '' && address_in_subnet($_SERVER['REMOTE_ADDR'] ?? '', $exempt);
    }

    /**
     * Why it cannot be enforced now.
     *
     * @return string|null
     */
    public static function obstacle(): ?string {
        if (!server_config::origin_secrets()) {
            return get_string('obstacle_origin', 'local_activeguard');
        }
        // Whoever switches it on would be locked out at once.
        return server_config::is_command() || self::is_allowed() ? null : get_string('obstacle_originheader', 'local_activeguard');
    }
}
