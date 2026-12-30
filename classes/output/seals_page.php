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

namespace local_activeguard\output;

use local_activeguard\local\grades\seals;

/**
 * Seals of the grades of a course.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class seals_page implements \renderable, \templatable {
    /** @var int Rows on a page. */
    public const SIZE = 50;

    /**
     * Sets what to show.
     *
     * @param \moodle_url $url
     * @param int $courseid
     * @param int $page
     */
    public function __construct(
        /** @var \moodle_url Address of the page. */
        private readonly \moodle_url $url,
        /** @var int Course. */
        private readonly int $courseid,
        /** @var int Page of the list. */
        private readonly int $page
    ) {
    }

    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $CFG, $DB;
        require_once($CFG->libdir . '/gradelib.php');
        $items = \grade_item::fetch_all(['courseid' => $this->courseid]) ?: [];
        \core_collator::asort_objects_by_property($items, 'sortorder', \core_collator::SORT_NUMERIC);
        $seals = $DB->get_records(seals::TABLE, ['courseid' => $this->courseid], '', 'gradeitemid, id, gradecount, usermodified,
            timechanged, timecreated');
        $first = reset($seals);
        $by = $first ? \core_user::get_user($first->usermodified) : null;
        // What has changed comes first, so that nobody has to look for it.
        usort($items, static fn($a, $b): int => ($seals[$b->id]->timechanged ?? 0) <=> ($seals[$a->id]->timechanged ?? 0));
        $shown = array_slice($items, $this->page * self::SIZE, self::SIZE);
        return [
            'action' => $this->url->out(false),
            'sesskey' => sesskey(),
            'issealed' => (bool) $seals,
            'since' => $first ? userdate($first->timecreated) : null,
            'by' => $by ? fullname($by) : get_string('unknownuser'),
            'changed' => count(array_filter($seals, static fn(\stdClass $seal): bool => (bool) $seal->timechanged)),
            'rows' => array_map(fn(\grade_item $item): array => $this->export_row($item, $seals[$item->id] ?? null), $shown),
            'paging' => $output->render(new \paging_bar(count($items), $this->page, self::SIZE, $this->url)),
        ];
    }

    /**
     * Prepares one grade item.
     *
     * @param \grade_item $item
     * @param \stdClass|null $seal
     * @return array
     */
    private function export_row(\grade_item $item, ?\stdClass $seal): array {
        $state = match (true) {
            $seal === null => get_string('seal_none', 'local_activeguard'),
            !$seal->timechanged => get_string('seal_same', 'local_activeguard', $seal->gradecount),
            default => get_string('seal_changed', 'local_activeguard', [
                'time' => userdate($seal->timechanged), 'count' => seals::count_history($seal),
            ]),
        };
        return [
            // Moodle has escaped the name already.
            'name' => $item->get_name(true),
            'state' => $state,
            'ischanged' => $seal && $seal->timechanged,
        ];
    }
}
