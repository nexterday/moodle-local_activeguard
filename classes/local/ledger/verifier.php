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

use local_activeguard\local\portions;
use local_activeguard\local\server_config;

/**
 * Checks the signatures of the whole security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verifier {
    /** @var int Most problems that are listed. */
    private const MAX_PROBLEMS = 20;

    /** @var array[] Problems as [code, seq]. */
    private array $problems = [];

    /** @var bool[] Emptied entries, by place. */
    private array $erased = [];

    /** @var bool[] Places that a signed record names as emptied. */
    private array $recorded = [];

    /** @var array[] Records of deleted old entries as [upto, hash]. */
    private array $pruned = [];

    /** @var string[] Keys by id. */
    private array $keys;

    /** @var string|null Id of the key in config.php. */
    private ?string $serverkeyid;

    /** @var bool Whether an entry signed with the key in config.php was found. */
    private bool $serverkeyseen = false;

    /**
     * Prepares a check with the present keys.
     */
    public function __construct() {
        $this->keys = keyring::all();
        $key = server_config::key();
        $this->serverkeyid = $key === null ? null : keyring::id($key);
    }

    /**
     * Reads the log from the first entry to the last.
     *
     * The end of the chain cannot prove itself: whoever deletes the newest entries leaves a shorter chain that is
     * still correct. Compare with an end that was noted somewhere else to find that.
     *
     * @param int $expectseq place of an entry noted earlier, 0 for none
     * @param string $expecthash its signature
     * @param int $tries how often to start again if entries are deleted meanwhile
     * @return \stdClass ok, count, unsigned, erased, seq, rowhash, problems
     */
    public function run(int $expectseq = 0, string $expecthash = '', int $tries = 2): \stdClass {
        global $DB;
        $count = 0;
        $first = null;
        $previous = null;
        $found = $expectseq === 0;
        $rows = portions::read(ledger::TABLE, 'seq IS NOT NULL', [], 2000, 'seq');
        foreach ($rows as $row) {
            $row->seq = (int) $row->seq;
            $first ??= $row;
            $count++;
            $this->check_place($row, $previous);
            $this->check_key($row);
            if ($this->check_signature($row)) {
                $this->collect($row);
            }
            $found = $found || ($row->seq === $expectseq && hash_equals($row->rowhash, $expecthash));
            $previous = $row;
        }
        if ($first && $tries > 0 && (int) $DB->get_field(ledger::TABLE, 'MIN(seq)', []) !== $first->seq) {
            // Old entries were deleted while this was reading, which looks like a gap.
            return (new self())->run($expectseq, $expecthash, $tries - 1);
        }

        $this->check_start($first);
        foreach (array_keys(array_diff_key($this->erased, $this->recorded)) as $seq) {
            $this->problem('erasednorecord', $seq);
        }
        if (!$found) {
            $this->problem('endmissing', $expectseq);
        }
        return (object) [
            'ok' => !$this->problems,
            'count' => $count,
            'unsigned' => $DB->count_records_select(ledger::TABLE, 'seq IS NULL'),
            'erased' => count($this->erased),
            'seq' => $previous->seq ?? 0,
            'rowhash' => $previous->rowhash ?? signer::GENESIS,
            'problems' => $this->problems,
        ];
    }

    /**
     * Compares an entry with the one before it.
     *
     * @param \stdClass $row
     * @param \stdClass|null $previous
     */
    private function check_place(\stdClass $row, ?\stdClass $previous): void {
        if ($previous === null) {
            return;
        }
        if ($row->seq !== $previous->seq + 1) {
            $this->problem('gap', $row->seq);
        } else if ($row->prevhash !== $previous->rowhash) {
            $this->problem('brokenlink', $row->seq);
        }
    }

    /**
     * Once the key of the server is in use, an entry signed with the weaker one is a forgery.
     *
     * @param \stdClass $row
     */
    private function check_key(\stdClass $row): void {
        if ($this->serverkeyid !== null && $row->keyid === $this->serverkeyid) {
            $this->serverkeyseen = true;
        } else if ($this->serverkeyseen) {
            $this->problem('weakerkey', $row->seq);
        }
    }

    /**
     * Calculates the signatures again.
     *
     * @param \stdClass $row
     * @return bool
     */
    private function check_signature(\stdClass $row): bool {
        $key = $this->keys[$row->keyid] ?? null;
        if ($key === null) {
            $this->problem('unknownkey', $row->seq);
            return false;
        }
        if ($row->erased) {
            $this->erased[$row->seq] = true;
            $dataok = !$row->actorid && !$row->targetid && $row->iphash === null && $row->payloadjson === null;
        } else {
            $dataok = hash_equals(signer::data_hash($row, $key), (string) $row->datahash);
        }
        if (!$dataok || !hash_equals(signer::row_hash($row, $key), (string) $row->rowhash)) {
            $this->problem('changed', $row->seq);
            return false;
        }
        return true;
    }

    /**
     * Remembers what a correct entry says about emptied and deleted ones.
     *
     * @param \stdClass $row
     */
    private function collect(\stdClass $row): void {
        if ($row->erased) {
            return;
        }
        $payload = json_decode((string) $row->payloadjson, true) ?: [];
        if ($row->eventtype === 'entries_erased') {
            $this->recorded += array_fill_keys($payload['seqs'] ?? [], true);
        } else if (in_array($row->eventtype, ['entries_pruned', 'log_restarted'], true)) {
            $this->pruned[] = [$payload['upto'] ?? 0, $payload['hash'] ?? ''];
        }
    }

    /**
     * The log starts with entry 1, or right after what the retention period deleted.
     *
     * @param \stdClass|null $first
     */
    private function check_start(?\stdClass $first): void {
        if ($first === null) {
            return;
        }
        $isgenesis = $first->seq === 1 && $first->prevhash === signer::GENESIS;
        if (!$isgenesis && !in_array([$first->seq - 1, $first->prevhash], $this->pruned, true)) {
            $this->problem('startmissing', $first->seq);
        }
    }

    /**
     * Notes a problem.
     *
     * @param string $code has a language string problem_<code>
     * @param int $seq
     */
    private function problem(string $code, int $seq): void {
        if (count($this->problems) < self::MAX_PROBLEMS) {
            $this->problems[] = [$code, $seq];
        }
    }
}
