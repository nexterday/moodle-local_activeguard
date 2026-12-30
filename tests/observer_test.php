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

use local_activeguard\local\identity\token_watch;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\severity;

#[\PHPUnit\Framework\Attributes\CoversClass(token_watch::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\observer::class)]
/**
 * Tests of what is recorded.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\identity\token_watch
 * @covers     \local_activeguard\observer
 */
final class observer_test extends \advanced_testcase {
    /**
     * Observers run after a transaction, so the one of PHPUnit has to be off.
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
        // Forgets whose rights an earlier test has taken away.
        local\identity\pinned_admins::run();
        $this->setAdminUser();
    }

    /**
     * All entries as type and details.
     *
     * @return array[]
     */
    private function entries(): array {
        global $DB;
        return array_values(array_map(
            static fn(\stdClass $row): array => [$row->eventtype, json_decode($row->payloadjson, true)],
            $DB->get_records(ledger::TABLE, null, 'id')
        ));
    }

    /**
     * New and former administrators are recorded with the highest severity.
     */
    public function test_admins(): void {
        global $DB;
        add_to_config_log('siteadmins', '2,15', '2,16', null);
        add_to_config_log('siteadmins', '2,16', '2', 'core');
        $this->assertEquals([
            ['admin_added', []],
            ['admin_removed', []],
            ['admin_removed', []],
        ], $this->entries());
        $this->assertEquals([16, 15, 16], $DB->get_fieldset_select(ledger::TABLE, 'targetid', '1 = 1 ORDER BY id'));
        $this->assertEquals(severity::CRITICAL, $DB->get_field(ledger::TABLE, 'MIN(severity)', []));
    }

    /**
     * Of settings only the name is recorded, and only of those that matter.
     */
    public function test_settings(): void {
        global $DB;
        add_to_config_log('forcelogin', '1', 'secret value', null);
        add_to_config_log('enabled', '1', 'secret value', 'tool_mfa');
        add_to_config_log('enabled', null, '1', 'tool_mfa');
        add_to_config_log('debug', null, '0', null);
        add_to_config_log('theme', 'boost', 'classic', null);
        add_to_config_log('forcelogin', '1', '0', 'mod_page');
        $this->assertEquals([
            ['setting_changed', ['name' => 'forcelogin', 'plugin' => 'core']],
            ['setting_changed', ['name' => 'enabled', 'plugin' => 'tool_mfa']],
        ], $this->entries());
        $this->assertFalse($DB->record_exists_select(ledger::TABLE, $DB->sql_like('payloadjson', '?'), ['%secret%']));
    }

    /**
     * Roles count for the whole site, not in a course.
     */
    public function test_roles(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $user->id, \context_course::instance($course->id));
        role_assign($roleid, $user->id, \context_system::instance());
        role_unassign($roleid, $user->id, \context_system::instance()->id);
        $this->assertEquals([
            ['role_assigned', ['roleid' => $roleid]],
            ['role_unassigned', ['roleid' => $roleid]],
        ], $this->entries());
        $this->assertEquals($user->id, $DB->get_field(ledger::TABLE, 'MIN(targetid)', []));
    }

    /**
     * Logging in as somebody else and tokens made by a person are recorded.
     */
    public function test_login_as_and_tokens(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $context = \context_system::instance();
        $app = $DB->get_field('external_services', 'id', ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE]);
        $create = static fn(int $creatorid, int $userid, int $service): int => $DB->insert_record('external_tokens', [
            'token' => random_string(32), 'tokentype' => EXTERNAL_TOKEN_PERMANENT, 'userid' => $userid,
            'externalserviceid' => $service, 'contextid' => $context->id, 'creatorid' => $creatorid, 'timecreated' => time(),
        ]);
        $admin = (int) get_admin()->id;
        $create($admin, (int) $user->id, 99);
        $this->assertSame(0, token_watch::run());
        $create((int) $user->id, (int) $user->id, (int) $app);
        $create((int) $user->id, (int) $user->id, 99);
        $create($admin, $admin, (int) $app);
        $tokenid = $create($admin, (int) $user->id, 99);
        $this->assertSame(1, token_watch::run());
        $this->assertSame(0, token_watch::run());
        \core\event\user_loggedinas::create([
            'objectid' => $user->id, 'relateduserid' => $user->id, 'context' => $context,
            'other' => ['originalusername' => 'admin', 'loggedinasusername' => 'x'],
        ])->trigger();
        $this->assertEquals([['token_created', ['tokenid' => $tokenid]], ['logged_in_as', []]], $this->entries());
        $this->assertEquals(2, $DB->count_records(ledger::TABLE, ['actorid' => get_admin()->id, 'targetid' => $user->id]));
    }

    /**
     * What was rolled back never happened.
     */
    public function test_rollback(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $transaction = $DB->start_delegated_transaction();
        role_assign($DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id, \context_system::instance());
        try {
            $transaction->rollback(new \moodle_exception('error'));
        } catch (\moodle_exception $e) {
            $this->assertSame([], $this->entries());
        }
    }

    /**
     * The setting and the emergency switch stop the recording.
     */
    public function test_off(): void {
        global $CFG;
        // Switching it off is the last thing that is recorded.
        set_config('recording', 0, 'local_activeguard');
        add_to_config_log('recording', '1', '0', 'local_activeguard');
        $this->assertEquals([['setting_changed', ['name' => 'recording', 'plugin' => 'local_activeguard']]], $this->entries());
        $GLOBALS['DB']->delete_records(ledger::TABLE);
        set_config('recording', 0, 'local_activeguard');
        add_to_config_log('forcelogin', '1', '0', null);
        set_config('recording', 1, 'local_activeguard');
        $CFG->config_php_settings['local_activeguard_bypass'] = '1';
        add_to_config_log('forcelogin', '1', '0', null);
        $this->assertSame([], $this->entries());
        $CFG->config_php_settings['local_activeguard_bypass'] = '';
        add_to_config_log('forcelogin', '1', '0', null);
        $this->assertCount(1, $this->entries());
    }

    /**
     * A broken log does not stop what a person is doing.
     */
    public function test_fault_does_not_spread(): void {
        set_config('storedkey', 'broken', 'local_activeguard');
        add_to_config_log('forcelogin', '1', '0', null);
        $this->assertDebuggingCalled();
        $this->assertSame([], $this->entries());
    }
}
