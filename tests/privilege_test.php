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

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\privilege\dormant_roles;
use local_activeguard\local\privilege\elevation;

#[\PHPUnit\Framework\Attributes\CoversClass(dormant_roles::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(elevation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\output\elevate_page::class)]
/**
 * Tests of rights that end.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\check\categorymanagers
 * @covers     \local_activeguard\check\dormant
 * @covers     \local_activeguard\local\privilege\dormant_roles
 * @covers     \local_activeguard\local\privilege\elevation
 * @covers     \local_activeguard\output\elevate_page
 */
final class privilege_test extends \advanced_testcase {
    /** @var string Password of the person. */
    private const PASSWORD = 'Orchid-7-harbour';

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
    }

    /**
     * Logs in somebody whom config.php names.
     *
     * @param \core\clock $clock
     * @return int
     */
    private function login_eligible(\core\clock $clock): int {
        global $CFG, $USER;
        $user = $this->getDataGenerator()->create_user(['password' => self::PASSWORD]);
        $this->setUser($user);
        $USER->currentlogin = $clock->time();
        $CFG->config_php_settings['local_activeguard_elevatable'] = $user->id . ', 999999';
        return (int) $user->id;
    }

    /**
     * Whether the person is an administrator in a new request.
     *
     * @param int $userid
     * @return bool
     */
    private function is_admin_next(int $userid): bool {
        global $CFG, $DB;
        $CFG->siteadmins = $DB->get_field('config', 'value', ['name' => 'siteadmins']);
        elevation::run();
        return is_siteadmin($userid);
    }

    /**
     * The right begins and ends by itself, and the database never knows about it.
     */
    public function test_time(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $userid = $this->login_eligible($clock);
        $this->assertFalse($this->is_admin_next($userid));
        elevation::start(30, ' Restore a course ', '4711', self::PASSWORD);
        $this->assertTrue($this->is_admin_next($userid));
        $this->assertTrue(has_capability('moodle/site:config', \context_system::instance()));
        $this->assertSame(1, elevation::count_running());
        $clock->bump(30 * MINSECS - 1);
        $this->assertTrue($this->is_admin_next($userid));
        $clock->bump(1);
        $this->assertFalse($this->is_admin_next($userid));
        $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()));
        $this->assertSame(0, elevation::count_running());
        $this->assertStringNotContainsString((string) $userid, $DB->get_field('config', 'value', ['name' => 'siteadmins']));
    }

    /**
     * It can be ended early, and a new one replaces the running one.
     */
    public function test_end(): void {
        global $DB;
        $userid = $this->login_eligible($this->mock_clock_with_frozen());
        elevation::start(60, 'One', '', self::PASSWORD);
        elevation::start(15, 'Two', '', self::PASSWORD);
        $this->assertSame(1, elevation::count_running());
        elevation::end($userid);
        $this->assertFalse($this->is_admin_next($userid));
        $types = $DB->get_fieldset_select(ledger::TABLE, 'eventtype', '1 = 1 ORDER BY id');
        $this->assertSame(['elevation_started', 'elevation_ended', 'elevation_started', 'elevation_ended'], $types);
    }

    /**
     * Rows that did not come from the plugin, or belong to another session, give no right.
     */
    public function test_forged(): void {
        global $CFG, $DB;
        $userid = $this->login_eligible($this->mock_clock_with_frozen());
        elevation::start(15, 'One', '', self::PASSWORD);
        $row = $DB->get_record(elevation::TABLE, []);
        $DB->set_field(elevation::TABLE, 'timeexpires', $row->timeexpires + DAYSECS);
        $this->assertFalse($this->is_admin_next($userid));
        $DB->set_field(elevation::TABLE, 'timeexpires', $row->timeexpires);
        $this->assertTrue($this->is_admin_next($userid));
        $DB->set_field(elevation::TABLE, 'sessionhash', str_repeat('0', 64));
        $this->assertFalse($this->is_admin_next($userid));
        $DB->set_field(elevation::TABLE, 'sessionhash', $row->sessionhash);
        $CFG->config_php_settings['local_activeguard_elevatable'] = '999999';
        $this->assertFalse($this->is_admin_next($userid));
    }

    /**
     * Who cannot start it.
     */
    public function test_refused(): void {
        global $CFG, $DB, $USER;
        $_SERVER['HTTP_USER_AGENT'] = 'Test';
        $clock = $this->mock_clock_with_frozen();
        $userid = $this->login_eligible($clock);
        $try = function (int $minutes = 15, string $reason = 'Why', string $password = self::PASSWORD): string {
            try {
                elevation::start($minutes, $reason, '', $password);
            } catch (\moodle_exception $e) {
                return $e->errorcode;
            }
            return '';
        };
        $this->assertSame('elevate_wrongpassword', $try(15, 'Why', 'wrong'));
        $this->assertSame('elevate_wrongpassword', $try(15, 'Why', ''));
        $this->assertSame('invalidformdata', $try(9999));
        $this->assertSame('invalidformdata', $try(15, '  '));
        $USER->currentlogin = $clock->time() - HOURSECS;
        $this->assertSame('stop_login', $try());
        $USER->currentlogin = $clock->time();
        $CFG->config_php_settings['local_activeguard_elevatable'] = '999999';
        $this->assertSame('nopermissions', $try());
        $CFG->config_php_settings['local_activeguard_elevatable'] = $userid;
        $CFG->config_php_settings['local_activeguard_bypass'] = true;
        $this->assertSame('nopermissions', $try());
        unset($CFG->config_php_settings['local_activeguard_bypass']);

        // An administrator who is logged in as this person does not get the right through it.
        $this->setAdminUser();
        \core\session\manager::loginas($userid, \context_system::instance());
        $this->assertSame('nopermissions', $try());
        $this->assertSame(0, $DB->count_records(elevation::TABLE));
    }

    /**
     * Saving the list of administrators during the time does not make the right last.
     */
    public function test_saving_admins(): void {
        global $CFG, $DB;
        $userid = $this->login_eligible($this->mock_clock_with_frozen());
        $new = $this->getDataGenerator()->create_user()->id;
        elevation::start(15, 'New colleague', '', self::PASSWORD);
        elevation::run();
        // What the page of Moodle does.
        $old = $CFG->siteadmins;
        set_config('siteadmins', "$old,$new");
        add_to_config_log('siteadmins', $old, "$old,$new", 'core');
        $stored = explode(',', $DB->get_field('config', 'value', ['name' => 'siteadmins']));
        $this->assertContains((string) $new, $stored);
        $this->assertNotContains((string) $userid, $stored);
        $this->assertTrue(is_siteadmin($userid));
    }

    /**
     * Only people named in config.php find the page in their menu.
     */
    public function test_menu(): void {
        global $CFG, $PAGE;
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $PAGE->set_url('/my/index.php');
        $urls = static function () use ($user, $CFG, $PAGE): string {
            if (method_exists(\core\user::class, 'get_user_navigation_info')) {
                $info = \core\user::get_user_navigation_info($user, $PAGE);
            } else {
                require_once($CFG->dirroot . '/user/lib.php');
                $info = user_get_user_navigation_info($user, $PAGE);
            }
            return implode(' ', array_map(static fn($item): string => (string) ($item->url ?? ''), $info->navitems));
        };
        $this->assertStringNotContainsString('/local/activeguard/elevate.php', $urls());
        $CFG->config_php_settings['local_activeguard_elevatable'] = $user->id;
        $this->assertStringContainsString('/local/activeguard/elevate.php', $urls());
        $this->assertDebuggingNotCalled();
    }

    /**
     * The page shows the own times, or those of everybody.
     */
    public function test_page(): void {
        global $PAGE;
        $userid = $this->login_eligible($this->mock_clock_with_frozen());
        elevation::start(15, 'A & B <b>x</b>', '4711', self::PASSWORD);
        $PAGE->set_url('/local/activeguard/elevate.php');
        $output = $PAGE->get_renderer('core');
        $data = (new output\elevate_page($userid, elevation::present($userid), 0))->export_for_template($output);
        $this->assertCount(1, $data['rows']);
        $html = $output->render_from_template('local_activeguard/elevate', $data);
        $this->assertStringContainsString('A &amp; B x', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertSame([], (new output\elevate_page(999999, null, 0))->export_for_template($output)['rows']);
        $this->assertCount(1, (new output\elevate_page(null, null, 0))->export_for_template($output)['rows']);
    }

    /**
     * Only roles count that are old, far-reaching, given by a person, and whose owner stays away.
     */
    public function test_dormant(): void {
        global $DB;
        $this->setAdminUser();
        $long = time() - 100 * DAYSECS;
        $roles = $DB->get_records_menu('role', null, '', 'shortname, id');
        $category = \context_coursecat::instance($this->getDataGenerator()->create_category()->id);
        $course = \context_course::instance($this->getDataGenerator()->create_course()->id);
        $system = \context_system::instance();
        $give = function (string $role, \context $context, int $lastaccess, string $component = '') use ($roles, $long, $DB): int {
            $user = $this->getDataGenerator()->create_user(['lastaccess' => $lastaccess, 'timecreated' => $long]);
            $id = role_assign($roles[$role], $user->id, $context, $component);
            $DB->set_field('role_assignments', 'timemodified', $long, ['id' => $id]);
            return $id;
        };
        $dormant = [$give('manager', $system, $long), $give('coursecreator', $category, 0)];
        $give('manager', $system, time());
        $give('manager', $course, $long);
        $give('editingteacher', $category, $long);
        $give('manager', $system, $long, 'auth_ldap');
        // A service account calls web services, which Moodle does not count as a visit.
        $service = $DB->get_field('role_assignments', 'userid', ['id' => $give('manager', $system, $long)]);
        $DB->insert_record('external_tokens', [
            'token' => 'abc', 'tokentype' => EXTERNAL_TOKEN_PERMANENT, 'userid' => $service, 'externalserviceid' => 1,
            'contextid' => 1, 'creatorid' => 2, 'timecreated' => 1, 'lastaccess' => time(),
        ]);
        $new = $give('manager', $system, 0);
        $DB->set_field('role_assignments', 'timemodified', time(), ['id' => $new]);
        $this->assertSame($dormant, array_map('intval', array_keys(dormant_roles::find())));
        $this->assertSame('warning', (new check\dormant())->get_result()->get_status());

        $this->expectOutputRegex('/^Role/');
        $this->assertSame(2, dormant_roles::check());
        $this->assertSame(2, dormant_roles::check());
        $this->assertSame(2, $DB->count_records(ledger::TABLE, ['eventtype' => 'dormant_role']));
        set_config('mode_dormant', policy::ENFORCE, 'local_activeguard');
        $this->assertSame(2, dormant_roles::check());
        $this->assertSame([], dormant_roles::find());
        $this->assertSame('ok', (new check\dormant())->get_result()->get_status());
        $this->assertSame(4, $DB->count_records(ledger::TABLE, ['eventtype' => 'dormant_role']));
    }

    /**
     * People who manage a category are counted, and messages to everybody are named.
     */
    public function test_category_managers(): void {
        global $DB;
        $status = static fn(): string => (new check\categorymanagers())->get_result()->get_status();
        $this->assertSame('na', $status());
        $category = \context_coursecat::instance($this->getDataGenerator()->create_category()->id);
        $role = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($role, $this->getDataGenerator()->create_user()->id, $category);
        set_config('messagingallusers', 0);
        $this->assertSame('info', $status());
        set_config('messagingallusers', 1);
        $this->assertSame('warning', $status());
    }

    /**
     * The last permanent administrator stays, whoever saves the list.
     */
    public function test_last_admin(): void {
        global $CFG, $DB;
        $userid = $this->login_eligible($this->mock_clock_with_frozen());
        $stored = $CFG->siteadmins;
        elevation::start(15, 'Cleaning up', '', self::PASSWORD);
        elevation::run();
        $old = $CFG->siteadmins;
        set_config('siteadmins', (string) $userid);
        add_to_config_log('siteadmins', $old, (string) $userid, 'core');
        $this->assertSame($stored, $DB->get_field('config', 'value', ['name' => 'siteadmins']));
        $this->assertSame(1, $DB->count_records(ledger::TABLE, ['eventtype' => 'setting_restored']));
    }

    /**
     * Without an entry in the log there is no right.
     */
    public function test_not_recorded(): void {
        $userid = $this->login_eligible($this->mock_clock_with_frozen());
        set_config('storedkey', 'broken', 'local_activeguard');
        try {
            elevation::start(15, 'Why', '', self::PASSWORD);
            $this->fail('Started');
        } catch (\Throwable $e) {
            unset_config('storedkey', 'local_activeguard');
            $this->assertNull(elevation::present($userid));
            $this->assertFalse($this->is_admin_next($userid));
        }
    }
}
