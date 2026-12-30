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

/**
 * Calculates the signatures of an entry.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signer {
    /** @var string What the first entry names as the one before it. */
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Signature of an entry that has no place in the chain yet.
     *
     * @param \stdClass $row
     * @param string $key
     * @return string
     */
    public static function draft_hash(\stdClass $row, string $key): string {
        return self::sign('draft', [
            (string) $row->eventtype,
            (int) $row->severity,
            (int) $row->timecreated,
            self::data_hash($row, $key),
        ], $key);
    }

    /**
     * Signature of the fields that a data deletion request empties.
     *
     * It stays when they are emptied, so the chain can still be checked afterwards.
     *
     * @param \stdClass $row
     * @param string $key
     * @return string
     */
    public static function data_hash(\stdClass $row, string $key): string {
        return self::sign('data', [
            (int) $row->actorid,
            (int) $row->targetid,
            (string) $row->iphash,
            (string) $row->payloadjson,
        ], $key);
    }

    /**
     * Signature of the entry and its place in the chain.
     *
     * @param \stdClass $row
     * @param string $key
     * @return string
     */
    public static function row_hash(\stdClass $row, string $key): string {
        return self::sign('row', [
            (string) $row->prevhash,
            (int) $row->seq,
            (string) $row->eventtype,
            (int) $row->severity,
            (string) $row->datahash,
            (int) $row->timecreated,
        ], $key);
    }

    /**
     * Signs a list of values. JSON keeps them apart, so moving text from one field to the next changes the result.
     *
     * @param string $purpose
     * @param array $values
     * @param string $key
     * @return string
     */
    private static function sign(string $purpose, array $values, string $key): string {
        $text = json_encode([$purpose, ...$values], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        return hash_hmac('sha256', $text, $key);
    }
}
