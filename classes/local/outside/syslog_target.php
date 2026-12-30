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

namespace local_activeguard\local\outside;

use local_activeguard\local\severity;

/**
 * Hands entries to the log service of the server, which can send them on.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syslog_target implements target {
    /**
     * Writes each entry as one line.
     *
     * @param \stdClass[] $rows
     */
    public function send(array $rows): void {
        $levels = [severity::INFO => LOG_INFO, severity::WARNING => LOG_WARNING, severity::CRITICAL => LOG_CRIT];
        openlog('activeguard', LOG_NDELAY, LOG_USER);
        foreach ($rows as $row) {
            if (!syslog($levels[(int) $row->severity] ?? LOG_INFO, formatter::cef($row))) {
                throw new \moodle_exception('outside_failed', 'local_activeguard', '', 'syslog');
            }
        }
        closelog();
    }
}
