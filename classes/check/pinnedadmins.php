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

namespace local_activeguard\check;

use core\check\check;
use core\check\result;
use local_activeguard\local\identity\pinned_admins;
use local_activeguard\local\server_config;

/**
 * Does config.php name the administrators?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pinnedadmins extends check {
    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        global $CFG, $DB;
        // Moodle has an own line for it, which leaves no way to change the list on a page.
        if (array_key_exists('siteadmins', $CFG->config_php_settings)) {
            return new result(result::OK, get_string('pinned_core', 'local_activeguard'));
        }
        if (!server_config::pinned_admins()) {
            return new result(result::WARNING, get_string('pinned_none', 'local_activeguard'));
        }
        if (!pinned_admins::has_usable()) {
            return new result(result::CRITICAL, get_string('pinned_unusable', 'local_activeguard'));
        }
        // In the setting of this request the strangers can be missing already.
        $stored = array_map('intval', explode(',', (string) $DB->get_field('config', 'value', ['name' => 'siteadmins'])));
        $strangers = count(array_diff(array_filter($stored), pinned_admins::approved()));
        if ($strangers) {
            return new result(result::CRITICAL, get_string('pinned_strangers', 'local_activeguard', $strangers));
        }
        return new result(result::OK, get_string('pinned_ok', 'local_activeguard'));
    }
}
