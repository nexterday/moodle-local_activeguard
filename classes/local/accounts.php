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

namespace local_activeguard\local;

/**
 * Creates and changes accounts in the way of the present Moodle version.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class accounts {
    /**
     * Creates an account without a password.
     *
     * @param \stdClass $user
     * @return int
     */
    public static function create(\stdClass $user): int {
        global $CFG;
        if (method_exists(\core\user::class, 'create_user')) {
            return (int) \core\user::create_user($user, false);
        }
        require_once($CFG->dirroot . '/user/lib.php');
        return (int) user_create_user($user, false);
    }

    /**
     * Changes fields of an account.
     *
     * @param \stdClass $user with the id
     */
    public static function update(\stdClass $user): void {
        global $CFG;
        if (method_exists(\core\user::class, 'update_user')) {
            \core\user::update_user($user, false);
            return;
        }
        require_once($CFG->dirroot . '/user/lib.php');
        user_update_user($user, false);
    }
}
