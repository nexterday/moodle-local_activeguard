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
 * Does the log also exist outside of this site?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class outside extends check {
    /**
     * Where to solve it.
     *
     * @return \action_link
     */
    public function get_action_link(): ?\action_link {
        $url = new \moodle_url('/admin/settings.php', ['section' => 'local_activeguard']);
        return new \action_link($url, get_string('solve', 'local_activeguard'));
    }

    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        $config = get_config('local_activeguard');
        $error = json_decode((string) ($config->outsideerror ?? ''));
        if ($error) {
            return new result(result::ERROR, get_string('outside_error', 'local_activeguard', [
                'time' => userdate($error->time), 'text' => s($error->text),
            ]));
        }
        $format = $config->outsideformat ?? 'off';
        if ($format === 'off' || ($format !== 'syslog' && empty($config->outsideurl))) {
            return new result(result::INFO, get_string('outside_none', 'local_activeguard'));
        }
        return new result(result::OK, get_string('outside_ok', 'local_activeguard'));
    }
}
