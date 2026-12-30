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

    /** @var string[] Checks that open pages of the site itself. If that hangs, only the task has to wait for it. */
    private const SLOW = ['core_publicpaths'];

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
            new checks\pinnedadmins(),
            new checks\accounts(),
            new checks\dormant(),
            new checks\categorymanagers(),
            new checks\decoycheck(),
            new checks\outside(),
            new checks\openfindings(),
            new checks\oldpasswords(),
            new checks\scripts(),
            new checks\mfa(),
            new checks\bruteforce(),
            new checks\privatenetwork(),
            new checks\csp(),
            new checks\registration(),
        ];
    }

    /**
     * Runs all security checks of the site, the most urgent first. Of the slow ones it takes the last result.
     *
     * @return array[] each with level, name, summary and url
     */
    public static function run(): array {
        $stored = json_decode((string) get_config('local_activeguard', 'slowchecks'), true) ?: [];
        $rows = [];
        foreach (\core\check\manager::get_security_checks() as $check) {
            $ref = $check->get_ref();
            if (!in_array($ref, self::SLOW, true)) {
                $rows[] = self::run_one($check);
                continue;
            }
            $row = $stored[$ref] ?? ['level' => 'info', 'summary' => get_string('checklater', 'local_activeguard'), 'url' => null];
            $rows[] = ['name' => $check->get_name()] + $row;
        }
        $order = ['act' => 0, 'look' => 1, 'info' => 2, 'fine' => 3];
        usort($rows, static fn(array $a, array $b): int => $order[$a['level']] <=> $order[$b['level']]);
        return $rows;
    }

    /**
     * Runs the slow checks and stores their results.
     */
    public static function run_slow(): void {
        $results = [];
        foreach (\core\check\manager::get_security_checks() as $check) {
            if (in_array($check->get_ref(), self::SLOW, true)) {
                $results[$check->get_ref()] = self::run_one($check);
            }
        }
        set_config('slowchecks', json_encode($results), 'local_activeguard');
    }

    /**
     * Runs one check. A fault in the check of another plugin must not stop the page.
     *
     * @param check $check
     * @return array
     */
    private static function run_one(check $check): array {
        global $CFG;
        // Some checks of Moodle use it without loading it.
        require_once($CFG->libdir . '/filelib.php');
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
