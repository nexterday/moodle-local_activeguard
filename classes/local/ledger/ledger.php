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

use local_activeguard\local\severity;

/**
 * The security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ledger {
    /** @var string Table of the log. */
    public const TABLE = 'local_activeguard_ledger';

    /** @var int Longest details of one entry, in characters. */
    private const MAX_PAYLOAD = 8000;

    /** @var int How many entries are handled at once. */
    private const BATCH = 500;

    /**
     * Records something and signs it if possible.
     *
     * Inside of a transaction the entry stays unsigned until the next entry or the task, because another request
     * could not see it yet and would continue the chain without it.
     *
     * @param string $eventtype has a language string event_<type>
     * @param int $severity
     * @param array $payload numbers and short codes only, never secrets or texts of people
     * @param int $actorid
     * @param int $targetid
     */
    public static function append(
        string $eventtype,
        int $severity = severity::INFO,
        array $payload = [],
        int $actorid = 0,
        int $targetid = 0
    ): void {
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        if (strlen($json) > self::MAX_PAYLOAD) {
            $json = '{"truncated":true}';
        }
        $ip = getremoteaddr(null);
        self::insert([
            'eventtype' => $eventtype,
            'severity' => $severity,
            'actorid' => $actorid,
            'targetid' => $targetid,
            'iphash' => $ip ? hash_hmac('sha256', 'ip ' . $ip, keyring::current()) : null,
            'payloadjson' => $json,
        ]);
        self::seal(0);
    }

    /**
     * Stores an entry that is not part of the chain yet.
     *
     * It carries a signature of its own, so nobody can have a forged one signed by writing it into the table.
     *
     * @param array $fields
     */
    private static function insert(array $fields): void {
        global $DB;
        $row = (object) ($fields + [
            'severity' => severity::INFO,
            'actorid' => 0,
            'targetid' => 0,
            'iphash' => null,
            'timecreated' => \core\di::get(\core\clock::class)->time(),
        ]);
        $row->datahash = signer::draft_hash($row, keyring::current());
        $DB->insert_record(self::TABLE, $row);
    }

    /**
     * Signs all entries that wait for it.
     *
     * @param int $timeout seconds to wait for somebody else who is signing
     * @return bool false if it has to be tried again later
     */
    public static function seal(int $timeout = 10): bool {
        global $DB;
        if ($DB->is_transaction_started()) {
            return false;
        }
        return self::locked($timeout, static fn() => self::seal_all());
    }

    /**
     * Runs something while nobody else changes the chain.
     *
     * @param int $timeout seconds to wait
     * @param callable $work
     * @return bool false if somebody else did not finish in time
     */
    private static function locked(int $timeout, callable $work): bool {
        $lock = \core\lock\lock_config::get_lock_factory('local_activeguard')->get_lock('ledger', $timeout);
        if (!$lock) {
            return false;
        }
        try {
            $work();
        } finally {
            // Only after the commit, else the next one does not see the new end of the chain.
            $lock->release();
        }
        return true;
    }

    /**
     * Signs everything that waits. Needs the lock.
     */
    private static function seal_all(): void {
        do {
            $signed = self::seal_batch(keyring::current());
        } while ($signed === self::BATCH);
    }

    /**
     * Signs the next entries. The transaction makes sure that the end of the chain comes from the primary database.
     *
     * @param string $key
     * @return int how many
     */
    private static function seal_batch(string $key): int {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        try {
            $head = self::head();
            $rows = $DB->get_records_select(self::TABLE, 'seq IS NULL', null, 'id', '*', 0, self::BATCH);
            foreach ($rows as $row) {
                if (!self::is_genuine($row)) {
                    $row->eventtype = 'entry_rejected';
                    $row->severity = severity::CRITICAL;
                    $row->actorid = $row->targetid = 0;
                    $row->iphash = $row->payloadjson = null;
                }
                $row->seq = $head->seq + 1;
                $row->prevhash = $head->rowhash;
                $row->keyid = keyring::id($key);
                $row->datahash = signer::data_hash($row, $key);
                $row->rowhash = signer::row_hash($row, $key);
                $DB->update_record(self::TABLE, $row);
                $head = $row;
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            // Else a caller that goes on would leave the transaction open.
            $transaction->rollback($e);
        }
        return count($rows);
    }

    /**
     * Whether a waiting entry was written by this plugin. The key may have changed since then.
     *
     * @param \stdClass $row
     * @return bool
     */
    private static function is_genuine(\stdClass $row): bool {
        foreach (keyring::all() as $key) {
            if (hash_equals(signer::draft_hash($row, $key), (string) $row->datahash)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The newest signed entry.
     *
     * @return \stdClass with seq and rowhash, also when the log is empty
     */
    public static function head(): \stdClass {
        global $DB;
        $rows = $DB->get_records_select(self::TABLE, 'seq IS NOT NULL', null, 'seq DESC, id DESC', 'id, seq, rowhash, keyid', 0, 1);
        $head = reset($rows) ?: (object) ['id' => 0, 'seq' => 0, 'rowhash' => signer::GENESIS, 'keyid' => null];
        $head->seq = (int) $head->seq;
        return $head;
    }

    /**
     * Removes everything about people from the log, and records which entries were emptied.
     *
     * @param int[] $userids
     */
    public static function erase_users(array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$actorsql, $actors] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'a');
        [$targetsql, $targets] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 't');
        self::erase("(actorid $actorsql OR targetid $targetsql)", $actors + $targets);
    }

    /**
     * Removes everything about all people from the log.
     */
    public static function erase_everybody(): void {
        self::erase('(actorid <> 0 OR targetid <> 0 OR iphash IS NOT NULL)', []);
    }

    /**
     * Empties entries in steps. Each step and its record belong to one transaction.
     *
     * @param string $where
     * @param array $params
     */
    private static function erase(string $where, array $params): void {
        $done = self::locked(30, static function () use ($where, $params): void {
            self::seal_all();
            self::erase_signed($where, $params);
            self::seal_all();
        });
        if (!$done) {
            // The caller is a task that is repeated.
            throw new \moodle_exception('locktimeout');
        }
    }

    /**
     * Empties signed entries. Needs the lock.
     *
     * @param string $where
     * @param array $params
     */
    private static function erase_signed(string $where, array $params): void {
        global $DB;
        do {
            $transaction = $DB->start_delegated_transaction();
            try {
                $rows = $DB->get_records_select(self::TABLE, "erased = 0 AND $where", $params, 'id', 'id, seq', 0, self::BATCH);
                $found = count($rows);
                if ($found) {
                    [$insql, $inparams] = $DB->get_in_or_equal(array_keys($rows), SQL_PARAMS_NAMED);
                    $DB->execute(
                        'UPDATE {' . self::TABLE . "}
                            SET erased = 1, actorid = 0, targetid = 0, iphash = NULL, payloadjson = NULL
                          WHERE id $insql",
                        $inparams
                    );
                    self::insert([
                        'eventtype' => 'entries_erased',
                        'payloadjson' => json_encode(['seqs' => array_map('intval', array_column($rows, 'seq'))]),
                    ]);
                }
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                // Else a caller that goes on would leave the transaction open.
                $transaction->rollback($e);
            }
        } while ($found === self::BATCH);
    }

    /**
     * Deletes the oldest entries. The record of it names the last deleted one, so the rest can still be checked.
     *
     * @param int $before entries older than this time
     * @return int how many were deleted
     */
    public static function prune(int $before): int {
        $count = 0;
        self::locked(30, static function () use ($before, &$count): void {
            self::seal_all();
            $count = self::prune_signed($before);
            self::seal_all();
        });
        return $count;
    }

    /**
     * Removes all entries and continues with one that says so. The numbers go on, so nobody can take it for a new site.
     *
     * @param callable $save saves the entries while nobody can add one, and returns the details for the new entry
     */
    public static function restart(callable $save): void {
        $done = self::locked(30, static function () use ($save): void {
            global $DB;
            self::seal_all();
            $head = self::head();
            $payload = $save() + ['upto' => $head->seq, 'hash' => $head->rowhash];
            $transaction = $DB->start_delegated_transaction();
            try {
                self::insert([
                    'eventtype' => 'log_restarted',
                    'severity' => severity::CRITICAL,
                    'payloadjson' => json_encode($payload),
                ]);
                self::seal_batch(keyring::current());
                $DB->delete_records_select(self::TABLE, 'seq <= ?', [$head->seq]);
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                // Else a caller that goes on would leave the transaction open.
                $transaction->rollback($e);
            }
        });
        if (!$done) {
            throw new \moodle_exception('locktimeout');
        }
    }

    /**
     * Deletes signed entries. Needs the lock.
     *
     * @param int $before
     * @return int
     */
    private static function prune_signed(int $before): int {
        global $DB;
        // The first entry that stays decides, so there is never a gap even if the clock of a server was wrong.
        $first = $DB->get_field_select(self::TABLE, 'MIN(seq)', 'seq IS NOT NULL AND timecreated >= ?', [$before]);
        // The newest entry always stays, because the next one continues from it.
        $upto = ($first ? (int) $first : self::head()->seq) - 1;
        $last = $DB->get_record(self::TABLE, ['seq' => $upto], 'id, seq, rowhash');
        if (!$last) {
            return 0;
        }
        $transaction = $DB->start_delegated_transaction();
        try {
            $count = $DB->count_records_select(self::TABLE, 'seq <= ?', [$upto]);
            self::insert([
                'eventtype' => 'entries_pruned',
                'payloadjson' => json_encode(['upto' => $upto, 'hash' => $last->rowhash]),
            ]);
            $DB->delete_records_select(self::TABLE, 'seq <= ?', [$upto]);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            // Else a caller that goes on would leave the transaction open.
            $transaction->rollback($e);
        }
        return $count;
    }
}
