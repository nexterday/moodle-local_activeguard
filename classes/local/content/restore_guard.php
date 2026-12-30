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

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Takes away far-reaching roles that came into a course with a backup.
 *
 * Moodle itself maps only roles that the person may give. This is a second look after the work is done, also for plugins
 * that restore roles in their own way.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_guard {
    /**
     * Runs after a course was restored.
     *
     * @param \core\event\course_restored $event
     */
    public static function check(\core\event\course_restored $event): void {
        global $DB;
        $mode = policy::mode('restore');
        $actor = (int) $event->userid;
        if ($mode === policy::OFF || is_siteadmin($actor)) {
            return;
        }
        $context = $event->get_context();
        $assignable = get_assignable_roles($context, ROLENAME_SHORT, false, $actor);
        $rows = $DB->get_records_sql(
            "SELECT ra.id, ra.roleid, ra.userid, ra.contextid, ra.component, ra.itemid
               FROM {role_assignments} ra
               JOIN {context} c ON c.id = ra.contextid
               JOIN {role} r ON r.id = ra.roleid
              WHERE (c.id = :id OR " . $DB->sql_like('c.path', ':path') . ") AND ra.modifierid = :actor
                    AND r.archetype IN ('manager', 'coursecreator')",
            ['id' => $context->id, 'path' => $context->path . '/%', 'actor' => $actor]
        );
        foreach ($rows as $row) {
            if (isset($assignable[$row->roleid])) {
                continue;
            }
            recorder::write(
                'restored_role',
                severity::CRITICAL,
                ['mode' => $mode, 'roleid' => (int) $row->roleid, 'courseid' => (int) $event->courseid],
                $actor,
                (int) $row->userid
            );
            if ($mode === policy::ENFORCE) {
                role_unassign($row->roleid, $row->userid, $row->contextid, $row->component, $row->itemid);
            }
        }
    }
}
