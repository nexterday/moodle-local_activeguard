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

use local_activeguard\local\dashboard;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\server_config;
use local_activeguard\local\severity;

/**
 * Decides what each control may do.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class policy {
    /** @var int The control does nothing. */
    public const OFF = 0;

    /** @var int The control only records what it would have stopped. */
    public const OBSERVE = 1;

    /** @var int The control acts. */
    public const ENFORCE = 2;

    /** @var string[] Sets of modes that can be chosen with one click. */
    public const PROFILES = ['observe', 'balanced', 'strict', 'lockdown'];

    /**
     * Whether the emergency switch in config.php stops everything.
     *
     * @return bool
     */
    public static function is_paused(): bool {
        return server_config::is_bypassed();
    }

    /**
     * What a control may do now.
     *
     * @param string $id
     * @return int
     */
    public static function mode(string $id): int {
        return self::is_paused() ? self::OFF : self::stored($id);
    }

    /**
     * The mode that is set, also while the emergency switch is on.
     *
     * @param string $id
     * @return int
     */
    public static function stored(string $id): int {
        $fixed = server_config::fixed_mode($id);
        if ($fixed !== null) {
            return $fixed;
        }
        $mode = get_config('local_activeguard', 'mode_' . $id);
        return is_numeric($mode) && in_array((int) $mode, [self::OFF, self::OBSERVE, self::ENFORCE], true)
            ? (int) $mode : self::OBSERVE;
    }

    /**
     * Whether a control may act.
     *
     * @param string $id
     * @return bool
     */
    public static function enforces(string $id): bool {
        return self::mode($id) === self::ENFORCE;
    }

    /**
     * Changes modes. A control with an obstacle is not switched to "enforce".
     *
     * @param int[] $modes by id
     * @return string[] ids of the controls that could not be switched
     */
    public static function change(array $modes): array {
        $refused = [];
        foreach (registry::all() as $id => $control) {
            $isvalid = in_array($modes[$id] ?? null, [self::OFF, self::OBSERVE, self::ENFORCE], true);
            if (!$isvalid || server_config::fixed_mode($id) !== null) {
                continue;
            }
            $mode = $modes[$id];
            $present = self::stored($id);
            if (!$control->canact) {
                $mode = min($mode, self::OBSERVE);
            }
            if ($mode === self::ENFORCE && $present !== self::ENFORCE && $control->obstacle() !== null) {
                $refused[] = $id;
                $mode = min($present, self::OBSERVE);
            }
            if ($mode !== $present) {
                set_config('mode_' . $id, $mode, 'local_activeguard');
                add_to_config_log('mode_' . $id, (string) $present, (string) $mode, 'local_activeguard');
            }
        }
        dashboard::refresh();
        return $refused;
    }

    /**
     * Changes all modes to those of a profile.
     *
     * @param string $profile
     * @return string[] ids of the controls that could not be switched
     */
    public static function apply(string $profile): array {
        if (!in_array($profile, self::PROFILES, true)) {
            throw new \coding_exception('Unknown profile');
        }
        if ($profile === 'lockdown' && self::profile() !== 'lockdown') {
            set_config('beforelockdown', json_encode([self::profile(), self::modes()]), 'local_activeguard');
        }
        $refused = self::change(array_map(static fn(control $control): int => $control->mode_in($profile), registry::all()));
        self::set_profile($profile);
        return $refused;
    }

    /**
     * Goes back to the modes from before the lockdown.
     *
     * @return string[] ids of the controls that could not be switched
     */
    public static function end_lockdown(): array {
        [$profile, $modes] = json_decode((string) get_config('local_activeguard', 'beforelockdown'), true) ?: ['balanced', null];
        if ($modes === null) {
            return self::apply('balanced');
        }
        $refused = self::change($modes);
        self::set_profile($profile);
        unset_config('beforelockdown', 'local_activeguard');
        return $refused;
    }

    /**
     * Notes the chosen profile.
     *
     * @param string $profile
     */
    private static function set_profile(string $profile): void {
        global $USER;
        set_config('profile', $profile, 'local_activeguard');
        recorder::write('profile_chosen', severity::WARNING, ['profile' => $profile], (int) ($USER->id ?? 0));
    }

    /**
     * The chosen profile, or "custom" if modes were changed since.
     *
     * @return string
     */
    public static function profile(): string {
        $profile = get_config('local_activeguard', 'profile') ?: 'observe';
        return in_array($profile, self::PROFILES, true) ? $profile : 'custom';
    }

    /**
     * The present modes.
     *
     * @return int[] by id
     */
    public static function modes(): array {
        return array_map(static fn(control $control): int => self::stored($control->id), registry::all());
    }
}
