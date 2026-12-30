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

namespace local_activeguard\local\ledger;

use local_activeguard\task\check_ledger;

/**
 * Result of the last check of the log, with a signature.
 *
 * Whoever cuts off the end of the log would otherwise only have to change this result too.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class last_check {
    /** @var string Name of the setting. */
    private const SETTING = 'lastcheck';

    /**
     * Reads the result.
     *
     * @return \stdClass|null null if there is none, or if it was not written by the plugin
     */
    public static function read(): ?\stdClass {
        $stored = json_decode((string) get_config('local_activeguard', self::SETTING));
        if (!isset($stored->signature, $stored->result) || !is_string($stored->result)) {
            return null;
        }
        foreach (keyring::all() as $key) {
            if (hash_equals(self::sign($stored->result, $key), (string) $stored->signature)) {
                return json_decode($stored->result);
            }
        }
        return null;
    }

    /**
     * Stores a result.
     *
     * @param array $result
     */
    public static function store(array $result): void {
        $text = json_encode($result, JSON_THROW_ON_ERROR);
        $value = json_encode(['result' => $text, 'signature' => self::sign($text, keyring::current())]);
        set_config(self::SETTING, $value, 'local_activeguard');
    }

    /**
     * Forgets the result, because a new log begins.
     */
    public static function forget(): void {
        unset_config(self::SETTING, 'local_activeguard');
    }

    /**
     * Whether somebody has changed or removed the result.
     *
     * A result that is missing counts only if the task has run before: cron can start days after the installation.
     *
     * @return bool
     */
    public static function is_suspicious(): bool {
        global $DB;
        if (self::read()) {
            return false;
        }
        if ((string) get_config('local_activeguard', self::SETTING) !== '') {
            return true;
        }
        $task = \core\task\manager::get_scheduled_task(check_ledger::class);
        if (!$task || !$task->get_last_run_time()) {
            return false;
        }
        $before = \core\di::get(\core\clock::class)->time() - 2 * DAYSECS;
        return $DB->record_exists_select(ledger::TABLE, 'seq IS NOT NULL AND timecreated < ?', [$before]);
    }

    /**
     * Signs a result.
     *
     * @param string $text
     * @param string $key
     * @return string
     */
    private static function sign(string $text, string $key): string {
        return hash_hmac('sha256', 'lastcheck' . $text, $key);
    }
}
