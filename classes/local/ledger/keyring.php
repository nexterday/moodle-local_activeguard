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

namespace local_activeguard\local\ledger;

use local_activeguard\local\server_config;

/**
 * The keys that sign the security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class keyring {
    /** @var string Name of the setting with the stored key. */
    private const SETTING = 'storedkey';

    /**
     * The key for new entries. A key in config.php goes before the stored one.
     *
     * @return string
     */
    public static function current(): string {
        return server_config::key() ?? self::ensure_stored_key();
    }

    /**
     * Name of a key, safe to store beside what it signed.
     *
     * @param string $key
     * @return string
     */
    public static function id(string $key): string {
        return substr(hash_hmac('sha256', 'local_activeguard key id', $key), 0, 16);
    }

    /**
     * All keys that can be checked, by their id.
     *
     * @return string[]
     */
    public static function all(): array {
        $keys = [];
        try {
            $stored = self::stored_key();
        } catch (\moodle_exception $e) {
            // The key file of the site is gone or was replaced. The key in config.php still works.
            $stored = null;
        }
        foreach ([$stored, server_config::key()] as $key) {
            if ($key !== null) {
                $keys[self::id($key)] = $key;
            }
        }
        return $keys;
    }

    /**
     * Returns the stored key and creates it once if there is none.
     *
     * It is encrypted with the key file of the site, so reading the database alone does not reveal it.
     *
     * @return string
     */
    public static function ensure_stored_key(): string {
        $key = self::stored_key();
        if ($key !== null) {
            return $key;
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_activeguard')->get_lock('storedkey', 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            // Somebody else may have created it while this request was waiting.
            \cache_helper::invalidate_by_definition('core', 'config', [], 'local_activeguard');
            $key = self::stored_key();
            if ($key === null) {
                $key = bin2hex(random_bytes(32));
                set_config(self::SETTING, \core\encryption::encrypt($key), 'local_activeguard');
            }
            return $key;
        } finally {
            $lock->release();
        }
    }

    /**
     * Reads the stored key.
     *
     * @return string|null
     */
    private static function stored_key(): ?string {
        $stored = get_config('local_activeguard', self::SETTING);
        return $stored ? \core\encryption::decrypt($stored) : null;
    }
}
