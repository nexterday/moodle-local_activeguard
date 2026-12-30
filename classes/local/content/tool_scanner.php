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

namespace local_activeguard\local\content;

use local_activeguard\local\findings;

/**
 * Looks which external tools (LTI) get the names or addresses of everybody in a course.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tool_scanner {
    /** @var string Value of a setting of a tool for "always". */
    private const ALWAYS = '1';

    /**
     * Looks at all tools of the site.
     */
    public static function scan(): void {
        global $DB;
        $start = \core\di::get(\core\clock::class)->time();
        if (!$DB->get_manager()->table_exists('lti_types')) {
            return;
        }
        foreach ($DB->get_records('lti_types', null, 'id', 'id, name, baseurl') as $tool) {
            $config = $DB->get_records_menu('lti_types_config', ['typeid' => $tool->id], '', 'name, value');
            $rules = [
                'toolemail' => ($config['sendemailaddr'] ?? '') === self::ALWAYS,
                'toolmembers' => ($config['ltiservice_memberships'] ?? '') === self::ALWAYS,
            ];
            foreach (array_keys(array_filter($rules)) as $rule) {
                findings::add('tools', $rule, "$tool->name ($tool->baseurl)", 0, $tool->id);
            }
        }
        findings::sweep('tools', $start);
    }
}
