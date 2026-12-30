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

// All observers wait for the end of a transaction, so nothing is recorded that was rolled back.
$observers = array_map(
    static fn(string $event, string $method): array => [
        'eventname' => $event,
        'callback' => '\local_activeguard\observer::' . $method,
        'internal' => false,
    ],
    [
        '\core\event\config_log_created',
        '\core\event\role_assigned',
        '\core\event\role_unassigned',
        '\core\event\webservice_token_created',
        '\core\event\user_loggedinas',
    ],
    ['config_changed', 'role_assigned', 'role_unassigned', 'token_created', 'logged_in_as']
);
