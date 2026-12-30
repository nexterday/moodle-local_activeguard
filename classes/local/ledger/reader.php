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

use local_activeguard\local\severity;

/**
 * Reads the log for people. It never loads more than it shows, however long the log is.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reader {
    /** @var int Lines on one page. */
    public const PAGE = 50;

    /** @var int Entries read for one page at most, because many can share a line. */
    private const MAX_READ = 2000;

    /** @var int Entries read at once. */
    private const BATCH = 250;

    /**
     * Reads the next page, the newest entries first.
     *
     * @param filter $filter
     * @param int $before only entries with a smaller id, 0 to start with the newest
     * @return array lines, and the id where the next page starts (0 at the end)
     */
    public static function page(filter $filter, int $before = 0): array {
        $lines = [];
        $read = 0;
        while ($read < self::MAX_READ) {
            $rows = self::rows($filter, $before, self::BATCH);
            foreach ($rows as $row) {
                $key = $filter->is_grouped() ? self::group_key($row) : (string) $row->id;
                if (!isset($lines[$key]) && count($lines) === self::PAGE) {
                    return [array_values($lines), $before];
                }
                $lines[$key] ??= (object) ['row' => $row, 'count' => 0, 'targets' => []];
                $lines[$key]->count++;
                $lines[$key]->targets[(int) $row->targetid] = true;
                $before = (int) $row->id;
                $read++;
            }
            if (count($rows) < self::BATCH) {
                return [array_values($lines), 0];
            }
        }
        return [array_values($lines), $before];
    }

    /**
     * All entries one after the other, for a file.
     *
     * @param filter $filter
     * @return \Generator
     */
    public static function all(filter $filter): \Generator {
        $before = 0;
        do {
            $rows = self::rows($filter, $before, self::BATCH);
            $names = new names($rows);
            foreach ($rows as $row) {
                $before = (int) $row->id;
                yield [$row, $names];
            }
        } while (count($rows) === self::BATCH);
    }

    /**
     * Reads some entries.
     *
     * @param filter $filter
     * @param int $before
     * @param int $limit
     * @return \stdClass[]
     */
    private static function rows(filter $filter, int $before, int $limit): array {
        global $DB;
        [$where, $params] = $filter->sql();
        if ($before) {
            $where .= ' AND id < :before';
            $params['before'] = $before;
        }
        return $DB->get_records_select(ledger::TABLE, $where, $params, 'id DESC', '*', 0, $limit);
    }

    /**
     * Entries with the same key share a line: same person, same kind, same hour.
     *
     * @param \stdClass $row
     * @return string
     */
    private static function group_key(\stdClass $row): string {
        return implode('/', [
            $row->eventtype, $row->severity, $row->actorid, $row->erased, intdiv((int) $row->timecreated, HOURSECS),
        ]);
    }

    /**
     * Number of entries of each severity since a time.
     *
     * @param int $since
     * @return int[]
     */
    public static function count_since(int $since): array {
        global $DB;
        $sql = 'SELECT severity, COUNT(1) FROM {' . ledger::TABLE . '} WHERE timecreated >= ? GROUP BY severity';
        $found = $DB->get_records_sql_menu($sql, [$since]);
        return array_map(
            static fn(int $severity): int => (int) ($found[$severity] ?? 0),
            [severity::INFO, severity::WARNING, severity::CRITICAL]
        );
    }

    /**
     * Number of entries of each severity on each of the last days.
     *
     * @param int $days
     * @return array[] by the start of the day
     */
    public static function count_by_day(int $days): array {
        global $DB;
        $timezone = \core_date::get_server_timezone_object();
        $today = \core\di::get(\core\clock::class)->now()->setTimezone($timezone)->setTime(0, 0);
        $starts = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $starts[] = $today->modify("-$i days")->getTimestamp();
        }
        $first = $starts[0];
        // Hours instead of days, because a day has 23 or 25 of them when the clock is changed.
        $hour = "FLOOR((timecreated - $first) / 3600)";
        $rows = $DB->get_recordset_sql(
            "SELECT severity, $hour AS hournumber, COUNT(1) AS entries
               FROM {" . ledger::TABLE . "}
              WHERE timecreated >= ?
           GROUP BY severity, $hour",
            [$first]
        );
        $result = array_fill_keys($starts, [0, 0, 0]);
        foreach ($rows as $row) {
            $time = $first + (int) $row->hournumber * HOURSECS;
            $day = max(array_filter($starts, static fn(int $start): bool => $start <= $time));
            $result[$day][(int) $row->severity] += (int) $row->entries;
        }
        $rows->close();
        return $result;
    }
}
