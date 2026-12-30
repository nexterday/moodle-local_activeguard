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

namespace local_activeguard\admin;

use local_activeguard\local\identity\session_guard;
use local_activeguard\local\server_config;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * A list of networks. It refuses a list without the address of the person who saves it.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_ranges extends \admin_setting_configtextarea {
    /**
     * Checks the list.
     *
     * @param string $data
     * @return mixed true, or what is wrong
     */
    public function validate($data) {
        $entries = array_filter(array_map('trim', preg_split('/[\s,]+/', (string) $data)), 'strlen');
        foreach ($entries as $entry) {
            if (!\core\ip_utils::is_ip_address($entry) && !self::is_network($entry)) {
                return get_string('error_range', 'local_activeguard', $entry);
            }
        }
        if ($entries && !server_config::is_command() && !session_guard::is_inside((string) $data)) {
            return get_string('error_ownaddress', 'local_activeguard', getremoteaddr());
        }
        return true;
    }

    /**
     * Whether an entry is a network such as 10.0.0.0/8 or 2001:db8::/32.
     *
     * @param string $entry
     * @return bool
     */
    private static function is_network(string $entry): bool {
        return \core\ip_utils::is_ipv4_range($entry) || \core\ip_utils::is_ipv6_range($entry);
    }
}
