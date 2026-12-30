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
use local_activeguard\local\dashboard;
use local_activeguard\local\severity;

/**
 * The dashboard.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class health_page implements \renderable, \templatable {
    /** @var int What needs attention is shown up to this number, the rest on demand. */
    private const FIRST = 5;

    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $checks = dashboard::checks();
        $rows = array_map(static fn(array $row): array => $row + [
            'label' => get_string('level_' . $row['level'], 'local_activeguard'),
        ], $checks->data);
        $open = array_values(array_filter($rows, static fn(array $row): bool => in_array($row['level'], ['act', 'look'], true)));
        $done = array_values(array_filter($rows, static fn(array $row): bool => !in_array($row['level'], ['act', 'look'], true)));
        $urgent = $open && $open[0]['level'] === 'act';
        $canlog = has_capability('local/activeguard:viewledger', \context_system::instance());
        $time = userdate($checks->time, get_string('strftimetime', 'langconfig'));
        return [
            'headline' => get_string($urgent ? 'headline_act' : ($open ? 'headline_look' : 'headline_fine'), 'local_activeguard'),
            'alert' => $urgent ? 'danger' : ($open ? 'warning' : 'success'),
            'next' => $open[0] ?? null,
            'tiles' => array_merge($canlog ? $this->log_tiles() : [], $this->site_tiles()),
            'chart' => $canlog ? $this->chart($output) : null,
            'open' => array_slice($open, 0, self::FIRST),
            'hasopen' => (bool) $open,
            'more' => array_slice($open, self::FIRST),
            'morecount' => max(0, count($open) - self::FIRST),
            'done' => $done,
            'donecount' => count($done),
            'time' => $time,
            'refreshurl' => (new \moodle_url('/local/activeguard/status.php', [
                'refresh' => 1, 'sesskey' => sesskey(),
            ]))->out(false),
        ];
    }

    /**
     * Tiles with figures from the log.
     *
     * @return array[]
     */
    private function log_tiles(): array {
        $log = dashboard::log()->data;
        $tiles = [];
        $kinds = [['critical', severity::CRITICAL, 'act'], ['attention', severity::WARNING, 'look']];
        foreach ($kinds as [$level, $severity, $style]) {
            $day = array_sum(array_slice($log['day'], $severity));
            $tiles[] = [
                'name' => get_string("tile_$level", 'local_activeguard'),
                'figure' => $day,
                'note' => get_string('tile_week', 'local_activeguard', array_sum(array_slice($log['week'], $severity))),
                'style' => $day ? $style : 'fine',
                'url' => (new \moodle_url('/local/activeguard/ledger.php', ['level' => $level, 'days' => 1]))->out(false),
            ];
        }
        return $tiles;
    }

    /**
     * Tiles about the site. They lead to pages of Moodle that only administrators can open.
     *
     * @return array[]
     */
    private function site_tiles(): array {
        $site = dashboard::site()->data;
        $isadmin = has_capability('moodle/site:config', \context_system::instance());
        $enforced = count(array_filter(policy::modes(), static fn(int $mode): bool => $mode === policy::ENFORCE));
        $profile = get_string('profile_' . policy::profile(), 'local_activeguard');
        $controls = [
            'name' => get_string('tile_controls', 'local_activeguard'),
            'figure' => $enforced,
            'note' => get_string('tile_profile', 'local_activeguard', $profile),
            'style' => $enforced ? 'fine' : 'look',
            'url' => $isadmin ? (new \moodle_url('/local/activeguard/controls.php'))->out(false) : null,
        ];
        return array_merge([$controls], array_map(static fn(array $tile): array => [
            'name' => get_string('tile_' . $tile[0], 'local_activeguard'),
            'figure' => $site[$tile[0]],
            'note' => get_string('tile_' . $tile[0] . '_note', 'local_activeguard'),
            'style' => 'info',
            'url' => $isadmin ? (new \moodle_url($tile[1]))->out(false) : null,
        ], [
            ['admins', '/admin/roles/admins.php'],
            ['elevated', '/local/activeguard/elevate.php'],
            ['tokens', '/admin/webservice/tokens.php'],
            ['findings', '/local/activeguard/findings.php'],
        ]));
    }

    /**
     * The entries of each day.
     *
     * @param \renderer_base $output
     * @return string
     */
    private function chart(\renderer_base $output): string {
        $days = dashboard::log()->data['chart'];
        $chart = new \core\chart_bar();
        $chart->set_stacked(true);
        $colours = [severity::CRITICAL => '#b02a37', severity::WARNING => '#d39e00'];
        foreach ($colours as $severity => $colour) {
            $series = new \core\chart_series(severity::options()[$severity], array_column($days, $severity));
            $series->set_color($colour);
            $chart->add_series($series);
        }
        $format = get_string('strftimedateshort', 'langconfig');
        $chart->set_labels(array_map(
            static fn(int $day): string => userdate($day, $format, \core_date::get_server_timezone()),
            array_keys($days)
        ));
        return $output->render($chart);
    }
}
