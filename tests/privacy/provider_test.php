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

namespace local_activeguard\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\verifier;
use local_activeguard\local\severity;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\privacy\provider::class)]
/**
 * Tests of the privacy provider.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass Did something. */
    private \stdClass $ann;

    /** @var \stdClass Something was done to them. */
    private \stdClass $ben;

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        // PHPUnit empties the folder with the key file of the site after each test.
        unset_config('storedkey', 'local_activeguard');
        $this->ann = $this->getDataGenerator()->create_user(['firstname' => 'Ann']);
        $this->ben = $this->getDataGenerator()->create_user(['firstname' => 'Benedikt']);
        ledger::append('logged_in_as', severity::WARNING, [], (int) $this->ann->id, (int) $this->ben->id);
        ledger::append('setting_changed', severity::WARNING, ['name' => 'auth', 'plugin' => 'core'], (int) $this->ann->id);
    }

    /**
     * Every text of the description exists.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_activeguard'))->get_collection();
        $this->assertNotEmpty($items);
        $keys = [];
        foreach ($items as $item) {
            $keys = array_merge($keys, [$item->get_summary()], array_values($item->get_privacy_fields()));
        }
        foreach ($keys as $key) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'local_activeguard'), $key);
        }
    }

    /**
     * People are found in both roles.
     */
    public function test_find(): void {
        $system = \context_system::instance();
        foreach ([$this->ann, $this->ben] as $user) {
            $this->assertEquals([$system->id], provider::get_contexts_for_userid((int) $user->id)->get_contextids());
        }
        $other = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid((int) $other->id)->get_contextids());
        $list = new userlist($system, 'local_activeguard');
        provider::get_users_in_context($list);
        $this->assertEqualsCanonicalizing([$this->ann->id, $this->ben->id], $list->get_userids());
    }

    /**
     * The export of one person does not name the other.
     */
    public function test_export(): void {
        $system = \context_system::instance();
        provider::export_user_data(new approved_contextlist($this->ben, 'local_activeguard', [$system->id]));
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_activeguard')]);
        $this->assertCount(1, $data->entries);
        $this->assertStringNotContainsString('Ann', json_encode($data));
    }

    /**
     * After a deletion nothing about the person is left, and the log is still correct.
     */
    public function test_delete(): void {
        global $DB;
        $system = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->ben, 'local_activeguard', [$system->id]));
        $this->assertEmpty(provider::get_contexts_for_userid((int) $this->ben->id)->get_contextids());
        $this->assertEquals(1, $DB->count_records(ledger::TABLE, ['actorid' => $this->ann->id]));
        provider::delete_data_for_users(new approved_userlist($system, 'local_activeguard', [$this->ann->id]));
        $this->assertEquals(0, $DB->count_records(ledger::TABLE, ['actorid' => $this->ann->id]));
        $this->assertTrue((new verifier())->run()->ok);
    }

    /**
     * Everybody at once.
     */
    public function test_delete_all(): void {
        global $DB;
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertFalse($DB->record_exists_select(ledger::TABLE, 'actorid <> 0 OR targetid <> 0 OR iphash IS NOT NULL'));
        $this->assertTrue((new verifier())->run()->ok);
    }
}
