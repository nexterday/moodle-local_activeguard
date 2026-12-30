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

namespace local_activeguard\local\control;

use local_activeguard\local\edge\origin;

/**
 * All controls.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registry {
    /** @var control[]|null Controls by id. */
    private static ?array $controls = null;

    /**
     * All controls in the order of the page.
     *
     * @return control[] by id
     */
    public static function all(): array {
        if (self::$controls === null) {
            self::$controls = [];
            foreach (self::edge() as $control) {
                self::$controls[$control->id] = $control;
            }
        }
        return self::$controls;
    }

    /**
     * Controls at the edge of the site.
     *
     * @return control[]
     */
    private static function edge(): array {
        [$observe, $enforce] = [policy::OBSERVE, policy::ENFORCE];
        return [
            new control('settings', 'edge', [$enforce, $enforce, $enforce]),
            new control('headers', 'edge', [$enforce, $enforce, $enforce]),
            new control('hsts', 'edge', [$observe, $observe, $observe], static function (): ?string {
                global $CFG;
                return str_starts_with($CFG->wwwroot, 'https://') ? null : get_string('obstacle_https', 'local_activeguard');
            }),
            new control('network', 'edge', [$observe, $enforce, $enforce]),
            new control('origin', 'edge', [$observe, $enforce, $enforce], static fn(): ?string => origin::obstacle()),
            new control('accounts', 'edge', [$observe, $observe, $enforce]),
        ];
    }
}
