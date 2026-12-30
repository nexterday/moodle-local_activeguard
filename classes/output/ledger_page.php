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

use local_activeguard\local\ledger\filter;
use local_activeguard\local\ledger\names;
use local_activeguard\local\ledger\reader;
use local_activeguard\local\severity;

/**
 * A page of the security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ledger_page implements \renderable, \templatable {
    /** @var string[] Style of the label of each severity. */
    private const LEVELS = [
        severity::INFO => 'info',
        severity::WARNING => 'look',
        severity::CRITICAL => 'act',
    ];

    /**
     * Prepares the page.
     *
     * @param filter $filter
     * @param int $before show entries before this id, 0 for the newest
     */
    public function __construct(
        /** @var filter What to show. */
        private filter $filter,
        /** @var int Where the page starts. */
        private int $before
    ) {
    }

    /**
     * Address of the log with other choices.
     *
     * @param array $changes
     * @return string
     */
    private function url(array $changes = []): string {
        $params = array_filter($changes + $this->filter->params(), static fn(mixed $value): bool => $value !== null);
        return (new \moodle_url('/local/activeguard/ledger.php', $params))->out(false);
    }

    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        [$lines, $next] = reader::page($this->filter, $this->before);
        $names = new names(array_column($lines, 'row'));
        $days = [];
        foreach ($lines as $line) {
            $day = userdate($line->row->timecreated, get_string('strftimedaydate', 'langconfig'));
            $days[$day] ??= ['day' => $day, 'lines' => []];
            $days[$day]['lines'][] = $this->export_line($line, $names);
        }
        $params = $this->filter->params();
        return [
            'action' => (new \moodle_url('/local/activeguard/ledger.php'))->out(false),
            'levels' => $this->options('level', ['attention', 'critical', 'all'], $this->filter->level),
            'periods' => $this->options('days', [1, 7, 30, 90, 0], $this->filter->days),
            'types' => $this->types(),
            'person' => $this->filter->person,
            'entry' => $this->filter->entry ?: '',
            'toowide' => $this->filter->is_too_wide(),
            'group' => $this->filter->hour ? userdate($this->filter->hour) : null,
            'isfiltered' => (bool) $params,
            'reseturl' => (new \moodle_url('/local/activeguard/ledger.php'))->out(false),
            'days' => array_values($days),
            'hasrows' => (bool) $lines,
            'newesturl' => $this->before ? $this->url() : null,
            'olderurl' => $next ? $this->url(['before' => $next]) : null,
            'exportparams' => array_map(
                static fn(string $name, mixed $value): array => ['name' => $name, 'value' => $value],
                array_keys($params),
                $params
            ),
            'sesskey' => sesskey(),
        ];
    }

    /**
     * Choices of a menu.
     *
     * @param string $name
     * @param array $values
     * @param mixed $chosen
     * @return array[]
     */
    private function options(string $name, array $values, mixed $chosen): array {
        return array_map(static fn(mixed $value): array => [
            'value' => $value,
            'text' => get_string("filter_{$name}_$value", 'local_activeguard'),
            'selected' => $value === $chosen,
        ], $values);
    }

    /**
     * Kinds of events in the order of their names.
     *
     * @return array[]
     */
    private function types(): array {
        $types = array_map(fn(string $type): array => [
            'value' => $type,
            'text' => get_string('event_' . $type, 'local_activeguard'),
            'selected' => $type === $this->filter->type,
        ], filter::types());
        \core_collator::asort_array_of_arrays_by_key($types, 'text');
        return array_values($types);
    }

    /**
     * Prepares one line. It stands for several entries if somebody did the same again and again.
     *
     * @param \stdClass $line
     * @param names $names
     * @return array
     */
    private function export_line(\stdClass $line, names $names): array {
        $row = $line->row;
        $many = $line->count > 1;
        $targets = array_keys(array_filter($line->targets, static fn(int $id): bool => $id !== 0, ARRAY_FILTER_USE_KEY));
        $group = [
            'level' => 'all', 'type' => $row->eventtype, 'actorid' => (int) $row->actorid, 'person' => null,
            'hour' => intdiv((int) $row->timecreated, HOURSECS) * HOURSECS,
        ];
        return [
            'seq' => $row->seq,
            'many' => $many,
            'count' => $line->count,
            'groupurl' => $many ? $this->url($group) : null,
            'time' => userdate($row->timecreated, get_string('strftimetime', 'langconfig')),
            'severity' => severity::options()[$row->severity],
            'level' => self::LEVELS[$row->severity],
            'event' => get_string('event_' . $row->eventtype, 'local_activeguard'),
            'details' => $many ? '' : $names->details($row),
            'actor' => $names->actor($row),
            'target' => count($targets) === 1 ? $names->person($targets[0]) : '',
            'targets' => count($targets) > 1 ? count($targets) : null,
        ];
    }
}
