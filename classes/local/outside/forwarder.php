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

use local_activeguard\local\ledger\ledger;
use local_activeguard\local\severity;

/**
 * Sends new entries of the log to a place outside, in their order and without a gap.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class forwarder {
    /** @var int Entries in one message. */
    private const BATCH = 200;

    /** @var int Messages in one run. */
    private const RUNS = 10;

    /**
     * Ways to send.
     *
     * @return string[]
     */
    public static function formats(): array {
        $formats = [];
        foreach (['off', 'json', 'cef', 'chat', 'syslog'] as $format) {
            $formats[$format] = get_string('outsideformat_' . $format, 'local_activeguard');
        }
        return $formats;
    }

    /**
     * The place from the settings.
     *
     * @return target|null null if nothing is sent
     */
    private static function target(): ?target {
        $config = get_config('local_activeguard');
        $format = $config->outsideformat ?? 'off';
        if ($format === 'syslog') {
            return new syslog_target();
        }
        if ($format === 'off' || empty($config->outsideurl)) {
            return null;
        }
        return new web_target($config->outsideurl, $format, $config->outsidesecret ?? '');
    }

    /**
     * Sends what is new.
     *
     * @param target|null $target for tests
     * @return int number of entries
     */
    public static function run(?target $target = null): int {
        $target ??= self::target();
        if (!$target) {
            // When it is switched on again, it starts with the entries of that time.
            self::remember('outsideseq', null);
            self::remember('outsideerror', null);
            return 0;
        }
        $level = (int) (get_config('local_activeguard', 'outsidelevel') ?? severity::WARNING);
        $count = 0;
        for ($i = 0; $i < self::RUNS; $i++) {
            [$rows, $last] = self::next('outsideseq', $level, self::BATCH);
            try {
                if ($rows) {
                    $target->send($rows);
                }
            } catch (\Throwable $e) {
                // The entries stay where they are and are sent with the next run.
                $error = ['time' => \core\di::get(\core\clock::class)->time(), 'text' => $e->getMessage()];
                self::remember('outsideerror', json_encode($error));
                throw $e;
            }
            self::remember('outsideseq', (string) $last);
            $count += count($rows);
            if (count($rows) < self::BATCH) {
                break;
            }
        }
        self::remember('outsideerror', null);
        return $count;
    }

    /**
     * Stores a value, but only a new one: each change empties a cache of the whole site, and this runs every minute.
     *
     * @param string $name
     * @param string|null $value null to remove it
     */
    public static function remember(string $name, ?string $value): void {
        $present = get_config('local_activeguard', $name);
        if ($value === null && $present !== false) {
            unset_config($name, 'local_activeguard');
        } else if ($value !== null && $present !== $value) {
            set_config($name, $value, 'local_activeguard');
        }
    }

    /**
     * The entries after the last one that was handled.
     *
     * @param string $name setting that remembers the place
     * @param int $level lowest severity
     * @param int $limit
     * @return array the entries, and the place that was reached
     */
    public static function next(string $name, int $level, int $limit): array {
        global $DB;
        $head = (int) ledger::head()->seq;
        $last = get_config('local_activeguard', $name);
        if ($last === false) {
            // The first time: the past is not sent.
            return [[], $head];
        }
        // The end can only move back if somebody has cut the log off. Then what is left is sent again.
        $last = (int) $last > $head ? 0 : (int) $last;
        $rows = array_values($DB->get_records_select(
            ledger::TABLE,
            'seq > :last AND seq <= :head AND severity >= :level',
            ['last' => $last, 'head' => $head, 'level' => $level],
            'seq',
            '*',
            0,
            $limit
        ));
        return [$rows, count($rows) === $limit ? (int) end($rows)->seq : $head];
    }
}
