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

use local_activeguard\local\dashboard;
use local_activeguard\local\ledger\export;
use local_activeguard\local\ledger\filter;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\reader;
use local_activeguard\local\severity;

#[\PHPUnit\Framework\Attributes\CoversClass(filter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(reader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(export::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(dashboard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\output\health_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\output\ledger_page::class)]
/**
 * Tests of what people see of the log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\ledger\filter
 * @covers     \local_activeguard\local\ledger\reader
 * @covers     \local_activeguard\local\ledger\export
 * @covers     \local_activeguard\local\ledger\names
 * @covers     \local_activeguard\local\dashboard
 * @covers     \local_activeguard\output\health_page
 * @covers     \local_activeguard\output\ledger_page
 */
final class reader_test extends \advanced_testcase {
    /** @var int A time at the start of an hour. */
    private const NOW = 1798635600;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(self::NOW);
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
        dashboard::refresh();
        $this->setAdminUser();
    }

    /**
     * Writes an entry as it is stored.
     *
     * @param int $seq
     * @param array $fields
     */
    private function entry(int $seq, array $fields = []): void {
        global $DB;
        $DB->insert_record(ledger::TABLE, (object) ($fields + [
            'seq' => $seq, 'eventtype' => 'setting_changed', 'severity' => severity::WARNING, 'actorid' => 0,
            'targetid' => 0, 'payloadjson' => '{"plugin":"core","name":"auth"}', 'timecreated' => self::NOW + 1,
        ]));
    }

    /**
     * Places of the entries that a page starts its lines with.
     *
     * @param filter $filter
     * @param int $before
     * @return int[]
     */
    private function seqs(filter $filter, int $before = 0): array {
        return array_map(static fn(\stdClass $line): int => (int) $line->row->seq, reader::page($filter, $before)[0]);
    }

    /**
     * Without a choice only what matters of the last week is shown.
     */
    public function test_default(): void {
        $this->entry(1, ['timecreated' => self::NOW - 8 * DAYSECS]);
        $this->entry(2, ['timecreated' => self::NOW - 6 * DAYSECS]);
        $this->entry(3, ['severity' => severity::INFO]);
        $this->entry(4, ['severity' => severity::CRITICAL]);
        $this->assertSame([4, 2], $this->seqs(new filter()));
        $this->assertSame([4], $this->seqs(new filter('critical')));
        $this->assertSame([4, 3, 2, 1], $this->seqs(new filter('all', 0)));
        $this->assertSame([1], $this->seqs(new filter(entry: 1)));
        $this->assertSame([], (new filter('nonsense', 5, 'nonsense'))->params());
    }

    /**
     * The same thing done again and again takes one line, in the order of the newest.
     */
    public function test_groups(): void {
        for ($i = 1; $i <= 120; $i++) {
            $this->entry($i, ['actorid' => 5, 'targetid' => $i]);
        }
        $this->entry(121, ['actorid' => 6]);
        $this->entry(122, ['actorid' => 5]);
        $this->entry(123, ['actorid' => 5, 'timecreated' => self::NOW - 1]);
        [$lines, $next] = reader::page(new filter());
        $this->assertSame([1, 121, 1], array_column($lines, 'count'));
        $this->assertCount(121, $lines[1]->targets);
        $this->assertSame(0, $next);

        // Opened, each entry has a line of its own, and the pages follow each other without a gap.
        $filter = new filter('all', 7, 'setting_changed', '', 0, 5, self::NOW);
        $found = [];
        $before = 0;
        do {
            [$lines, $before] = reader::page($filter, $before);
            $this->assertLessThanOrEqual(reader::PAGE, count($lines));
            $found = array_merge($found, array_map(static fn(\stdClass $line): int => (int) $line->row->seq, $lines));
        } while ($before);
        $this->assertSame([122, ...range(120, 1)], $found);
    }

    /**
     * Pages of different lines neither skip nor repeat anything.
     */
    public function test_pages(): void {
        for ($i = 1; $i <= 130; $i++) {
            $this->entry($i, ['actorid' => $i]);
        }
        $filter = new filter();
        [$first, $next] = reader::page($filter);
        [$second, $next] = reader::page($filter, $next);
        [$third, $end] = reader::page($filter, $next);
        $this->assertSame(0, $end);
        $all = array_merge($first, $second, $third);
        $this->assertSame(range(130, 1), array_map(static fn(\stdClass $line): int => (int) $line->row->seq, $all));
    }

    /**
     * The name of a person finds what they did and what was done to them.
     */
    public function test_person(): void {
        $ann = $this->getDataGenerator()->create_user(['firstname' => 'Ann', 'lastname' => 'O\'Neil 100%']);
        $bob = $this->getDataGenerator()->create_user(['firstname' => 'Bob', 'lastname' => 'Example']);
        $this->entry(1, ['actorid' => $ann->id]);
        $this->entry(2, ['actorid' => $bob->id, 'targetid' => $ann->id, 'eventtype' => 'logged_in_as']);
        $this->entry(3, ['actorid' => $bob->id]);
        $this->assertSame([2, 1], $this->seqs(new filter(person: ' ann o\'neil 100% ')));
        $this->assertSame([3, 2], $this->seqs(new filter(person: 'Bob')));
        $this->assertSame([], $this->seqs(new filter(person: 'Bob_')));
        $this->assertSame([], $this->seqs(new filter(person: 'Nobody')));
    }

    /**
     * Texts of people reach the page and the file without becoming code.
     */
    public function test_output(): void {
        global $DB, $PAGE;
        $PAGE->set_url('/local/activeguard/ledger.php');
        $output = $PAGE->get_renderer('core');
        $user = $this->getDataGenerator()->create_user();
        // As it can be in the database of an old site.
        $DB->update_record('user', (object) ['id' => $user->id, 'firstname' => '=1+1', 'lastname' => '<b>Ann</b> & Co']);
        $this->entry(1, ['actorid' => $user->id, 'targetid' => 999999]);
        $this->entry(2, ['eventtype' => 'entries_erased', 'payloadjson' => '{"seqs":[4,5]}', 'erased' => 0]);
        $this->entry(3, ['erased' => 1, 'payloadjson' => null, 'timecreated' => self::NOW - HOURSECS]);
        $page = new \local_activeguard\output\ledger_page(new filter(), 0);
        $html = $output->render_from_template('local_activeguard/ledger', $page->export_for_template($output));
        $this->assertStringContainsString('=1+1 &lt;b&gt;Ann&lt;/b&gt; &amp; Co', $html);
        $this->assertStringNotContainsString('<b>Ann', $html);
        $this->assertStringContainsString('core / auth', $html);
        $this->assertStringContainsString('Entries: 2', $html);
        $this->assertStringContainsString('Deleted user (999999)', $html);

        $lines = iterator_to_array(export::lines(new filter()), false);
        $this->assertCount(3, $lines);
        $this->assertSame('\'=1+1 <b>Ann</b> & Co', $lines[2][5]);
        $this->assertCount(count(export::columns()), $lines[0]);
    }

    /**
     * Every event can be described, and the names of the choices exist.
     */
    public function test_texts(): void {
        $this->assertContains('admin_added', filter::types());
        foreach (['ledger', 'health'] as $name) {
            $source = file_get_contents(__DIR__ . "/../templates/$name.mustache");
            preg_match_all('/{{#str}} (\w+), local_activeguard/', $source, $found);
            foreach ($found[1] as $key) {
                $this->assertTrue(get_string_manager()->string_exists($key, 'local_activeguard'), $key);
            }
        }
    }

    /**
     * The chart has one bar for each day, and the figures fit the lists they lead to.
     */
    public function test_figures(): void {
        $this->entry(1);
        $this->entry(2, ['severity' => severity::CRITICAL, 'timecreated' => self::NOW - 2 * DAYSECS]);
        $this->entry(3, ['severity' => severity::INFO, 'timecreated' => self::NOW - 29 * DAYSECS]);
        $this->entry(4, ['timecreated' => self::NOW - 40 * DAYSECS]);
        $log = dashboard::log()->data;
        $this->assertSame([0, 1, 0], $log['day']);
        $this->assertSame([0, 1, 1], $log['week']);
        $this->assertCount(30, $log['chart']);
        $days = array_values($log['chart']);
        $this->assertSame([0, 1, 0], $days[29]);
        $this->assertSame([0, 0, 1], $days[27]);
        $this->assertSame([1, 0, 0], $days[0]);
        $this->assertSame(3, array_sum(array_map('array_sum', $days)));
    }

    /**
     * Figures are kept for five minutes, or until somebody asks for new ones.
     */
    public function test_kept(): void {
        $clock = $this->mock_clock_with_frozen(self::NOW);
        $this->assertSame([0, 0, 0], dashboard::log()->data['day']);
        $this->entry(1, ['timecreated' => self::NOW]);
        $this->assertSame([0, 0, 0], dashboard::log()->data['day']);
        dashboard::refresh();
        $this->assertSame([0, 1, 0], dashboard::log()->data['day']);
        $this->entry(2, ['timecreated' => self::NOW]);
        $clock->bump(301);
        $this->assertSame([0, 2, 0], dashboard::log()->data['day']);
    }

    /**
     * The check that opens pages of the site runs in the task only, and the dashboard shows its result.
     */
    public function test_slow_checks(): void {
        $find = static fn(): array => array_values(array_filter(
            \local_activeguard\local\health::run(),
            static fn(array $row): bool => $row['name'] === get_string('check_publicpaths_name', 'report_security')
        ))[0];
        $this->assertSame('info', $find()['level']);
        \curl::mock_response('');
        (new \local_activeguard\task\check_site())->execute();
        $this->assertNotSame(get_string('checklater', 'local_activeguard'), $find()['summary']);
    }

    /**
     * Without the right to see the log there are no figures from it.
     */
    public function test_rights(): void {
        global $PAGE;
        $PAGE->set_url('/local/activeguard/status.php');
        $output = $PAGE->get_renderer('core');
        $this->entry(1);
        $data = (new \local_activeguard\output\health_page())->export_for_template($output);
        $this->assertCount(4, $data['tiles']);
        $this->assertNotNull($data['chart']);
        $this->assertLessThanOrEqual(5, count($data['open']));
        $this->assertSame(count(dashboard::checks()->data), count($data['open']) + count($data['more']) + count($data['done']));

        $this->setUser($this->getDataGenerator()->create_user());
        $data = (new \local_activeguard\output\health_page())->export_for_template($output);
        $this->assertCount(2, $data['tiles']);
        $this->assertNull($data['chart']);
        $this->assertNull($data['tiles'][0]['url']);
    }
}
