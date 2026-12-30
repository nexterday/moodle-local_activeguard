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
 * Watches calls of web services. A token needs no second factor, so it should not open the account of an administrator.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class service_guard {
    /** @var string[] Pages that take files for the token of a web service, without calling one. */
    private const FILE_PAGES = ['/webservice/pluginfile.php', '/webservice/upload.php'];

    /**
     * Checks requests for files. It stops the request itself, because no web service answers here.
     */
    public static function run(): void {
        global $DB, $SCRIPT;
        if (!in_array($SCRIPT ?? '', self::FILE_PAGES, true)) {
            return;
        }
        $token = optional_param('token', '', PARAM_ALPHANUM);
        $userid = $token === '' ? 0 : (int) $DB->get_field('external_tokens', 'userid', ['token' => $token], IGNORE_MULTIPLE);
        if (!$userid) {
            return;
        }
        try {
            self::check($userid);
        } catch (\moodle_exception $e) {
            stop::request($e->getMessage());
        }
    }

    /**
     * Checks a call, after Moodle has found out whose token it is.
     *
     * @param int $userid
     */
    public static function check(int $userid): void {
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
