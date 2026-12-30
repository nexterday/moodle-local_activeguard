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

use core\check\check;
use core\check\result;
use local_activeguard\check as checks;

/**
 * Collects the checks for the health page.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class health {
    /** @var string[] What the page calls each result of Moodle: act, look, info or fine. */
    private const LEVELS = [
        result::CRITICAL => 'act',
        result::ERROR => 'act',
        result::WARNING => 'look',
        result::UNKNOWN => 'look',
        result::INFO => 'info',
        result::NA => 'info',
        result::OK => 'fine',
    ];

    /**
     * The checks of this plugin.
     *
     * @return check[]
     */
    public static function own_checks(): array {
        return [
            new checks\ledger(),
            new checks\signingkey(),
            new checks\bypass(),
            new checks\admins(),
            new checks\mfa(),
            new checks\bruteforce(),
            new checks\privatenetwork(),
            new checks\csp(),
            new checks\registration(),
        ];
    }

    /**
     * Runs all security checks of the site, the most urgent first.
     *
     * @return array[] each with level, name, summary, details, url and linktext
     */
    public static function run(): array {
        $rows = [];
        foreach (\core\check\manager::get_security_checks() as $check) {
            $rows[] = self::run_one($check);
        }
        $order = ['act' => 0, 'look' => 1, 'info' => 2, 'fine' => 3];
        usort($rows, static fn(array $a, array $b): int => $order[$a['level']] <=> $order[$b['level']]);
        return $rows;
    }

    /**
     * Runs one check. A fault in the check of another plugin must not stop the page.
     *
     * @param check $check
     * @return array
     */
    private static function run_one(check $check): array {
        try {
            $result = $check->get_result();
            $level = self::LEVELS[$result->get_status()] ?? 'look';
            $summary = $result->get_summary();
        } catch (\Throwable $e) {
            debugging('Check ' . $check->get_ref() . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            $level = 'look';
            $summary = get_string('checkfailed', 'local_activeguard');
        }
        $link = $check->get_action_link();
        return [
            'level' => $level,
            'name' => $check->get_name(),
            'summary' => clean_text($summary),
            'url' => $link ? $link->url->out(false) : null,
        ];
    }
}
