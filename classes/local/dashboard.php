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

use local_activeguard\local\ledger\reader;
use local_activeguard\local\privilege\elevation;

/**
 * Figures and checks for the dashboard. They are kept for a few minutes, so that a large site is not counted at every visit.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard {
    /** @var int Seconds after which something is worked out again. */
    private const MAX_AGE = 300;

    /** @var int Days in the chart. */
    public const CHART_DAYS = 30;

    /**
     * Results of all checks.
     *
     * @return \stdClass time and data
     */
    public static function checks(): \stdClass {
        // The texts of the results are stored too, so each language has its own.
        return self::remember('checks_' . current_language(), static fn(): array => health::run());
    }

    /**
     * Figures that everybody with access to the page may see.
     *
     * @return \stdClass time and data
     */
    public static function site(): \stdClass {
        return self::remember('site', static function (): array {
            global $DB;
            $now = \core\di::get(\core\clock::class)->time();
            $valid = 'validuntil IS NULL OR validuntil = 0 OR validuntil > ?';
            return [
                'admins' => count(array_filter(explode(',', get_config('core', 'siteadmins')))),
                'elevated' => elevation::count_running(),
                'findings' => findings::count_open(),
                'tokens' => $DB->count_records_select('external_tokens', $valid, [$now]),
            ];
        });
    }

    /**
     * Figures from the log.
     *
     * @return \stdClass time and data
     */
    public static function log(): \stdClass {
        return self::remember('log', static function (): array {
            $now = \core\di::get(\core\clock::class)->time();
            return [
                'day' => reader::count_since($now - DAYSECS),
                'week' => reader::count_since($now - 7 * DAYSECS),
                'chart' => reader::count_by_day(self::CHART_DAYS),
            ];
        });
    }

    /**
     * Forgets everything, so that the next visit shows the present state.
     */
    public static function refresh(): void {
        \cache::make('local_activeguard', 'dashboard')->purge();
    }

    /**
     * Returns what is stored, or works it out if it is too old.
     *
     * @param string $key
     * @param callable $work
     * @return \stdClass
     */
    private static function remember(string $key, callable $work): \stdClass {
        $cache = \cache::make('local_activeguard', 'dashboard');
        $now = \core\di::get(\core\clock::class)->time();
        $stored = $cache->get($key);
        if (!$stored || $stored['time'] < $now - self::MAX_AGE || $stored['time'] > $now) {
            $stored = ['time' => $now, 'data' => $work()];
            $cache->set($key, $stored);
        }
        return (object) $stored;
    }
}
