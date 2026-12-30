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
use local_activeguard\local\server_config;

/**
 * The page where controls are switched.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class controls_page implements \renderable, \templatable {
    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $areas = [];
        foreach (registry::all() as $control) {
            $areas[$control->area][] = $control;
        }
        $present = policy::profile();
        return [
            'action' => (new \moodle_url('/local/activeguard/controls.php'))->out(false),
            'sesskey' => sesskey(),
            'paused' => policy::is_paused(),
            'lockdown' => $present === 'lockdown',
            'custom' => $present === 'custom',
            'profiles' => array_map(static fn(string $profile): array => [
                'id' => $profile,
                'name' => get_string('profile_' . $profile, 'local_activeguard'),
                'text' => get_string('profile_' . $profile . '_desc', 'local_activeguard'),
                'chosen' => $profile === $present,
            ], policy::PROFILES),
            'areas' => array_map(fn(string $area, array $controls): array => [
                'name' => get_string('area_' . $area, 'local_activeguard'),
                'state' => get_string('enforced', 'local_activeguard', [
                    'count' => count(array_filter($controls, static fn($control): bool => policy::enforces($control->id))),
                    'all' => count($controls),
                ]),
                'controls' => array_map([$this, 'export_control'], $controls),
            ], array_keys($areas), $areas),
        ];
    }

    /**
     * Prepares one control.
     *
     * @param \local_activeguard\local\control\control $control
     * @return array
     */
    private function export_control(\local_activeguard\local\control\control $control): array {
        $obstacle = $control->obstacle();
        $present = policy::stored($control->id);
        return [
            'id' => $control->id,
            'name' => $control->name(),
            'text' => $control->description(),
            'obstacle' => $obstacle,
            'fixed' => server_config::fixed_mode($control->id) !== null,
            'modes' => array_map(static fn(int $mode): array => [
                'value' => $mode,
                'text' => get_string('mode_' . $mode, 'local_activeguard'),
                'selected' => $mode === $present,
                'disabled' => $mode === policy::ENFORCE && $mode !== $present && $obstacle !== null,
            ], $control->canact ? [policy::OFF, policy::OBSERVE, policy::ENFORCE] : [policy::OFF, policy::OBSERVE]),
        ];
    }
}
