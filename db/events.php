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

/**
 * Event observers.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];
foreach (
    [
        '\core\event\config_log_created' => 'config_changed',
        '\core\event\role_assigned' => 'role_assigned',
        '\core\event\role_unassigned' => 'role_unassigned',
        '\core\event\webservice_token_created' => 'token_created',
        '\core\event\user_loggedinas' => 'logged_in_as',
        '\core\event\user_loggedin' => 'logged_in',
        '\core\event\user_updated' => 'account_changed',
        '\core\event\user_password_updated' => 'account_changed',
        '\core\event\user_deleted' => 'account_changed',
    ] as $event => $method
) {
    $observers[] = [
        'eventname' => $event,
        'callback' => '\local_activeguard\observer::' . $method,
        // After the commit, so that nothing is recorded that was rolled back.
        'internal' => false,
    ];
}
