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

namespace local_activeguard\local\grades;

use local_activeguard\local\findings;
use local_activeguard\local\ledger\keyring;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\portions;
use local_activeguard\local\severity;

/**
 * Signs finished grades, so that a later change is noticed, also one in the database.
 *
 * A seal does not prevent a change. Moodle can lock grades for that.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class seals {
    /** @var string Table of the seals. */
    public const TABLE = 'local_activeguard_seals';

    /**
     * Seals all grades of a course as they are now.
     *
     * @param int $courseid
     * @param int $userid who does it
     * @return int number of grade items
     */
    public static function seal(int $courseid, int $userid): int {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gradelib.php');
        // Totals that wait for a calculation would change right after the seal.
        grade_regrade_final_grades($courseid);
        $now = \core\di::get(\core\clock::class)->time();
        $items = $DB->get_records('grade_items', ['courseid' => $courseid], 'id');
        foreach ($items as $item) {
            [$signature, $count] = self::sign($item, keyring::current());
            $row = [
                'gradeitemid' => $item->id, 'courseid' => $courseid, 'gradecount' => $count, 'signature' => $signature,
                'usermodified' => $userid, 'timechanged' => 0, 'timecreated' => $now,
            ];
            $id = $DB->get_field(self::TABLE, 'id', ['gradeitemid' => $item->id]);
            if ($id) {
                $DB->update_record(self::TABLE, ['id' => $id] + $row);
            } else {
                $DB->insert_record(self::TABLE, $row);
            }
        }
        findings::sweep('grades', $now + 1, "$courseid/");
        recorder::write('grades_sealed', severity::INFO, ['courseid' => $courseid, 'count' => count($items)], $userid);
        return count($items);
    }

    /**
     * Takes the seals of a course away.
     *
     * @param int $courseid
     * @param int $userid who does it
     */
    public static function remove(int $courseid, int $userid): void {
        global $DB;
        $count = $DB->count_records(self::TABLE, ['courseid' => $courseid]);
        if (!$count) {
            return;
        }
        $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
        findings::sweep('grades', \core\di::get(\core\clock::class)->time() + 1, "$courseid/");
        recorder::write('seals_removed', severity::WARNING, ['courseid' => $courseid, 'count' => $count], $userid);
    }

    /**
     * Compares sealed grades with the present ones.
     *
     * @param int $courseid 0 for all courses
     * @return int number of grade items with a new change
     */
    public static function check(int $courseid = 0): int {
        global $DB;
        $now = \core\di::get(\core\clock::class)->time();
        $changed = 0;
        $where = 'timechanged = 0' . ($courseid ? ' AND courseid = ?' : '');
        $seals = portions::read(self::TABLE, $where, $courseid ? [$courseid] : []);
        foreach ($seals as $seal) {
            $item = $DB->get_record('grade_items', ['id' => $seal->gradeitemid]);
            if ($item && self::is_same($item, $seal->signature)) {
                continue;
            }
            if (!$item && !$DB->record_exists('course', ['id' => $seal->courseid])) {
                // The whole course is gone, which is a matter of its own.
                continue;
            }
            $DB->set_field(self::TABLE, 'timechanged', $now, ['id' => $seal->id]);
            $context = \context_course::instance($seal->courseid, IGNORE_MISSING);
            $history = self::count_history($seal);
            recorder::write('sealed_grades_changed', severity::CRITICAL, [
                'courseid' => (int) $seal->courseid, 'itemid' => (int) $seal->gradeitemid, 'count' => $history,
            ]);
            findings::add(
                'grades',
                $history ? 'gradechanged' : 'gradechangedsilent',
                "$seal->courseid/$seal->gradeitemid",
                $context ? $context->id : 0,
                (string) $seal->timecreated,
                severity::CRITICAL
            );
            $changed++;
        }
        return $changed;
    }

    /**
     * How often Moodle itself has noted a change of these grades after the seal.
     *
     * @param \stdClass $seal
     * @return int
     */
    public static function count_history(\stdClass $seal): int {
        global $DB;
        return $DB->count_records_select(
            'grade_grades_history',
            'itemid = :itemid AND timemodified >= :since',
            ['itemid' => $seal->gradeitemid, 'since' => $seal->timecreated]
        );
    }

    /**
     * Whether the grades of an item still fit the signature, with any key that is known.
     *
     * @param \stdClass $item
     * @param string $signature
     * @return bool
     */
    private static function is_same(\stdClass $item, string $signature): bool {
        foreach (keyring::all() as $key) {
            if (hash_equals($signature, self::sign($item, $key)[0])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Signs the grades of an item.
     *
     * @param \stdClass $item
     * @param string $key
     * @return array signature and number of grades
     */
    private static function sign(\stdClass $item, string $key): array {
        global $DB;
        $hash = hash_init('sha256', HASH_HMAC, $key);
        $number = static fn(mixed $value): string => $value === null ? '-' : number_format((float) $value, 5, '.', '');
        $head = ['seal', $item->id, $item->courseid, $item->scaleid ?? 0, $number($item->grademax), $number($item->grademin)];
        hash_update($hash, implode('|', $head));
        $count = 0;
        // Rows without a grade come and go when a page of the gradebook is opened.
        $grades = $DB->get_recordset_select(
            'grade_grades',
            'itemid = :itemid AND finalgrade IS NOT NULL',
            ['itemid' => $item->id],
            'userid',
            'id, userid, finalgrade, excluded'
        );
        foreach ($grades as $grade) {
            hash_update($hash, "\n$grade->userid|" . $number($grade->finalgrade) . '|' . ($grade->excluded ? 1 : 0));
            $count++;
        }
        $grades->close();
        return [hash_final($hash), $count];
    }
}
