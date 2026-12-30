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

namespace local_activeguard\local\content;

use local_activeguard\local\findings;

/**
 * Looks into SCORM and H5P packages for code that sends data to other servers.
 *
 * It sees addresses that stand in the code. An address that is put together while the package runs stays unseen.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class package_scanner {
    /** @var string[] Where packages are, by activity: component and area of the files. */
    private const AREAS = [
        'scorm' => ['mod_scorm', 'package'],
        'h5pactivity' => ['mod_h5pactivity', 'package'],
    ];

    /** @var int The largest file in a package that is looked at. */
    private const MAX_FILE = 5000000;

    /** @var int The most findings of one activity. */
    private const MAX_FINDINGS = 10;

    /** @var int The most code of one package that is looked at. */
    private const MAX_ALL = 100000000;

    /** @var string[] Calls with an address of another server. The first group is the server. */
    private const PATTERNS = [
        '/\b(?:fetch|sendBeacon|WebSocket|EventSource|importScripts)\s{0,5}\(\s{0,5}["\'\x60]'
            . '(?:https?:|wss?:)?\/\/([a-z0-9.-]{4,100})/i',
        '/\.open\s{0,5}\(\s{0,5}["\']\w{3,8}["\']\s{0,5},\s{0,5}["\'\x60](?:https?:)?\/\/([a-z0-9.-]{4,100})/i',
        '/<(?:script|iframe)\b[^>]{0,500}\bsrc\s{0,3}=\s{0,3}["\']?(?:https?:)?\/\/([a-z0-9.-]{4,100})/i',
        '/<form\b[^>]{0,500}\baction\s{0,3}=\s{0,3}["\']?(?:https?:)?\/\/([a-z0-9.-]{4,100})/i',
    ];

    /**
     * Whether an activity has packages.
     *
     * @param string $module
     * @return bool
     */
    public static function knows(string $module): bool {
        return isset(self::AREAS[$module]);
    }

    /**
     * Looks at the packages of an activity.
     *
     * @param string $module
     * @param int $contextid
     * @return int number of other servers
     */
    public static function scan_module(string $module, int $contextid): int {
        [$component, $area] = self::AREAS[$module];
        $start = \core\di::get(\core\clock::class)->time();
        $count = 0;
        foreach (get_file_storage()->get_area_files($contextid, $component, $area, false, 'id', false) as $file) {
            $path = $file->copy_content_to_temp('activeguard');
            if (!$path) {
                continue;
            }
            $place = "$module/$contextid/" . $file->get_filename();
            foreach (self::scan_archive($path) as $host) {
                if (++$count > self::MAX_FINDINGS) {
                    findings::add('packages', 'toomany', $place, $contextid);
                    break;
                }
                findings::add('packages', 'package', "$place: $host", $contextid, $host);
            }
            unlink($path);
        }
        if (!$count) {
            findings::sweep('packages', $start + 1, "$module/$contextid/");
        }
        return $count;
    }

    /**
     * Finds the servers that the code in an archive talks to.
     *
     * @param string $path
     * @return string[] names of servers
     */
    public static function scan_archive(string $path): array {
        $archive = new \ZipArchive();
        if ($archive->open($path, \ZipArchive::RDONLY) !== true) {
            return [];
        }
        $hosts = [];
        $all = 0;
        for ($i = 0; $i < $archive->numFiles && $all < self::MAX_ALL; $i++) {
            $entry = $archive->statIndex($i);
            if (!$entry || $entry['size'] > self::MAX_FILE || !preg_match('/\.(?:js|mjs|html?|xhtml)$/i', $entry['name'])) {
                continue;
            }
            $all += $entry['size'];
            $hosts += self::scan_code((string) $archive->getFromIndex($i));
        }
        $archive->close();
        return array_keys($hosts);
    }

    /**
     * Finds the servers in a piece of code.
     *
     * @param string $code
     * @return bool[] by name of the server
     */
    private static function scan_code(string $code): array {
        global $CFG;
        $hosts = [];
        foreach (self::PATTERNS as $pattern) {
            preg_match_all($pattern, $code, $matches);
            foreach ($matches[1] as $host) {
                $hosts[strtolower(rtrim($host, '.-'))] = true;
            }
        }
        unset($hosts[parse_url($CFG->wwwroot, PHP_URL_HOST)], $hosts['localhost']);
        return $hosts;
    }
}
