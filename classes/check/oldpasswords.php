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
use local_activeguard\local\identity\old_passwords;

/**
 * Are there passwords that are stored in an old way?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class oldpasswords extends check {
    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        $count = old_passwords::count();
        if ($count) {
            return new result(result::WARNING, get_string('oldpasswords_some', 'local_activeguard', $count));
        }
        return new result(result::OK, get_string('oldpasswords_none', 'local_activeguard'));
    }
}
