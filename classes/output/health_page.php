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

use local_activeguard\local\health;

/**
 * Data for the health page.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class health_page implements \renderable, \templatable {
    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $rows = health::run();
        $counts = array_count_values(array_column($rows, 'level'));
        $act = $counts['act'] ?? 0;
        $look = $counts['look'] ?? 0;
        $canledger = has_capability('local/activeguard:viewledger', \context_system::instance());
        return [
            'headline' => get_string($act ? 'headline_act' : ($look ? 'headline_look' : 'headline_fine'), 'local_activeguard'),
            'alert' => $act ? 'danger' : ($look ? 'warning' : 'success'),
            'act' => $act,
            'look' => $look,
            'fine' => $counts['fine'] ?? 0,
            'rows' => array_map(static fn(array $row): array => $row + [
                'label' => get_string('level_' . $row['level'], 'local_activeguard'),
            ], $rows),
            'ledgerurl' => $canledger ? (new \moodle_url('/local/activeguard/ledger.php'))->out(false) : null,
        ];
    }
}
