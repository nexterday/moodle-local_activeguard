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

namespace local_activeguard\local\server;

use local_activeguard\local\findings;
use local_activeguard\local\severity;

/**
 * Asks the own web server for files that nobody should get. The security report of Moodle asks for others.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class web_scanner {
    /** @var string[] Files with secrets, and a text that only they contain. */
    private const FILES = [
        'config.php~' => '$CFG',
        'config.php.bak' => '$CFG',
        'config.php.old' => '$CFG',
        'config.php.save' => '$CFG',
        'config.php.txt' => '$CFG',
        '.config.php.swp' => 'b0VIM',
        '.env' => '=',
        '.git/config' => '[core]',
        '.svn/entries' => 'dir',
        'backup.sql' => 'CREATE TABLE',
        'dump.sql' => 'CREATE TABLE',
        'moodle.sql' => 'CREATE TABLE',
        'moodledata/' => 'filedir',
    ];

    /**
     * Asks for all files.
     *
     * @param \curl|null $curl for tests
     * @return int number of files that anybody can get
     */
    public static function scan(?\curl $curl = null): int {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $start = \core\di::get(\core\clock::class)->time();
        // The address is always the one of this site, which may be in a private network.
        $curl ??= new \curl(['ignoresecurity' => true]);
        $count = 0;
        foreach (self::FILES as $file => $sign) {
            $content = (string) $curl->get("$CFG->wwwroot/$file", [], [
                'CURLOPT_TIMEOUT' => 5, 'CURLOPT_CONNECTTIMEOUT' => 3, 'CURLOPT_FOLLOWLOCATION' => 0, 'CURLOPT_RANGE' => '0-65535',
            ]);
            if ($curl->get_errno()) {
                // Without an answer nothing is known, so older findings stay.
                return $count;
            }
            $status = (int) ($curl->get_info()['http_code'] ?? 0);
            if (in_array($status, [200, 206], true) && self::is_file($content, $sign)) {
                findings::add('web', 'webfile', "/$file", 0, '', severity::CRITICAL);
                $count++;
            }
        }
        findings::sweep('web', $start);
        return $count;
    }

    /**
     * Whether the answer is the file, and not a friendly page for a wrong address.
     *
     * @param string $content
     * @param string $sign
     * @return bool
     */
    private static function is_file(string $content, string $sign): bool {
        $ispage = $sign !== 'filedir' && stripos($content, '<html') !== false;
        return !$ispage && str_contains($content, $sign);
    }
}
