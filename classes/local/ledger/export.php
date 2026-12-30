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
 * Writes the log into a table for a spreadsheet.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export {
    /**
     * Sends the file. That somebody took it is recorded first.
     *
     * @param filter $filter
     */
    public static function send(filter $filter): void {
        global $USER;
        ledger::append('log_exported', severity::INFO, [], (int) $USER->id);
        \core\dataformat::download_data(
            'security-log-' . \core\di::get(\core\clock::class)->now()->format('Y-m-d'),
            'csv',
            self::columns(),
            self::lines($filter)
        );
    }

    /**
     * Names of the columns.
     *
     * @return string[]
     */
    public static function columns(): array {
        return array_map(
            static fn(string $key): string => get_string($key, 'local_activeguard'),
            ['number', 'when', 'severity', 'whathappened', 'details', 'actor', 'target', 'signature']
        );
    }

    /**
     * The lines of the file.
     *
     * @param filter $filter
     * @return \Generator
     */
    public static function lines(filter $filter): \Generator {
        $severities = severity::options();
        foreach (reader::all($filter) as [$row, $names]) {
            yield array_map([self::class, 'safe'], [
                (string) $row->seq,
                userdate($row->timecreated, '%Y-%m-%d %H:%M:%S'),
                $severities[$row->severity],
                get_string('event_' . $row->eventtype, 'local_activeguard'),
                $names->details($row),
                $names->actor($row),
                $row->targetid ? $names->person((int) $row->targetid) : '',
                (string) $row->rowhash,
            ]);
        }
    }

    /**
     * A name such as "=1+1" must not be calculated by the spreadsheet.
     *
     * @param string $text
     * @return string
     */
    private static function safe(string $text): string {
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }
}
