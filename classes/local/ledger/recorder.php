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
 * Writes entries for events and controls. A fault in the log never stops what a person is doing.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class recorder {
    /**
     * Writes an entry, if recording is on.
     *
     * @param string $type
     * @param int $severity
     * @param array $payload
     * @param int $actorid
     * @param int $targetid
     */
    public static function write(string $type, int $severity, array $payload = [], int $actorid = 0, int $targetid = 0): void {
        if (server_config::is_bypassed() || !get_config('local_activeguard', 'recording')) {
            return;
        }
        self::write_always($type, $severity, $payload, $actorid, $targetid);
    }

    /**
     * Writes an entry also if recording is off. Only for the end of the recording itself.
     *
     * @param string $type
     * @param int $severity
     * @param array $payload
     * @param int $actorid
     * @param int $targetid
     */
    public static function write_always(
        string $type,
        int $severity,
        array $payload = [],
        int $actorid = 0,
        int $targetid = 0
    ): void {
        if (server_config::is_bypassed()) {
            return;
        }
        try {
            ledger::append($type, $severity, $payload, $actorid, $targetid);
        } catch (\Throwable $e) {
            debugging('local_activeguard could not record an event: ' . $e->getMessage(), DEBUG_NORMAL);
        }
    }

    /**
     * Writes an entry, but the same one only once in a while. For things that can happen on every request.
     *
     * @param string $key what is the same
     * @param int $seconds
     * @param string $type
     * @param int $severity
     * @param array $payload
     * @param int $actorid
     * @param int $targetid
     * @return bool whether it was written
     */
    public static function write_once(
        string $key,
        int $seconds,
        string $type,
        int $severity,
        array $payload = [],
        int $actorid = 0,
        int $targetid = 0
    ): bool {
        $cache = \cache::make('local_activeguard', 'once');
        $now = \core\di::get(\core\clock::class)->time();
        $hash = sha1($type . '/' . $key);
        if ((int) $cache->get($hash) > $now) {
            return false;
        }
        $cache->set($hash, $now + $seconds);
        self::write($type, $severity, $payload, $actorid, $targetid);
        return true;
    }
}
