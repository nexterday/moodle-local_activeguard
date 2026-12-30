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
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\outside\alerts;
use local_activeguard\local\outside\drill;
use local_activeguard\local\outside\formatter;
use local_activeguard\local\outside\forwarder;
use local_activeguard\local\outside\signed_file;
use local_activeguard\local\outside\target;
use local_activeguard\local\outside\web_target;
use local_activeguard\local\severity;

#[\PHPUnit\Framework\Attributes\CoversClass(alerts::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(drill::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(formatter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(forwarder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(signed_file::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(web_target::class)]
/**
 * Tests of what leaves the site: entries, messages, files and the report.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\check\outside
 * @covers     \local_activeguard\local\outside\alerts
 * @covers     \local_activeguard\local\outside\drill
 * @covers     \local_activeguard\local\outside\formatter
 * @covers     \local_activeguard\local\outside\forwarder
 * @covers     \local_activeguard\local\outside\signed_file
 * @covers     \local_activeguard\local\outside\web_target
 * @covers     \local_activeguard\output\report_page
 * @covers     \local_activeguard\task\send_outside
 */
final class outside_test extends \advanced_testcase {
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
        $this->setAdminUser();
    }

    /**
     * Creates a place that remembers what it got.
     *
     * @return target
     */
    private static function create_target(): target {
        return new class implements target {
            /** @var int[] Numbers of the entries. */
            public array $seqs = [];

            /** @var bool Whether it refuses everything. */
            public bool $isbroken = false;

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function send(array $rows): void {
                if ($this->isbroken) {
                    throw new \moodle_exception('outside_failed', 'local_activeguard', '', 503);
                }
                array_push($this->seqs, ...array_map('intval', array_column($rows, 'seq')));
            }
        };
    }

    /**
     * The last entry of the log.
     *
     * @return \stdClass
     */
    private static function last(): \stdClass {
        global $DB;
        return $DB->get_record(ledger::TABLE, ['seq' => ledger::head()->seq], '*', MUST_EXIST);
    }

    /**
     * Nothing about a person leaves the site, and special characters do not break the line.
     */
    public function test_formats(): void {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Ann']);
        recorder::write('finding', severity::CRITICAL, [
            'rule' => 'aws', 'place' => "a|b=c\\d\ne", 'reason' => 'Private words', 'address' => 'ann@example.org',
        ], (int) $user->id);
        $row = self::last();
        $json = formatter::json($row);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(['finding', 'critical', 1], [$data['event'], $data['severity'], $data['entry']]);
        $this->assertSame($row->rowhash, $data['signature']);
        $this->assertSame(16, strlen($data['actor']));
        $this->assertNull($data['about']);
        $cef = formatter::cef($row);
        $this->assertStringStartsWith('CEF:0|Nexterday|Active Guard|', $cef);
        $this->assertStringContainsString('|finding|New finding of a scanner|9|rt=', $cef);
        foreach ([$json, $cef, formatter::chat([$row])] as $text) {
            $this->assertStringNotContainsString("\n", $text);
            $this->assertStringNotContainsString('Private', $text);
            $this->assertStringNotContainsString('ann@', $text);
            $this->assertStringNotContainsString('"' . $user->id . '"', $text);
        }
        // The name of a setting is no secret.
        recorder::write('setting_changed', severity::WARNING, ['name' => 'allowframembedding', 'plugin' => 'core']);
        $this->assertSame('allowframembedding', formatter::fields(self::last())['details']['name']);
        // The name of a person is the same on one day, and another one on the next.
        $tomorrow = clone $row;
        $tomorrow->timecreated += DAYSECS;
        $this->assertSame($data['actor'], formatter::fields($row)['actor']);
        $this->assertNotSame($data['actor'], formatter::fields($tomorrow)['actor']);
    }

    /**
     * Entries arrive in order, each one once, also after the place outside was not reachable.
     */
    public function test_forwarder(): void {
        $target = self::create_target();
        $check = new check\outside();
        $this->assertSame('info', $check->get_result()->get_status());
        recorder::write('drill', severity::CRITICAL);
        $this->assertSame(0, forwarder::run($target), 'The past is not sent');
        foreach ([severity::WARNING, severity::INFO, severity::CRITICAL] as $severity) {
            recorder::write('drill', $severity);
        }
        $target->isbroken = true;
        try {
            forwarder::run($target);
            $this->fail('No exception');
        } catch (\moodle_exception $e) {
            $this->assertSame('outside_failed', $e->errorcode);
        }
        $this->assertSame('error', $check->get_result()->get_status());
        $target->isbroken = false;
        $this->assertSame(2, forwarder::run($target));
        $this->assertSame(0, forwarder::run($target));
        $this->assertSame([2, 4], $target->seqs);

        for ($i = 0; $i < 250; $i++) {
            recorder::write('drill', severity::WARNING);
        }
        $this->assertSame(250, forwarder::run($target));
        $this->assertSame(array_merge([2, 4], range(5, 254)), $target->seqs);

        // A new log goes on with the next number.
        archive::restart(make_request_directory() . '/old.jsonl');
        $target->seqs = [];
        recorder::write('drill', severity::WARNING);
        forwarder::run($target);
        $this->assertSame([255, 256], $target->seqs);

        set_config('outsideformat', 'json', 'local_activeguard');
        set_config('outsideurl', 'https://siem.example.org/in', 'local_activeguard');
        $this->assertSame('ok', $check->get_result()->get_status());
    }

    /**
     * The message is signed, and only a success of the receiver counts.
     */
    public function test_web_target(): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        recorder::write('drill', severity::WARNING);
        $curl = new class extends \curl {
            /** @var int Answer of the receiver. */
            public int $status = 204;
            /** @var string What was sent. */
            public string $body = '';

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function post($url, $params = '', $options = []) {
                $this->body = $params;
                return '';
            }

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function get_errno() {
                return 0;
            }

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function get_info() {
                return ['http_code' => $this->status];
            }
        };
        (new web_target('https://siem.example.org', 'json', 'abc', $curl))->send([self::last()]);
        $signature = hash_hmac('sha256', $curl->body, 'abc');
        $this->assertContains("X-Active-Guard-Signature: sha256=$signature", $curl->header);
        $this->assertSame('drill', json_decode($curl->body)->event);
        $wrong = [[302, 'https://a.example.org'], [500, 'https://a.example.org'], [200, 'http://a.example.org']];
        foreach ($wrong as [$status, $url]) {
            $curl->status = $status;
            try {
                (new web_target($url, 'cef', '', $curl))->send([self::last()]);
                $this->fail("$status $url");
            } catch (\moodle_exception $e) {
                $this->assertStringStartsWith('outside_', $e->errorcode);
            }
        }
    }

    /**
     * Administrators get one message for many entries, and the next one after a while.
     */
    public function test_alerts(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $reader = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/activeguard:viewledger', CAP_ALLOW, $role, SYSCONTEXTID);
        role_assign($role, $reader->id, SYSCONTEXTID);
        $DB->delete_records(ledger::TABLE);
        $sink = $this->redirectMessages();
        $this->assertSame(0, alerts::run());
        for ($i = 0; $i < 3; $i++) {
            recorder::write('drill', severity::CRITICAL);
        }
        recorder::write('command', severity::WARNING);
        $this->assertSame(2, alerts::run());
        $messages = $sink->get_messages();
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('Drill, no attack: 3', $messages[0]->fullmessage);
        $this->assertStringContainsString('(3)', $messages[0]->subject);

        recorder::write('drill', severity::CRITICAL);
        $this->assertSame(0, alerts::run(), 'Too early');
        $clock->bump(601);
        $this->assertSame(2, alerts::run());
        $clock->bump(601);
        $this->assertSame(0, alerts::run(), 'Nothing new');
        set_config('alerts', 0, 'local_activeguard');
        recorder::write('drill', severity::CRITICAL);
        $this->assertSame(0, alerts::run());
    }

    /**
     * A changed file, a changed proof and a missing one are noticed.
     */
    public function test_signed_file(): void {
        $file = make_request_directory() . '/log.jsonl';
        recorder::write('drill', severity::WARNING);
        recorder::write('drill', severity::WARNING);
        $this->assertSame(2, signed_file::write($file, 0, time() + 10));
        $this->assertTrue(signed_file::is_genuine($file));
        $content = file_get_contents($file);
        $this->assertCount(2, explode("\n", trim($content)));
        file_put_contents($file, str_replace('drill', 'drxll', $content));
        $this->assertFalse(signed_file::is_genuine($file));
        file_put_contents($file, $content);
        $this->assertTrue(signed_file::is_genuine($file));
        $proof = json_decode(file_get_contents("$file.sig"), true);
        file_put_contents("$file.sig", json_encode(['entries' => 5] + $proof));
        $this->assertFalse(signed_file::is_genuine($file));
        file_put_contents("$file.sig", '[]');
        $this->assertFalse(signed_file::is_genuine($file));
        unlink("$file.sig");
        $this->assertFalse(signed_file::is_genuine($file));
        $this->expectException(\moodle_exception::class);
        signed_file::write($file, 0, time());
    }

    /**
     * All steps of the drill succeed on a healthy site, and a damaged log is noticed.
     */
    public function test_drill(): void {
        global $DB;
        $results = drill::run();
        $this->assertSame(['log', 'chain', 'code', 'secret', 'ai', 'outside'], array_keys(array_filter($results)));
        $DB->set_field(ledger::TABLE, 'severity', 0, ['eventtype' => 'drill']);
        $results = drill::run();
        $this->assertFalse($results['chain']);
        $this->assertTrue($results['log']);
    }

    /**
     * The report has figures and names nobody.
     */
    public function test_report(): void {
        global $PAGE;
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Annabella']);
        recorder::write('drill', severity::CRITICAL, [], (int) $user->id);
        recorder::write('drill', severity::CRITICAL, [], (int) $user->id);
        $PAGE->set_url(new \moodle_url('/local/activeguard/report.php'));
        $output = $PAGE->get_renderer('core');
        $data = (new output\report_page(30))->export_for_template($output);
        $this->assertSame(2, $data['facts'][0]['number']);
        $this->assertSame(['Drill, no attack', 'Critical', 2], array_values($data['events'][0]));
        $html = $output->render_from_template('local_activeguard/report', $data);
        $this->assertStringNotContainsString('Annabella', $html);
        $this->assertStringNotContainsString('[[', $html);
    }

    /**
     * Names of files and tools stay here.
     */
    public function test_names_stay(): void {
        recorder::write('finding', severity::WARNING, ['rule' => 'package', 'place' => 'scorm/5/Ann Lee.zip: example.com']);
        $this->assertSame(['rule' => 'package'], formatter::fields(self::last())['details']);
    }
}
