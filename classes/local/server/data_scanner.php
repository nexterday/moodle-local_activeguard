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
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Looks for files with code in the data folder of the site.
 *
 * Moodle itself keeps such files in its caches and language packs. Those folders are not looked at.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class data_scanner {
    /** @var string[] Folders where Moodle keeps files with code, or a very large number of small ones. */
    private const SKIPPED = ['cache', 'filedir', 'lang', 'localcache', 'models', 'muc', 'secret', 'sessions', self::QUARANTINE];

    /** @var string Folder for files that somebody has moved away. */
    private const QUARANTINE = 'activeguard_quarantine';

    /** @var int Parts of the pool of files that are looked at in one run, of 256. */
    private const PARTS = 16;

    /** @var int Seconds after which a file is no longer part of an installation or a backup that is running. */
    private const MIN_AGE = 3600;

    /**
     * Looks at the folder.
     *
     * @return int number of files
     */
    public static function scan(): int {
        global $CFG, $DB;
        $now = \core\di::get(\core\clock::class)->time();
        $count = 0;
        foreach (new \FilesystemIterator($CFG->dataroot, \FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isLink() || in_array($entry->getFilename(), self::SKIPPED, true)) {
                continue;
            }
            $count += $entry->isDir() ? self::scan_folder($entry->getPathname()) : self::check($entry);
        }
        $count += self::scan_pool((int) floor($now / DAYSECS));
        // The pool takes several days, so each older finding is looked up instead.
        foreach (self::others($now) as $id => $place) {
            if (!self::locate($place)) {
                $DB->set_field(findings::TABLE, 'state', findings::GONE, ['id' => $id]);
            }
        }
        return $count;
    }

    /**
     * Findings that this run has not seen again.
     *
     * @param int $now
     * @return string[] places by id
     */
    private static function others(int $now): array {
        global $DB;
        return $DB->get_records_select_menu(
            findings::TABLE,
            'scanner = :scanner AND state <> :gone AND timeseen < :now',
            ['scanner' => 'files', 'gone' => findings::GONE, 'now' => $now],
            '',
            'id, place'
        );
    }

    /**
     * Looks at a folder with all its folders.
     *
     * @param string $folder
     * @return int number of files
     */
    private static function scan_folder(string $folder): int {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY,
            \RecursiveIteratorIterator::CATCH_GET_CHILD
        );
        $count = 0;
        foreach ($files as $file) {
            $count += self::check($file);
        }
        return $count;
    }

    /**
     * Looks at a part of the pool of files. Moodle names each file there after its content, so another name is foreign.
     *
     * @param int $day
     * @return int number of files
     */
    private static function scan_pool(int $day): int {
        global $CFG;
        $pool = ($CFG->filedir ?? $CFG->dataroot . '/filedir');
        $count = 0;
        for ($i = 0; $i < self::PARTS; $i++) {
            $folder = $pool . '/' . sprintf('%02x', ($day * self::PARTS + $i) % 256);
            if (is_dir($folder) && str_starts_with($folder, $CFG->dataroot)) {
                $count += self::scan_folder($folder);
            }
        }
        return $count;
    }

    /**
     * Looks at one file.
     *
     * @param \SplFileInfo $file
     * @return int 1 if it is a finding
     */
    private static function check(\SplFileInfo $file): int {
        global $CFG;
        $now = \core\di::get(\core\clock::class)->time();
        if (!preg_match(code_patterns::EXECUTABLE, $file->getFilename()) || $file->isLink() || !$file->isFile()) {
            return 0;
        }
        if ($file->getMTime() > $now - self::MIN_AGE && $file->getMTime() <= $now) {
            return 0;
        }
        $place = ltrim(substr($file->getPathname(), strlen($CFG->dataroot)), '/\\');
        findings::add('files', 'datacode', $place, 0, '', severity::CRITICAL);
        return 1;
    }

    /**
     * Finds the file of a finding. The place comes from the database, so it is checked again.
     *
     * @param string $place
     * @return string|null full path, null if there is no such file that may be moved
     */
    public static function locate(string $place): ?string {
        global $CFG;
        $root = realpath($CFG->dataroot);
        $path = realpath("$root/$place");
        if (!$path || !is_file($path) || $path !== $root . DIRECTORY_SEPARATOR . $place) {
            return null;
        }
        $first = explode(DIRECTORY_SEPARATOR, $place)[0];
        $isallowed = $first === 'filedir' || !in_array($first, self::SKIPPED, true);
        return $isallowed && preg_match(code_patterns::EXECUTABLE, $path) ? $path : null;
    }

    /**
     * Moves the file of a finding to a folder where nothing runs it. Its content stays for an examination.
     *
     * @param string $place
     * @return bool whether it was moved
     */
    public static function quarantine(string $place): bool {
        global $CFG, $DB, $USER;
        $path = self::locate($place);
        if (!$path) {
            return false;
        }
        $hash = hash_file('sha256', $path);
        $folder = make_writable_directory($CFG->dataroot . '/' . self::QUARANTINE);
        $target = "$folder/$hash.txt";
        if (!rename($path, $target)) {
            return false;
        }
        chmod($target, 0600);
        recorder::write('file_moved', severity::WARNING, ['place' => $place, 'file' => "$hash.txt"], (int) $USER->id);
        $DB->set_field(findings::TABLE, 'state', findings::GONE, ['scanner' => 'files', 'place' => $place]);
        return true;
    }
}
