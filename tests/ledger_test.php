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

namespace local_activeguard;

use local_activeguard\local\ledger\keyring;
use local_activeguard\local\ledger\last_check;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\verifier;
use local_activeguard\local\portions;
use local_activeguard\local\severity;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\local\ledger\ledger::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\local\ledger\keyring::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(last_check::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\local\ledger\signer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\local\ledger\verifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\task\seal_ledger::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\task\check_ledger::class)]
/**
 * Tests of the signed log. Each kind of manipulation has to be found.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\ledger\ledger
 * @covers     \local_activeguard\local\ledger\keyring
 * @covers     \local_activeguard\local\ledger\last_check
 * @covers     \local_activeguard\local\ledger\signer
 * @covers     \local_activeguard\local\ledger\verifier
 * @covers     \local_activeguard\local\portions
 * @covers     \local_activeguard\task\seal_ledger
 * @covers     \local_activeguard\task\check_ledger
 */
final class ledger_test extends \advanced_testcase {
    /**
     * Entries are only signed outside of transactions, so the one of PHPUnit has to be off.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        // The set-up of the test site changes settings that are watched.
        $DB->delete_records(ledger::TABLE);
        // PHPUnit empties the folder with the key file of the site after each test.
        unset_config('storedkey', 'local_activeguard');
    }

    /**
     * Writes some entries.
     *
     * @param int $count
     */
    private function fill(int $count = 5): void {
        for ($i = 1; $i <= $count; $i++) {
            ledger::append('role_assigned', severity::WARNING, ['roleid' => $i], 100 + $i, 200 + $i);
        }
    }

    /**
     * Sets a key as if it stood in config.php.
     *
     * @param string $key
     */
    private function set_server_key(string $key): void {
        global $CFG;
        $CFG->config_php_settings['local_activeguard_key'] = $key;
    }

    /**
     * Checks the log.
     *
     * @param int $seq
     * @param string $hash
     * @return string[] codes of the problems
     */
    private function problems(int $seq = 0, string $hash = ''): array {
        return array_column((new verifier())->run($seq, $hash)->problems, 0);
    }

    /**
     * An untouched log is correct.
     */
    public function test_correct(): void {
        $this->assertSame([], $this->problems());
        $this->fill();
        $report = (new verifier())->run();
        $this->assertTrue($report->ok);
        $this->assertEquals(5, $report->count);
        $this->assertEquals(0, $report->unsigned);
        $this->assertSame([], $this->problems($report->seq, $report->rowhash));
    }

    /**
     * Every changed field is found.
     *
     * @dataProvider changes
     * @param string $field
     * @param mixed $value
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('changes')]
    public function test_changed_field(string $field, mixed $value): void {
        global $DB;
        $this->fill();
        $DB->set_field(ledger::TABLE, $field, $value, ['seq' => 3]);
        $this->assertContains('changed', $this->problems());
    }

    /**
     * Fields and values that somebody could write into the table.
     *
     * @return array[]
     */
    public static function changes(): array {
        return [
            'who' => ['actorid', 7],
            'about' => ['targetid', 7],
            'what' => ['eventtype', 'logged_in_as'],
            'severity' => ['severity', 0],
            'details' => ['payloadjson', '{"roleid":9}'],
            'time' => ['timecreated', 1],
            'address' => ['iphash', 'x'],
            'marked as emptied' => ['erased', 1],
        ];
    }

    /**
     * Missing entries are found, at the end only with a noted end.
     */
    public function test_deleted(): void {
        global $DB;
        $this->fill();
        $end = ledger::head();
        $DB->delete_records(ledger::TABLE, ['seq' => 5]);
        $this->assertSame([], $this->problems());
        $this->assertSame(['endmissing'], $this->problems($end->seq, $end->rowhash));
        $DB->delete_records(ledger::TABLE, ['seq' => 3]);
        $this->assertSame(['gap'], $this->problems());
        $DB->delete_records(ledger::TABLE, ['seq' => 1]);
        $this->assertSame(['gap', 'startmissing'], $this->problems());
    }

