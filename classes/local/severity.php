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

/**
 * How urgent an entry of the security log is.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class severity {
    /** @var int Good to know. */
    public const INFO = 0;

    /** @var int Somebody should look at it. */
    public const WARNING = 1;

    /** @var int Look at it now. */
    public const CRITICAL = 2;

    /**
     * All values with their names.
     *
     * @return string[]
     */
    public static function options(): array {
        return [
            self::INFO => get_string('severity_0', 'local_activeguard'),
            self::WARNING => get_string('severity_1', 'local_activeguard'),
            self::CRITICAL => get_string('severity_2', 'local_activeguard'),
        ];
    }
}
