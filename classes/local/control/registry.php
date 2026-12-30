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

use local_activeguard\local\dataloss\decoys;
use local_activeguard\local\edge\origin;
use local_activeguard\local\identity\pinned_admins;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\server_config;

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
            $areas = [self::edge(), self::identity(), self::content(), self::ai(), self::data(), self::server()];
            foreach (array_merge(...$areas) as $control) {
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
            new control('limits', 'edge', [$observe, $enforce, $enforce]),
            new control('accounts', 'edge', [$observe, $observe, $enforce]),
        ];
    }

    /**
     * Controls for the accounts of people with many rights.
     *
     * @return control[]
     */
    private static function identity(): array {
        [$observe, $enforce] = [policy::OBSERVE, policy::ENFORCE];
        return [
            new control('admins', 'identity', [$enforce, $enforce, $enforce], static fn(): ?string => pinned_admins::obstacle()),
            new control('anchors', 'identity', [$observe, $enforce, $enforce]),
            new control('fence', 'identity', [$observe, $enforce, $enforce], static function (): ?string {
                if (!trim((string) get_config('local_activeguard', 'fence_ranges'))) {
                    return get_string('obstacle_fence', 'local_activeguard');
                }
                return server_config::is_command() || session_guard::is_inside()
                    ? null : get_string('obstacle_fenceself', 'local_activeguard');
            }),
            new control('sessions', 'identity', [$observe, $enforce, $enforce]),
            new control('binding', 'identity', [$enforce, $enforce, $enforce]),
            new control('email', 'identity', [$enforce, $enforce, $enforce]),
            new control('roles', 'identity', [$observe, $enforce, $enforce]),
            new control('services', 'identity', [$observe, $enforce, $enforce]),
            new control('dormant', 'identity', [$observe, $enforce, $enforce]),
        ];
    }

    /**
     * Controls for the login page, courses and packages.
     *
     * @return control[]
     */
    private static function content(): array {
        [$observe, $enforce] = [policy::OBSERVE, policy::ENFORCE];
        return [
            new control('loginpage', 'content', [$enforce, $enforce, $enforce]),
            new control('restore', 'content', [$enforce, $enforce, $enforce]),
            new control('packages', 'content', [$observe, $observe, $observe], null, false),
            new control('secrets', 'content', [$observe, $observe, $observe], null, false),
        ];
    }

    /**
     * Controls for texts that go to AI services.
     *
     * @return control[]
     */
    private static function ai(): array {
        [$observe, $enforce] = [policy::OBSERVE, policy::ENFORCE];
        return [
            new control('aidata', 'ai', [$observe, $enforce, $enforce]),
            new control('aiorders', 'ai', [$observe, $observe, $enforce]),
            new control('ailimit', 'ai', [$observe, $enforce, $enforce]),
        ];
    }

    /**
     * Controls for the server.
     *
     * @return control[]
     */
    private static function server(): array {
        [$observe, $enforce] = [policy::OBSERVE, policy::ENFORCE];
        return [
            new control('uploads', 'server', [$observe, $enforce, $enforce]),
            new control('server', 'server', [$observe, $observe, $observe], null, false),
            new control('commands', 'server', [$observe, $observe, $observe], null, false),
        ];
    }

    /**
     * Controls against taking data out of the site.
     *
     * @return control[]
     */
    private static function data(): array {
        [$observe, $enforce] = [policy::OBSERVE, policy::ENFORCE];
        return [
            new control('exports', 'data', [$observe, $enforce, $enforce]),
            new control('decoys', 'data', [$observe, $observe, $enforce], static fn(): ?string => decoys::ids()
                ? null : get_string('obstacle_decoys', 'local_activeguard')),
            new control('seals', 'data', [$observe, $observe, $observe], null, false),
        ];
    }
}