    /**
     * An entry written straight into the table is not signed as if it were real.
     */
    public function test_forged_waiting_entry(): void {
        global $DB;
        $this->fill(2);
        $DB->insert_record(ledger::TABLE, (object) [
            'eventtype' => 'logged_in_as', 'severity' => 0, 'actorid' => 5, 'targetid' => 6, 'timecreated' => 1,
        ]);
        $this->assertTrue(ledger::seal());
        $row = $DB->get_record(ledger::TABLE, ['seq' => 3], '*', MUST_EXIST);
        $this->assertSame('entry_rejected', $row->eventtype);
        $this->assertEquals(severity::CRITICAL, $row->severity);
        $this->assertEquals(0, $row->actorid);
        $this->assertSame([], $this->problems());
    }

    /**
     * Inside of a transaction an entry waits, and the task signs it.
     */
    public function test_transaction(): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $this->fill(3);
        $this->assertEquals(3, (new verifier())->run()->unsigned);
        $transaction->allow_commit();
        (new task\seal_ledger())->execute();
        $report = (new verifier())->run();
        $this->assertEquals(0, $report->unsigned);
        $this->assertEquals(3, $report->seq);
        $this->assertTrue($report->ok);
    }

    /**
     * A key in config.php takes over, older entries stay correct, and the weaker key cannot come back.
     */
    public function test_keys(): void {
        $this->fill(2);
        $stored = keyring::current();
        $this->set_server_key(str_repeat('k', 32));
        $this->assertNotSame($stored, keyring::current());
        $this->fill(2);
        $this->assertSame([], $this->problems());

        global $CFG;
        unset($CFG->config_php_settings['local_activeguard_key']);
        $this->assertSame(['unknownkey', 'unknownkey'], $this->problems());
        $this->fill(1);
        $this->set_server_key(str_repeat('k', 32));
        $this->assertSame(['weakerkey'], $this->problems());
        // Too short, so it is not used.
        $this->set_server_key('short');
        $this->assertSame($stored, keyring::current());
    }

    /**
     * The key in the database is not readable there.
     */
    public function test_stored_key_is_encrypted(): void {
        $this->assertStringNotContainsString(keyring::current(), get_config('local_activeguard', 'storedkey'));
        $this->assertSame(keyring::current(), keyring::ensure_stored_key());
    }

    /**
     * People can be removed without breaking the chain, but not without a record.
     */
    public function test_erase(): void {
        global $DB;
        $this->fill();
        ledger::erase_users([102, 204]);
        $this->assertSame([], $this->problems());
        $this->assertEquals([2, 4], $DB->get_fieldset_select(ledger::TABLE, 'seq', 'erased = 1 ORDER BY seq'));
        $row = $DB->get_record(ledger::TABLE, ['seq' => 2]);
        $this->assertEquals([0, 0, null, null], [$row->actorid, $row->targetid, $row->iphash, $row->payloadjson]);

        // The same by hand, without the record.
        $DB->execute('UPDATE {' . ledger::TABLE . '} SET erased = 1, actorid = 0, targetid = 0, iphash = NULL,
            payloadjson = NULL WHERE seq = 3');
        $this->assertSame(['erasednorecord'], $this->problems());
    }

    /**
     * Old entries are deleted, and the rest is still correct.
     */
    public function test_prune(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen(1000);
        $this->fill(3);
        $clock->set_to(5000);
        $this->fill(2);
        $this->assertSame(3, ledger::prune(4000));
        $this->assertEquals(4, $DB->get_field(ledger::TABLE, 'MIN(seq)', []));
        $this->assertSame([], $this->problems());
        $this->assertSame(0, ledger::prune(4000));
        // Even when everything is old, the end of the chain stays.
        $clock->set_to(9000);
        ledger::prune(8000);
        $this->fill(1);
        $this->assertSame([], $this->problems());
        // Deleting more by hand is found.
        $DB->delete_records(ledger::TABLE, ['seq' => $DB->get_field(ledger::TABLE, 'MIN(seq)', [])]);
        $this->assertContains('startmissing', $this->problems());
    }

    /**
     * The task deletes old entries, but nothing from a log that was changed.
     */
    public function test_check_task(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen(1000);
        $this->fill(3);
        ob_start();
        (new task\check_ledger())->execute();
        $clock->set_to(1000 + 400 * DAYSECS);
        $this->fill(1);
        $DB->set_field(ledger::TABLE, 'actorid', 9, ['seq' => 2]);
        (new task\check_ledger())->execute();
        $this->assertFalse(last_check::read()->ok);
        $this->assertEquals(4, $DB->count_records(ledger::TABLE));
        $DB->set_field(ledger::TABLE, 'actorid', 102, ['seq' => 2]);
        (new task\check_ledger())->execute();
        ob_end_clean();
        $this->assertTrue(last_check::read()->ok);
        // Entry 4 and the record of the deletion.
        $this->assertEquals(2, $DB->count_records(ledger::TABLE));
    }

    /**
     * A log that became shorter stays reported, also in the nights after that.
     */
    public function test_check_task_remembers_the_end(): void {
        global $DB;
        $this->fill(3);
        ob_start();
        (new task\check_ledger())->execute();
        $DB->delete_records(ledger::TABLE, ['seq' => 3]);
        for ($night = 1; $night <= 2; $night++) {
            (new task\check_ledger())->execute();
            $this->assertFalse(last_check::read()->ok);
        }
        // New entries that fill the place do not hide it.
        $this->fill(3);
        (new task\check_ledger())->execute();
        ob_end_clean();
        $this->assertFalse(last_check::read()->ok);
    }

    /**
     * Details that are too long do not fill the table.
     */
    public function test_long_details(): void {
        global $DB;
        ledger::append('setting_changed', severity::INFO, ['name' => str_repeat('x', 10000)]);
        $this->assertSame('{"truncated":true}', $DB->get_field(ledger::TABLE, 'payloadjson', []));
    }

    /**
     * Reading in portions gives every row once, also when rows share a value at the end of a portion.
     */
    public function test_portions(): void {
        global $DB;
        for ($i = 0; $i < 7; $i++) {
            ledger::append('drill', 0);
        }
        $ids = array_map('intval', $DB->get_fieldset_select(ledger::TABLE, 'id', 'seq IS NOT NULL ORDER BY id'));
        $DB->set_field_select(ledger::TABLE, 'seq', 4, 'seq IN (3, 4, 5)');
        foreach ([1, 2, 3, 7, 50] as $size) {
            foreach (['id', 'seq'] as $key) {
                $rows = portions::read(ledger::TABLE, 'severity = ? OR severity = ?', [0, 1], $size, $key);
                $rows = iterator_to_array($rows, false);
                $this->assertSame($ids, array_map('intval', array_column($rows, 'id')), "$size $key");
            }
        }
        $this->assertSame([], iterator_to_array(portions::read(ledger::TABLE, 'severity = ?', [9])));
    }

    /**
     * A result that somebody has removed or written is noticed and recorded.
     */
    public function test_forged_result(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen(1000);
        $this->fill(3);
        $this->assertFalse(last_check::is_suspicious());
        ob_start();
        (new task\check_ledger())->execute();
        $this->assertFalse(last_check::is_suspicious());
        $clock->bump(3 * DAYSECS);
        // Cron has never run, for example because the site is new.
        set_config('lastcheck', '', 'local_activeguard');
        $this->assertFalse(last_check::is_suspicious());
        $DB->set_field('task_scheduled', 'lastruntime', 1000, ['classname' => '\\' . task\check_ledger::class]);
        foreach (['', '{"time":1,"ok":true,"count":1,"seq":1}'] as $i => $forged) {
            set_config('lastcheck', $forged, 'local_activeguard');
            $this->assertTrue(last_check::is_suspicious());
            (new task\check_ledger())->execute();
            $this->assertFalse(last_check::is_suspicious());
            $this->assertSame($i + 1, $DB->count_records(ledger::TABLE, ['eventtype' => 'check_tampered']));
        }
        ob_end_clean();
    }

    /**
     * A fault while signing leaves no open transaction behind.
     */
    public function test_fault_while_signing(): void {
        global $CFG, $DB;
        $table = $CFG->phpunit_prefix . ledger::TABLE;
        $this->preventResetByRollback();
        $this->fill(1);
        ledger::append('drill', severity::INFO);
        $DB->change_database_structure("ALTER TABLE $table RENAME COLUMN keyid TO keyidold");
        try {
            ledger::seal();
            $this->fail('No fault');
        } catch (\dml_exception $e) {
            $this->assertFalse($DB->is_transaction_started());
        } finally {
            $DB->change_database_structure("ALTER TABLE $table RENAME COLUMN keyidold TO keyid");
        }
    }
}
