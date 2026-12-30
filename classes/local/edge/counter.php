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

namespace local_activeguard\local\edge;

/**
 * Counts something for a short time, in the cache of the site.
 *
 * The cache does not count exactly when requests arrive at the same moment, and starts again when it is purged. That is
 * good enough for limits that only have to stop a flood.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class counter {
    /**
     * Adds to a counter.
     *
     * @param string $key
     * @param int $seconds after which it starts again
     * @param int $amount
     * @return int[] the new number, and the seconds until it starts again
     */
    public static function add(string $key, int $seconds, int $amount = 1): array {
        $cache = \cache::make('local_activeguard', 'counters');
        $now = \core\di::get(\core\clock::class)->time();
        $hash = sha1($key);
        $stored = $cache->get($hash);
        if (!is_array($stored) || $stored[0] <= $now || $stored[0] > $now + $seconds) {
            $stored = [$now + $seconds, 0];
        }
        $stored[1] += $amount;
        $cache->set($hash, $stored);
        return [$stored[1], $stored[0] - $now];
    }
}
