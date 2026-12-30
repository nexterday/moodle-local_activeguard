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

use local_activeguard\local\findings;

/**
 * List of what the scanners have found.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class findings_page implements \renderable, \templatable {
    /** @var int Rows on a page. */
    public const SIZE = 25;

    /**
     * Sets what to show.
     *
     * @param \moodle_url $url
     * @param string $scanner
     * @param int $state
     * @param int $page
     */
    public function __construct(
        /** @var \moodle_url Address with the filters. */
        private readonly \moodle_url $url,
        /** @var string Only this scanner. */
        private readonly string $scanner,
        /** @var int Only this state. */
        private readonly int $state,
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
        [$rows, $count] = findings::page($this->state, $this->scanner, $this->page, self::SIZE);
        $scanners = findings::scanners();
        $option = static fn($value, string $text, $chosen): array => [
            'value' => $value, 'text' => $text, 'selected' => (string) $value === (string) $chosen,
        ];
        $states = [];
        foreach ([findings::OPEN, findings::ACCEPTED, findings::GONE] as $state) {
            $states[] = $option($state, get_string('state_' . $state, 'local_activeguard'), $this->state);
        }
        return [
            'action' => $this->url->out_omit_querystring(),
            'sesskey' => sesskey(),
            'scanner' => $this->scanner,
            'state' => $this->state,
            'scanners' => array_merge(
                [$option('', get_string('all'), $this->scanner)],
                array_map(fn(string $id): array => $option($id, $scanners[$id], $this->scanner), array_keys($scanners))
            ),
            'states' => $states,
            'count' => $count,
            'rows' => array_values(array_map(fn(\stdClass $row): array => $this->export_row($row, $scanners), $rows)),
            'paging' => $output->render(new \paging_bar($count, $this->page, self::SIZE, $this->url)),
        ];
    }

    /**
     * Prepares one finding.
     *
     * @param \stdClass $row
     * @param string[] $scanners
     * @return array
     */
    private function export_row(\stdClass $row, array $scanners): array {
        $context = $row->contextid ? \context::instance_by_id($row->contextid, IGNORE_MISSING) : null;
        $state = (int) $row->state;
        return [
            'id' => $row->id,
            'rule' => get_string('rule_' . $row->rule, 'local_activeguard'),
            'advice' => get_string('advice_' . $row->scanner, 'local_activeguard'),
            'scannername' => $scanners[$row->scanner] ?? $row->scanner,
            'place' => $row->place,
            'time' => userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'url' => $context ? $context->get_url()->out(false) : null,
            'name' => $context ? $context->get_context_name(false, false, false) : null,
            'canaccept' => $state === findings::OPEN,
            'canopen' => $state === findings::ACCEPTED,
            'canmove' => $row->scanner === 'files' && $state === findings::OPEN,
            'canredact' => $row->scanner === 'secrets' && $state === findings::OPEN,
        ];
    }
}
