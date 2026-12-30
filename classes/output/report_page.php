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

use local_activeguard\local\control\policy;
use local_activeguard\local\control\registry;
use local_activeguard\local\dashboard;
use local_activeguard\local\findings;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\outside\formatter;
use local_activeguard\local\severity;

/**
 * Figures of a period on one page that can be printed. Nobody is named.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_page implements \renderable, \templatable {
    /** @var int[] Lengths of the period in days. */
    public const PERIODS = [30, 90, 180, 365];

    /**
     * Sets the period.
     *
     * @param int $days
     */
    public function __construct(
        /** @var int Length of the period. */
        private readonly int $days
    ) {
    }

    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $CFG, $DB, $SITE;
        $now = \core\di::get(\core\clock::class)->time();
        $from = $now - $this->days * DAYSECS;
        $rows = $DB->get_records_sql(
            'SELECT MIN(id) AS id, eventtype, severity, COUNT(*) AS number
               FROM {' . ledger::TABLE . '}
              WHERE timecreated >= ?
           GROUP BY eventtype, severity
           ORDER BY severity DESC, COUNT(*) DESC',
            [$from]
        );
        $sums = array_fill_keys(array_keys(severity::options()), 0);
        foreach ($rows as $row) {
            $sums[(int) $row->severity] += (int) $row->number;
        }
        $last = json_decode((string) get_config('local_activeguard', 'lastcheck'));
        $levels = array_count_values(array_column(dashboard::checks()->data, 'level'));
        return [
            'site' => format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
            'address' => $CFG->wwwroot,
            'from' => userdate($from, get_string('strftimedate', 'langconfig')),
            'to' => userdate($now, get_string('strftimedate', 'langconfig')),
            'action' => (new \moodle_url('/local/activeguard/report.php'))->out(false),
            'periods' => array_map(fn(int $days): array => [
                'days' => $days, 'text' => get_string('numdays', '', $days), 'selected' => $days === $this->days,
            ], self::PERIODS),
            'log' => $last
                ? get_string($last->ok ? 'report_logfine' : 'report_logbroken', 'local_activeguard', [
                    'time' => userdate($last->time), 'count' => $last->count,
                ])
                : get_string('ledger_new', 'local_activeguard'),
            'facts' => [
                $this->fact('report_critical', $sums[severity::CRITICAL]),
                $this->fact('report_warning', $sums[severity::WARNING]),
                $this->fact('report_info', $sums[severity::INFO]),
                $this->fact('report_checksact', $levels['act'] ?? 0),
                $this->fact('report_checkslook', $levels['look'] ?? 0),
                $this->fact('report_findings', findings::count_open()),
            ],
            'events' => array_map(static fn(\stdClass $row): array => [
                'name' => formatter::name($row->eventtype),
                'severity' => severity::options()[(int) $row->severity] ?? '',
                'number' => (int) $row->number,
            ], array_values($rows)),
            'profile' => get_string('profile_' . policy::profile(), 'local_activeguard'),
            'controls' => $this->controls(),
        ];
    }

    /**
     * One line with a figure.
     *
     * @param string $key
     * @param int $number
     * @return array
     */
    private function fact(string $key, int $number): array {
        return ['name' => get_string($key, 'local_activeguard'), 'number' => $number];
    }

    /**
     * All controls with their mode.
     *
     * @return array[]
     */
    private function controls(): array {
        $rows = [];
        foreach (registry::all() as $id => $control) {
            $mode = policy::mode($id);
            // A control that is set to act, but cannot, must not look as if it did.
            $isblocked = $mode === policy::ENFORCE && !policy::enforces($id);
            $rows[] = [
                'name' => get_string('control_' . $id, 'local_activeguard'),
                'mode' => get_string($isblocked ? 'report_blocked' : 'mode_' . $mode, 'local_activeguard'),
            ];
        }
        return $rows;
    }
}
