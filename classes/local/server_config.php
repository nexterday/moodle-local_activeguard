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

namespace local_activeguard\local;

/**
 * Reads the lines that only somebody with access to config.php can set.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class server_config {
    /** @var int Shortest key that is accepted, in characters. */
    public const MIN_KEY_LENGTH = 32;

    /**
     * Reads a line of config.php. Values from the database never count here.
     *
     * @param string $name name without the prefix local_activeguard_
     * @return mixed null if the line is missing
     */
    private static function read(string $name): mixed {
        global $CFG;
        return $CFG->config_php_settings['local_activeguard_' . $name] ?? null;
    }

    /**
     * Whether the emergency switch is on.
     *
     * @return bool
     */
    public static function is_bypassed(): bool {
        return (bool) self::read('bypass');
    }

    /**
     * The signing key, if a usable one is set.
     *
     * @return string|null
     */
    public static function key(): ?string {
        $key = self::read('key');
        return is_string($key) && strlen($key) >= self::MIN_KEY_LENGTH ? $key : null;
    }

    /**
     * Whether the file has a key that is too short to be used.
     *
     * @return bool
     */
    public static function has_unusable_key(): bool {
        return self::read('key') !== null && self::key() === null;
    }
}
