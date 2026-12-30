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

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Keeps foreign code away from the page where people type their password.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class login_page {
    /** @var string[] Settings of Moodle with HTML for each page. */
    private const SETTINGS = ['additionalhtmlhead', 'additionalhtmltopofbody', 'additionalhtmlfooter'];

    /** @var string A script with an address. */
    private const SCRIPT = '#<script\b[^>]{0,2000}\bsrc\s{0,3}=\s{0,3}["\']?((?:https?:)?//[^"\'\s>]{1,1000})'
        . '[^>]{0,2000}>(?:\s{0,100}</script>)?#i';

    /** @var string[] What the browser can report. */
    public const CHANGES = ['script', 'form', 'target'];

    /**
     * On pages for the login, leaves out scripts of other servers that could change without anybody noticing.
     */
    public static function run(): void {
        global $CFG, $SCRIPT;
        if (!str_starts_with((string) $SCRIPT, '/login/') || !policy::enforces('loginpage')) {
            return;
        }
        foreach (self::SETTINGS as $name) {
            $CFG->$name = preg_replace_callback(
                self::SCRIPT,
                static fn(array $match): string => self::is_safe($match[0], $match[1]) ? $match[0] : '',
                $CFG->$name ?? ''
            );
        }
    }

    /**
     * Servers of scripts in the settings that have no checksum.
     *
     * @return string[]
     */
    public static function unsafe_hosts(): array {
        global $CFG;
        $hosts = [];
        foreach (self::SETTINGS as $name) {
            preg_match_all(self::SCRIPT, $CFG->$name ?? '', $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (!self::is_safe($match[0], $match[1])) {
                    $hosts[] = parse_url(preg_replace('#^//#', 'https://', $match[1]), PHP_URL_HOST) ?: $match[1];
                }
            }
        }
        return array_values(array_unique($hosts));
    }

    /**
     * Whether a script comes from this site, or has a checksum.
     *
     * @param string $tag
     * @param string $url
     * @return bool
     */
    private static function is_safe(string $tag, string $url): bool {
        global $CFG;
        $url = preg_replace('#^//#', parse_url($CFG->wwwroot, PHP_URL_SCHEME) . '://', $url);
        return str_starts_with($url, $CFG->wwwroot . '/') || preg_match('/\bintegrity\s*=\s*["\']?sha(?:256|384|512)-/i', $tag);
    }

    /**
     * Adds the script that watches the page.
     *
     * @param \moodle_page $page
     */
    public static function watch(\moodle_page $page): void {
        $mode = policy::mode('loginpage');
        if ($mode !== policy::OFF && $page->pagetype === 'login-index') {
            $page->requires->js_call_amd('local_activeguard/login_guard', 'init', [$mode === policy::ENFORCE]);
        }
    }

    /**
     * Records what the browser of somebody has seen. The report has no login, so it is only a hint.
     *
     * @param string $change
     * @param string $host
     */
    public static function report(string $change, string $host): void {
        $host = \core_text::substr(clean_param($host, PARAM_HOST) ?: '?', 0, 100);
        recorder::write_once("$change/$host", HOURSECS, 'login_page_changed', severity::WARNING, [
            'change' => $change, 'host' => $host,
        ]);
    }
}
