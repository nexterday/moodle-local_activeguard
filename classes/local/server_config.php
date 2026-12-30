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

use local_activeguard\local\keys\config_line;
use local_activeguard\local\keys\key_file;
use local_activeguard\local\keys\key_source;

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
     * Whether a command on the server runs. Unit tests stand for requests of people.
     *
     * @return bool
     */
    public static function is_command(): bool {
        return CLI_SCRIPT && !PHPUNIT_TEST;
    }

    /**
     * Mode of a control that the file fixes, so that nobody can change it in the database.
     *
     * @param string $id
     * @return int|null
     */
    public static function fixed_mode(string $id): ?int {
        $modes = self::read('modes');
        $mode = is_array($modes) ? $modes[$id] ?? null : null;
        return in_array($mode, [0, 1, 2], true) ? $mode : null;
    }

    /**
     * Ids of the administrators that the file names.
     *
     * @return int[]
     */
    public static function pinned_admins(): array {
        return self::read_ids('pinned_admins');
    }

    /**
     * Ids of the people who may become an administrator for a short time.
     *
     * @return int[]
     */
    public static function elevatable(): array {
        return self::read_ids('elevatable');
    }

    /**
     * Reads a list of ids, written as an array or with commas.
     *
     * @param string $name
     * @return int[]
     */
    private static function read_ids(string $name): array {
        $list = self::read($name);
        return array_values(array_filter(array_map('intval', is_array($list) ? $list : explode(',', (string) $list))));
    }

    /**
     * Secrets that the proxy in front of the site adds to each request. Two of them allow a change without a gap.
     *
     * @return string[]
     */
    public static function origin_secrets(): array {
        return array_values(array_filter(
            (array) self::read('origin_secret'),
            static fn(mixed $secret): bool => is_string($secret) && strlen($secret) >= self::MIN_KEY_LENGTH
        ));
    }

    /**
     * Networks that may reach the server without the proxy, separated by commas.
     *
     * @return string
     */
    public static function origin_exempt(): string {
        return (string) self::read('origin_exempt');
    }

    /**
     * The signing key, if a usable one is set.
     *
     * @return string|null
     */
    public static function key(): ?string {
        foreach (self::key_sources() as $source) {
            $key = $source->read();
            if ($key !== null && strlen($key) >= self::MIN_KEY_LENGTH) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Places where the signing key can come from, the first usable one counts.
     *
     * @return key_source[]
     */
    private static function key_sources(): array {
        return [new config_line(self::read('key')), new key_file(self::read('key_file'))];
    }

    /**
     * Whether the file has a key that is too short to be used.
     *
     * @return bool
     */
    public static function has_unusable_key(): bool {
        $isset = array_filter(self::key_sources(), static fn(key_source $source): bool => $source->is_set());
        return $isset && self::key() === null;
    }
}
