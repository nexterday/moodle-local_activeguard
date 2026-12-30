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

use local_activeguard\local\ledger\names;
use local_activeguard\local\privilege\elevation;

/**
 * The running time and the former ones.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class elevate_page implements \renderable, \templatable {
    /** @var int Rows on a page. */
    public const SIZE = 20;

    /**
     * Sets what to show.
     *
     * @param int|null $userid whose times, null for those of everybody
     * @param \stdClass|null $present the running time
     * @param int $page
     */
    public function __construct(
        /** @var int|null Whose times. */
        private readonly ?int $userid,
        /** @var \stdClass|null The running time. */
        private readonly ?\stdClass $present,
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
        [$rows, $count] = elevation::history($this->userid, $this->page, self::SIZE);
        $names = new names(array_map(
            static fn(\stdClass $row): \stdClass => (object) ['actorid' => $row->userid, 'targetid' => 0],
            $rows
        ));
        $format = get_string('strftimedatetimeshort', 'langconfig');
        $url = new \moodle_url('/local/activeguard/elevate.php');
        $now = \core\di::get(\core\clock::class)->time();
        return [
            'action' => $url->out(false),
            'sesskey' => sesskey(),
            'until' => $this->present ? userdate($this->present->timeexpires, get_string('strftimetime', 'langconfig')) : null,
            'rows' => array_values(array_map(static fn(\stdClass $row): array => [
                'name' => $names->person((int) $row->userid),
                'reason' => format_string($row->reason, true, ['escape' => false]),
                'ticket' => format_string((string) $row->ticketref, true, ['escape' => false]),
                'start' => userdate($row->timestart, $format),
                'end' => userdate($row->timeended ?: $row->timeexpires, $format),
                'running' => !$row->timeended && $row->timeexpires > $now,
            ], $rows)),
            'hasrows' => (bool) $rows,
            'paging' => $output->render(new \paging_bar($count, $this->page, self::SIZE, $url)),
        ];
    }
}
