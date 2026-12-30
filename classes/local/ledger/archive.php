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

use local_activeguard\local\portions;

/**
 * Moves the whole log into a file and starts a new one. The way out after the log was found to be changed.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class archive {
    /**
     * Writes all entries into a new file, reads them back, and only then removes them from the database.
     *
     * @param string $file full path outside of the web folder
     * @return int how many entries were moved
     */
    public static function restart(string $file): int {
        self::check_path($file);
        $problems = count((new verifier())->run()->problems);
        $count = 0;
        ledger::restart(static function () use ($file, $problems, &$count): array {
            $count = self::write($file);
            return ['count' => $count, 'problems' => $problems, 'file' => hash_file('sha256', $file)];
        });
        unset_config('lastcheck', 'local_activeguard');
        return $count;
    }

    /**
     * Refuses paths that would end in the web folder, or that exist already.
     *
     * @param string $file
     */
    public static function check_path(string $file): void {
        global $CFG;
        $folder = realpath(dirname($file));
        $isfull = str_starts_with($file, '/') || preg_match('/^[a-z]:[\\\\\/]/i', $file);
        if (!$isfull || $folder === false || str_starts_with($folder . '/', realpath($CFG->dirroot) . '/')) {
            throw new \moodle_exception('error_path', 'local_activeguard');
        }
        if (file_exists($file)) {
            throw new \moodle_exception('error_exists', 'local_activeguard');
        }
    }

    /**
     * Writes one line of JSON for each entry.
     *
     * @param string $file
     * @param string $where condition, empty for all entries
     * @param array $params
     * @return int
     */
    public static function write(string $file, string $where = '', array $params = []): int {
        $umask = umask(0077);
        $handle = fopen($file, 'x');
        umask($umask);
        $count = 0;
        $written = $handle !== false;
        $rows = portions::read(ledger::TABLE, $where, $params);
        foreach ($rows as $row) {
            $written = $written && fwrite($handle, json_encode($row, JSON_INVALID_UTF8_SUBSTITUTE) . "\n") !== false;
            $count++;
        }
        $written = $written && fflush($handle) && fsync($handle) && fclose($handle);
        if (!$written || self::count_lines($file) !== $count) {
            throw new \moodle_exception('error_write', 'local_activeguard');
        }
        return $count;
    }

    /**
     * Reads the file again.
     *
     * @param string $file
     * @return int number of complete lines
     */
    private static function count_lines(string $file): int {
        $count = 0;
        $handle = fopen($file, 'r');
        while (($line = fgets($handle)) !== false) {
            $count += json_decode($line) === null ? 0 : 1;
        }
        fclose($handle);
        return $count;
    }
}
