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

use local_activeguard\local\ledger\archive;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\verifier;

#[\PHPUnit\Framework\Attributes\CoversClass(archive::class)]
/**
 * Tests of starting a new log after the old one was found to be changed.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\ledger\archive
 */
final class archive_test extends \advanced_testcase {
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
        for ($i = 0; $i < 5; $i++) {
            ledger::append('logged_in_as', 1, [], 2, 3);
        }
    }

    /**
     * The old entries are in the file, and the new log is correct and says what happened.
     */
    public function test_restart(): void {
        global $DB;
        $DB->set_field(ledger::TABLE, 'actorid', 99, ['seq' => 3]);
        $DB->delete_records(ledger::TABLE, ['seq' => 5]);
        $file = make_request_directory() . '/log.jsonl';
        $this->assertSame(4, archive::restart($file));
        $lines = array_map('json_decode', file($file));
        $this->assertSame(['1', '2', '3', '4'], array_map('strval', array_column($lines, 'seq')));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($file)), -4));

        $row = $DB->get_record(ledger::TABLE, [], '*', MUST_EXIST);
        $this->assertEquals(5, $row->seq);
        $payload = json_decode($row->payloadjson);
        $this->assertSame([4, 1, hash_file('sha256', $file)], [$payload->count, $payload->problems, $payload->file]);
        ledger::append('logged_in_as');
        $this->assertTrue((new verifier())->run()->ok);

        // The record itself cannot go missing.
        $DB->delete_records(ledger::TABLE, ['seq' => 5]);
        $this->assertSame([['startmissing', 6]], (new verifier())->run()->problems);
    }

    /**
     * Nothing is lost if the path cannot be used.
     */
    public function test_paths(): void {
        global $CFG, $DB;
        $folder = make_request_directory();
        touch("$folder/there");
        $web = $CFG->dirroot;
        foreach (['log.jsonl', "$web/log.jsonl", "$web/lib/../log.jsonl", "$folder/no/log", "$folder/there"] as $file) {
            try {
                archive::restart($file);
                $this->fail($file);
            } catch (\moodle_exception $e) {
                $this->assertStringStartsWith('error_', $e->errorcode);
            }
        }
        $this->assertSame(5, $DB->count_records(ledger::TABLE));
    }
}
