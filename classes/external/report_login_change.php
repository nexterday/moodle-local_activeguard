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

namespace local_activeguard\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use local_activeguard\local\content\login_page;
use local_activeguard\local\control\policy;
use local_activeguard\local\edge\counter;
use local_activeguard\local\identity\session_guard;

/**
 * Takes the report of a browser that the login page was changed after it was loaded.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_login_change extends external_api {
    /** @var int Reports of one network in an hour. */
    private const NETWORK = 20;

    /** @var int Reports of all networks in an hour. */
    private const ALL = 200;

    /**
     * Describes the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'change' => new external_value(PARAM_ALPHA, 'script, form or target'),
            'host' => new external_value(PARAM_HOST, 'Server of the script or form'),
        ]);
    }

    /**
     * Records the report. Everybody can send one, so the number is limited and nothing else happens.
     *
     * @param string $change
     * @param string $host
     * @return bool whether it was taken
     */
    public static function execute(string $change, string $host): bool {
        ['change' => $change, 'host' => $host] = self::validate_parameters(
            self::execute_parameters(),
            ['change' => $change, 'host' => $host]
        );
        if (policy::mode('loginpage') === policy::OFF || !in_array($change, login_page::CHANGES, true)) {
            return false;
        }
        [$own] = counter::add('loginreport/' . session_guard::network(getremoteaddr('')), HOURSECS);
        [$all] = counter::add('loginreport', HOURSECS);
        if ($own > self::NETWORK || $all > self::ALL) {
            return false;
        }
        login_page::report($change, $host);
        return true;
    }

    /**
     * Describes the result.
     *
     * @return external_value
     */
    public static function execute_returns(): external_value {
        return new external_value(PARAM_BOOL, 'Whether the report was taken');
    }
}
