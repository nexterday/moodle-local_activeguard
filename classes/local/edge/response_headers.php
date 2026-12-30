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

use local_activeguard\local\control\policy;

/**
 * Adds headers that switch on protection in the browser.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class response_headers {
    /** @var int Half a year, the least that browsers and checking tools take seriously. */
    private const HSTS_SECONDS = 15552000;

    /**
     * Sends the headers. Moodle can still replace them later.
     */
    public static function run(): void {
        if (CLI_SCRIPT || headers_sent()) {
            return;
        }
        foreach (self::all() as $name => $value) {
            header("$name: $value");
        }
    }

    /**
     * The headers for the present modes.
     *
     * @return string[] values by name
     */
    public static function all(): array {
        global $CFG;
        $headers = [];
        if (policy::enforces('headers')) {
            $headers = [
                'X-Content-Type-Options' => 'nosniff',
                // Windows of a sign-in service and LTI tools keep working with this value.
                'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
                // Camera and microphone stay out of it, because recordings and video lessons need them.
                'Permissions-Policy' => 'browsing-topics=(), hid=(), serial=(), usb=()',
            ];
            if (empty($CFG->referrerpolicy) || $CFG->referrerpolicy === 'default') {
                $headers['Referrer-Policy'] = 'strict-origin-when-cross-origin';
            }
        }
        if (policy::enforces('hsts') && str_starts_with($CFG->wwwroot, 'https://')) {
            $headers['Strict-Transport-Security'] = 'max-age=' . self::HSTS_SECONDS;
        }
        return $headers;
    }
}
