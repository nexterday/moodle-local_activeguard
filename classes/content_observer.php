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

namespace local_activeguard;

use core\event\base;
use local_activeguard\local\content\package_scanner;
use local_activeguard\local\content\restore_guard;
use local_activeguard\local\content\secret_scanner;
use local_activeguard\local\control\policy;
use local_activeguard\local\grades\seals;

/**
 * Looks at contents that somebody has saved.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_observer {
    /**
     * An activity was saved.
     *
     * @param base $event
     */
    public static function module_saved(base $event): void {
        $module = (string) $event->other['modulename'];
        if (policy::mode('secrets') !== policy::OFF) {
            secret_scanner::scan($module, ['id' => (int) $event->other['instanceid']]);
        }
        if (policy::mode('packages') !== policy::OFF && package_scanner::knows($module)) {
            // Large packages take a while, and the files are stored only after this event.
            $task = new task\scan_package();
            $task->set_custom_data(['module' => $module, 'contextid' => (int) $event->contextid]);
            \core\task\manager::queue_adhoc_task($task, true);
        }
    }

    /**
     * A text was saved.
     *
     * @param base $event
     */
    public static function text_saved(base $event): void {
        if (policy::mode('secrets') === policy::OFF) {
            return;
        }
        if ($event->objecttable === 'forum_discussions') {
            secret_scanner::scan('forum_posts', ['discussion' => (int) $event->objectid]);
            return;
        }
        secret_scanner::scan((string) $event->objecttable, ['id' => (int) $event->objectid]);
    }

    /**
     * A course was deleted, and its grades with it.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        seals::remove((int) $event->objectid, (int) $event->userid);
    }

    /**
     * A course was restored.
     *
     * @param \core\event\course_restored $event
     */
    public static function course_restored(\core\event\course_restored $event): void {
        restore_guard::check($event);
    }
}
