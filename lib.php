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
 * Callbacks that Moodle looks for in this file.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the checks of this plugin to the security report of Moodle.
 *
 * @return \core\check\check[]
 */
function local_activeguard_security_checks(): array {
    return \local_activeguard\local\health::own_checks();
}

/**
 * Looks at calls of web services before they run.
 *
 * @param stdClass $function
 * @param array $params
 * @return bool false, so that Moodle runs the function
 */
function local_activeguard_override_webservice_execution($function, $params): bool {
    // The same callback runs for requests of pages, which have a session of their own.
    if (WS_SERVER) {
        \local_activeguard\local\identity\service_guard::check((int) $GLOBALS['USER']->id);
    }
    $name = (string) ($function->name ?? '');
    \local_activeguard\local\dataloss\decoys::check_service($name, $params);
    \local_activeguard\local\dataloss\export_meter::check_service($name, $params);
    return false;
}

/**
 * Adds the page with the seals of grades to the menu of a course.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context $context
 */
function local_activeguard_extend_navigation_course(navigation_node $navigation, stdClass $course, context $context): void {
    $canseal = has_all_capabilities(['local/activeguard:sealgrades', 'moodle/grade:viewall'], $context);
    if (!$canseal || (int) $course->id === (int) SITEID) {
        return;
    }
    if (\local_activeguard\local\control\policy::mode('seals') !== \local_activeguard\local\control\policy::OFF) {
        $navigation->add(
            get_string('seals', 'local_activeguard'),
            new moodle_url('/local/activeguard/seals.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_activeguard_seals',
            new pix_icon('i/grades', '')
        );
    }
}
