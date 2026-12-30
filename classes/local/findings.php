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

use local_activeguard\local\ledger\keyring;
use local_activeguard\local\ledger\recorder;

/**
 * What the scanners have found. The same thing found again stays one row.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class findings {
    /** @var string Table of the findings. */
    public const TABLE = 'local_activeguard_findings';

    /** @var int Not looked at yet. */
    public const OPEN = 0;

    /** @var int Somebody has decided that it may stay. */
    public const ACCEPTED = 1;

    /** @var int No longer there. */
    public const GONE = 2;

    /**
     * Notes a finding. A new one is recorded in the log too.
     *
     * @param string $scanner
     * @param string $rule what was found, with the text rule_<rule>
     * @param string $place file, or table, number and column
     * @param int $contextid 0 for the site
     * @param string $content what was found. Only its signature is stored
     * @param int $severity
     * @return bool whether it is new
     */
    public static function add(
        string $scanner,
        string $rule,
        string $place,
        int $contextid = 0,
        string $content = '',
        int $severity = severity::WARNING
    ): bool {
        global $DB;
        $now = \core\di::get(\core\clock::class)->time();
        $place = \core_text::substr($place, 0, 255);
        $values = json_encode(['finding', $rule, $place, $content], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $fingerprint = hash_hmac('sha256', $values, keyring::current());
        $row = $DB->get_record(self::TABLE, ['scanner' => $scanner, 'fingerprint' => $fingerprint]);
        if ($row) {
            $row->timeseen = $now;
            $isback = (int) $row->state === self::GONE;
            $row->state = $isback ? self::OPEN : $row->state;
            $DB->update_record(self::TABLE, $row);
            return $isback;
        }
        $DB->insert_record(self::TABLE, [
            'scanner' => $scanner, 'fingerprint' => $fingerprint, 'rule' => $rule, 'place' => $place,
            'contextid' => $contextid, 'state' => self::OPEN, 'timecreated' => $now, 'timeseen' => $now,
        ]);
        recorder::write('finding', $severity, ['rule' => $rule, 'place' => $place]);
        return true;
    }

    /**
     * Marks as gone what the present run has not found again.
     *
     * @param string $scanner
     * @param int $since beginning of the run
     * @param string $place only below this place, empty for all
     */
    public static function sweep(string $scanner, int $since, string $place = ''): void {
        global $DB;
        $params = ['scanner' => $scanner, 'since' => $since, 'gone' => self::GONE];
        $where = 'scanner = :scanner AND timeseen < :since AND state <> :gone';
        if ($place !== '') {
            $where .= ' AND ' . $DB->sql_like('place', ':place');
            $params['place'] = $DB->sql_like_escape($place) . '%';
        }
        $DB->set_field_select(self::TABLE, 'state', self::GONE, $where, $params);
    }

    /**
     * Number of open findings.
     *
     * @return int
     */
    public static function count_open(): int {
        global $DB;
        return $DB->count_records(self::TABLE, ['state' => self::OPEN]);
    }

    /**
     * A part of the list, the newest first.
     *
     * @param int $state
     * @param string $scanner empty for all
     * @param int $page
     * @param int $size
     * @return array the rows and the number of all rows
     */
    public static function page(int $state, string $scanner, int $page, int $size): array {
        global $DB;
        $conditions = ['state' => $state] + ($scanner !== '' ? ['scanner' => $scanner] : []);
        return [
            $DB->get_records(self::TABLE, $conditions, 'id DESC', '*', $page * $size, $size),
            $DB->count_records(self::TABLE, $conditions),
        ];
    }

    /**
     * Changes the state of a finding.
     *
     * @param int $id
     * @param int $state
     */
    public static function set_state(int $id, int $state): void {
        global $DB, $USER;
        $row = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        if ((int) $row->state === $state) {
            return;
        }
        $DB->set_field(self::TABLE, 'state', $state, ['id' => $id]);
        recorder::write(
            $state === self::OPEN ? 'finding_reopened' : 'finding_settled',
            severity::INFO,
            ['rule' => $row->rule, 'place' => $row->place],
            (int) $USER->id
        );
        dashboard::refresh();
    }

    /**
     * Names of all scanners.
     *
     * @return string[] by short name
     */
    public static function scanners(): array {
        $names = [];
        foreach (['secrets', 'packages', 'tools', 'plugins', 'files', 'database', 'web', 'privacy'] as $scanner) {
            $names[$scanner] = get_string('scanner_' . $scanner, 'local_activeguard');
        }
        return $names;
    }
}
