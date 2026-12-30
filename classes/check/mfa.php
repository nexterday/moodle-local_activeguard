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

/**
 * Is a second factor needed to log in?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mfa extends check {
    /**
     * Where to solve it.
     *
     * @return \action_link
     */
    public function get_action_link(): ?\action_link {
        $url = new \moodle_url('/admin/category.php', ['category' => 'toolmfafolder']);
        return new \action_link($url, get_string('solve', 'local_activeguard'));
    }

    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        if (!get_config('tool_mfa', 'enabled')) {
            return new result(result::WARNING, get_string('mfa_off', 'local_activeguard'));
        }
        // Factors without an input, such as the grace period, let people in without proving anything.
        $factors = array_filter(
            \tool_mfa\plugininfo\factor::get_enabled_factors(),
            static fn($factor): bool => $factor->has_input()
        );
        if (!$factors) {
            return new result(result::WARNING, get_string('mfa_nofactor', 'local_activeguard'));
        }
        return new result(result::OK, get_string('mfa_ok', 'local_activeguard'));
    }
}
