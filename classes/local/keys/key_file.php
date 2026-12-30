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

namespace local_activeguard\local\keys;

/**
 * The key stands in a file that config.php names, for example one that a service for secrets writes on the server.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class key_file implements key_source {
    /** @var string[] Keys already read in this request, by path. */
    private static array $read = [];

    /**
     * Takes the path of the file.
     *
     * @param mixed $path
     */
    public function __construct(
        /** @var mixed Path, null without the line. */
        private readonly mixed $path
    ) {
    }

    /**
     * Whether config.php names a file.
     *
     * @return bool
     */
    public function is_set(): bool {
        return $this->path !== null;
    }

    /**
     * Reads the key. A file inside of the web folder could be downloaded, so it does not count.
     *
     * @return string|null
     */
    public function read(): ?string {
        global $CFG;
        $path = is_string($this->path) ? realpath($this->path) : false;
        $root = realpath($CFG->dirroot);
        if (!$path || !is_file($path) || !is_readable($path) || str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return self::$read[$path] ??= trim((string) file_get_contents($path, false, null, 0, 4096));
    }
}
