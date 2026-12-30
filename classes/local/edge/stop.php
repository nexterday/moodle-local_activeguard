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

namespace local_activeguard\local\edge;

/**
 * Ends a request.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stop {
    /**
     * Answers with a short text and ends the request.
     *
     * Themes and languages are not used, because this can run before the page exists.
     *
     * @param string $text plain text
     * @param int $status
     * @param int $retryafter seconds, 0 to leave it out
     */
    public static function request(string $text, int $status = 403, int $retryafter = 0): never {
        if (PHPUNIT_TEST) {
            throw new \moodle_exception('stopped', 'local_activeguard', '', $status, $text);
        }
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($retryafter) {
            header('Retry-After: ' . $retryafter);
        }
        if (AJAX_SCRIPT || WS_SERVER) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $text, 'errorcode' => 'stopped', 'exception' => 'moodle_exception', 'message' => $text]);
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo $text;
        }
        die;
    }
}
