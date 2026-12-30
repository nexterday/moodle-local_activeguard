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
use local_activeguard\local\identity\anchors;
use local_activeguard\local\identity\email_lock;
use local_activeguard\local\identity\pinned_admins;
use local_activeguard\local\identity\privileged;
use local_activeguard\local\identity\role_quarantine;
use local_activeguard\local\identity\service_guard;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\ledger\ledger;

#[\PHPUnit\Framework\Attributes\CoversClass(anchors::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(email_lock::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(pinned_admins::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(privileged::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(role_quarantine::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(service_guard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(session_guard::class)]
/**
 * Tests of the controls for the accounts of people with many rights.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\admin\setting_ranges
 * @covers     \local_activeguard\check\accounts
 * @covers     \local_activeguard\check\pinnedadmins
 * @covers     \local_activeguard\local\identity\anchors
 * @covers     \local_activeguard\local\identity\email_lock
 * @covers     \local_activeguard\local\identity\pinned_admins
 * @covers     \local_activeguard\local\identity\privileged
 * @covers     \local_activeguard\local\identity\role_quarantine
 * @covers     \local_activeguard\local\identity\service_guard
 * @covers     \local_activeguard\local\identity\session_guard
 * @covers     \local_activeguard\task\tell_old_address
 */
final class identity_test extends \advanced_testcase {
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
        $this->setAdminUser();
    }

    protected function tearDown(): void {
        global $SCRIPT;
        $SCRIPT = null;
        unset($_SERVER['HTTP_USER_AGENT']);
        parent::tearDown();
    }

    /**
     * Switches controls to "enforce", whatever stands in the way.
     *
     * @param string ...$ids
     */
    private function enforce(string ...$ids): void {
        foreach ($ids as $id) {
            set_config('mode_' . $id, policy::ENFORCE, 'local_activeguard');
        }
    }

    /**
     * Runs something and tells whether a control has stopped it.
     *
     * @param callable $action
     * @return bool
     */
    private function is_stopped(callable $action): bool {
        try {
            $action();
        } catch (\moodle_exception $e) {
            $this->assertContains($e->errorcode, ['stopped', 'stop_login', 'stop_service', 'stop_fence']);
            return true;
        }
        return false;
    }

    /**
     * Changes the address of an account in the way of the Moodle version.
     *
     * @param int $userid
     * @param string $email
     */
    private function update_user(int $userid, string $email): void {
        global $CFG;
        $data = (object) ['id' => $userid, 'email' => $email];
        if (method_exists(\core\user::class, 'update_user')) {
            \core\user::update_user($data);
        } else {
            require_once($CFG->dirroot . '/user/lib.php');
            user_update_user($data);
        }
    }

    /**
     * Number of entries of a kind.
     *
     * @param string $type
     * @return int
     */
    private function count_entries(string $type): int {
        global $DB;
        return $DB->count_records(ledger::TABLE, ['eventtype' => $type]);
    }

    /**
     * Creates a person who holds a role for the whole site.
     *
     * @param string $role
     * @return \stdClass
     */
    private function create_holder(string $role = 'manager'): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        role_assign($DB->get_field('role', 'id', ['shortname' => $role]), $user->id, \context_system::instance());
        return $user;
    }

    /**
     * Administrators and managers of the site count, other people do not.
     */
    public function test_privileged(): void {
        $manager = $this->create_holder();
        $creator = $this->create_holder('coursecreator');
        $this->assertTrue(privileged::is_one((int) get_admin()->id));
        $this->assertTrue(privileged::is_one((int) $manager->id));
        $this->assertFalse(privileged::is_one((int) $creator->id));
        $this->assertFalse(privileged::is_one(0));
        $this->setUser($creator);
        $this->assertFalse(privileged::is_present());
        $this->setUser($manager);
        $this->assertTrue(privileged::is_present());
        $this->setGuestUser();
        $this->assertFalse(privileged::is_present());
    }

    /**
     * An administrator who was added in the database loses the rights, the approved ones keep them.
     */
    public function test_pinned_admins(): void {
        global $CFG;
        $admin = (int) get_admin()->id;
        $stranger = (int) $this->getDataGenerator()->create_user()->id;
        $CFG->siteadmins = "$admin,$stranger";
        $this->enforce('admins');
        pinned_admins::run();
        $this->assertTrue(is_siteadmin($stranger));
        $this->assertNotNull(pinned_admins::obstacle());

        $CFG->config_php_settings['local_activeguard_pinned_admins'] = [$admin];
        $this->assertNull(pinned_admins::obstacle());
        set_config('mode_admins', policy::OBSERVE, 'local_activeguard');
        pinned_admins::run();
        $this->assertTrue(is_siteadmin($stranger));
        $this->enforce('admins');
        pinned_admins::run();
        $this->assertFalse(is_siteadmin($stranger));
        $this->assertTrue(is_siteadmin($admin));
        // Recorded once a day.
        $this->assertSame(1, $this->count_entries('admin_unapproved'));

        // The setting was replaced as a whole.
        $CFG->siteadmins = (string) $stranger;
        pinned_admins::run();
        $this->assertSame((string) $admin, $CFG->siteadmins);

        // A list without any usable account would lock out everybody.
        $CFG->config_php_settings['local_activeguard_pinned_admins'] = '999999';
        $CFG->siteadmins = "$admin,$stranger";
        pinned_admins::run();
        $this->assertTrue(is_siteadmin($admin));
        $this->assertSame('critical', (new check\pinnedadmins())->get_result()->get_status());
        $this->assertNotNull(pinned_admins::obstacle());

        // Whoever is not named cannot switch it on.
        $CFG->config_php_settings['local_activeguard_pinned_admins'] = (string) $admin;
        $this->setUser($stranger);
        $this->assertNotNull(pinned_admins::obstacle());
    }

    /**
     * The check reads the database, because the setting of the request is corrected already.
     */
    public function test_pinned_check(): void {
        global $CFG;
        $admin = (int) get_admin()->id;
        $status = static fn(): string => (new check\pinnedadmins())->get_result()->get_status();
        $this->assertSame('warning', $status());
        $CFG->config_php_settings['local_activeguard_pinned_admins'] = (string) $admin;
        $this->assertSame('ok', $status());
        set_config('siteadmins', $admin . ',' . $this->getDataGenerator()->create_user()->id);
        $this->enforce('admins');
        pinned_admins::run();
        $this->assertSame('critical', $status());
        $CFG->config_php_settings['siteadmins'] = (string) $admin;
        $this->assertSame('ok', $status());
    }

    /**
     * Only people with many rights need a known network.
     */
    public function test_fence(): void {
        $this->enforce('fence');
        $check = fn(): bool => $this->is_stopped([session_guard::class, 'check_place']);
        $this->assertFalse($check());
        $_SERVER['REMOTE_ADDR'] = '192.0.2.7';
        set_config('fence_ranges', "198.51.100.0/24\r\n192.0.2.0/24", 'local_activeguard');
        $this->assertFalse($check());
        set_config('fence_ranges', '198.51.100.0/24', 'local_activeguard');
        $this->assertTrue($check());
        $this->assertSame(1, $this->count_entries('outside_network'));
        set_config('mode_fence', policy::OBSERVE, 'local_activeguard');
        $this->assertFalse($check());
    }

    /**
     * A list that would lock out the person who saves it is refused, and so is nonsense.
     */
    public function test_ranges_setting(): void {
        $_SERVER['REMOTE_ADDR'] = '192.0.2.7';
        $setting = new admin\setting_ranges('local_activeguard/fence_ranges', '', '', '', PARAM_TEXT);
        foreach (['', '192.0.2.7', "192.0.2.0/24\n2001:db8::/32"] as $good) {
            $this->assertTrue($setting->validate($good), $good);
        }
        foreach (['198.51.100.0/24', '192.0.2.', 'office', '192.0.2.0/99'] as $bad) {
            $this->assertIsString($setting->validate($bad), $bad);
        }
    }

    /**
     * One change is normal, both together end the session.
     */
    public function test_binding(): void {
        $this->enforce('binding');
        $visit = function (string $address, string $browser): bool {
            $_SERVER['REMOTE_ADDR'] = $address;
            \core_useragent::instance(true, $browser);
            return $this->is_stopped([session_guard::class, 'check_binding']);
        };
        $this->assertFalse($visit('192.0.2.7', 'Browser A'));
        $this->assertFalse($visit('192.0.2.99', 'Browser A'));
        $this->assertFalse($visit('198.51.100.1', 'Browser A'));
        $this->assertFalse($visit('198.51.100.1', 'Browser A2'));
        $this->assertSame(1, $this->count_entries('session_changed'));
        $this->assertTrue($visit('203.0.113.1', 'Browser B'));
        $this->assertSame(1, $this->count_entries('session_moved'));
    }

    /**
     * Networks of both kinds of addresses.
     */
    public function test_network(): void {
        $this->assertSame(session_guard::network('192.0.2.1'), session_guard::network('192.0.2.200'));
        $this->assertNotSame(session_guard::network('192.0.2.1'), session_guard::network('192.0.3.1'));
        $this->assertSame(session_guard::network('2001:db8:1:2::1'), session_guard::network('2001:db8:1:ffff::9'));
        $this->assertNotSame(session_guard::network('2001:db8:1::1'), session_guard::network('2001:db8:2::1'));
        $this->assertSame('', session_guard::network('nonsense'));
    }

    /**
     * The other sessions of an administrator end, those of other people stay.
     */
    public function test_sessions(): void {
        $user = $this->getDataGenerator()->create_user();
        $admin = (int) get_admin()->id;
        $count = static fn(int $userid): int => count(\core\session\manager::get_sessions_by_userid($userid));
        foreach ([$admin, $admin, (int) $user->id] as $userid) {
            $this->add_session($userid);
        }
        session_guard::logged_in($admin);
        $this->assertSame(2, $count($admin));
        $this->enforce('sessions');
        session_guard::logged_in($admin);
        session_guard::logged_in((int) $user->id);
        $this->assertSame(0, $count($admin));
        $this->assertSame(1, $count((int) $user->id));
        $this->assertSame(2, $this->count_entries('second_session'));
    }

    /**
     * Writes a session for a person.
     *
     * @param int $userid
     */
    private function add_session(int $userid): void {
        global $DB;
        $DB->insert_record('sessions', [
            'state' => 0, 'sid' => random_string(32), 'userid' => $userid, 'timecreated' => time(),
            'timemodified' => time(), 'firstip' => '192.0.2.1', 'lastip' => '192.0.2.1',
        ]);
    }

    /**
     * The address of an administrator changes only shortly after a login, and the old address gets a message.
     */
    public function test_email(): void {
        global $DB, $USER;
        $this->enforce('email');
        $manager = $this->create_holder();
        $student = $this->getDataGenerator()->create_user();
        $change = fn(\stdClass $user, string $email): bool => $this->is_stopped(
            fn() => $this->update_user((int) $user->id, $email)
        );
        $USER->currentlogin = time() - HOURSECS;
        $this->assertTrue($change($manager, 'new@example.org'));
        $this->assertFalse($change($student, 'student@example.org'));
        $this->assertSame($manager->email, $DB->get_field('user', 'email', ['id' => $manager->id]));

        $USER->currentlogin = time();
        $this->assertFalse($change($manager, 'new@example.org'));
        $sink = $this->redirectEmails();
        $this->runAdhocTasks(task\tell_old_address::class);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame($manager->email, $messages[0]->to);
        $this->assertStringNotContainsString('new@example.org', $messages[0]->body);
        $this->assertSame([1, 1], [$this->count_entries('login_too_old'), $this->count_entries('email_changed')]);
    }

    /**
     * The link for confirming an address does not help somebody with a stolen session, and a synchronisation still works.
     */
    public function test_email_without_login(): void {
        global $SCRIPT;
        $this->enforce('email');
        $manager = $this->create_holder();
        $this->setUser(null);
        $change = fn(string $email): bool => $this->is_stopped(
            fn() => $this->update_user((int) $manager->id, $email)
        );
        $SCRIPT = '/user/emailupdate.php';
        $this->assertTrue($change('stolen@example.org'));
        $SCRIPT = '/login/index.php';
        $this->assertFalse($change('directory@example.org'));
    }

    /**
     * A role for the whole site stays only if an administrator or another plugin has given it.
     */
    public function test_roles(): void {
        global $DB;
        $this->enforce('roles');
        $system = \context_system::instance();
        $role = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $has = static fn(\stdClass $user): bool => $DB->record_exists(
            'role_assignments',
            ['userid' => $user->id, 'contextid' => $system->id]
        );
        $byadmin = $this->create_holder();
        $this->assertTrue($has($byadmin));

        $this->setUser($byadmin);
        [$bymanager, $byplugin, $incourse] = array_map(fn() => $this->getDataGenerator()->create_user(), [1, 2, 3]);
        role_assign($role, $bymanager->id, $system);
        role_assign($role, $byplugin->id, $system, 'auth_ldap');
        $course = \context_course::instance($this->getDataGenerator()->create_course()->id);
        role_assign($role, $incourse->id, $course);
        $this->assertFalse($has($bymanager));
        $this->assertTrue($has($byplugin));
        $this->assertTrue($DB->record_exists('role_assignments', ['userid' => $incourse->id, 'contextid' => $course->id]));
        $this->assertSame(1, $this->count_entries('role_unapproved'));
    }

    /**
     * Web services work for service accounts, but not for administrators.
     */
    public function test_services(): void {
        $check = fn(): bool => $this->is_stopped(static fn() => service_guard::check((int) $GLOBALS['USER']->id));
        $this->assertFalse($check());
        $this->assertSame(1, $this->count_entries('admin_service'));
        $this->enforce('services');
        $this->assertTrue($check());
        $this->setUser($this->create_holder());
        $this->assertFalse($check());

        $this->enforce('fence');
        $_SERVER['REMOTE_ADDR'] = '192.0.2.7';
        set_config('fence_ranges', '198.51.100.0/24', 'local_activeguard');
        $this->assertTrue($check());
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse($check());
    }

    /**
     * Files that belong to a token are guarded too, although no web service answers.
     */
    public function test_services_files(): void {
        global $DB, $SCRIPT;
        $this->enforce('services');
        $user = $this->getDataGenerator()->create_user();
        foreach (['aaa' => get_admin()->id, 'bbb' => $user->id] as $token => $userid) {
            $DB->insert_record('external_tokens', [
                'token' => $token, 'tokentype' => EXTERNAL_TOKEN_PERMANENT, 'userid' => $userid, 'externalserviceid' => 1,
                'contextid' => 1, 'creatorid' => 2, 'timecreated' => 1,
            ]);
        }
        $this->setUser(null);
        $visit = function (string $token): bool {
            $_GET['token'] = $token;
            return $this->is_stopped([service_guard::class, 'run']);
        };
        $SCRIPT = '/webservice/pluginfile.php';
        $this->assertSame([true, false, false], [$visit('aaa'), $visit('bbb'), $visit('zzz')]);
        $SCRIPT = '/pluginfile.php';
        $this->assertFalse($visit('aaa'));
        unset($_GET['token']);
    }

    /**
     * A change in the database is found once, a change through Moodle is none.
     */
    public function test_anchors(): void {
        global $DB;
        $this->enforce('anchors');
        $manager = $this->create_holder();
        $status = static fn(): string => (new check\accounts())->get_result()->get_status();
        $this->assertSame(0, anchors::check());
        $this->assertSame(2, $DB->count_records(anchors::TABLE));

        $this->update_user((int) $manager->id, 'other@example.org');
        update_internal_user_password($manager, 'Another-1-password');
        $this->assertSame(0, anchors::check());
        $this->assertSame('ok', $status());

        $this->add_session((int) $manager->id);
        $DB->set_field('user', 'password', 'planted', ['id' => $manager->id]);
        $this->assertSame(1, anchors::check());
        $this->assertSame(0, anchors::check());
        $this->assertSame([], \core\session\manager::get_sessions_by_userid((int) $manager->id));
        $this->assertSame(1, $this->count_entries('account_tampered'));
        $this->assertSame('critical', $status());

        // A new password through Moodle settles it.
        $manager = $DB->get_record('user', ['id' => $manager->id]);
        update_internal_user_password($manager, 'Third-1-password');
        $this->assertSame('ok', $status());
        $this->assertSame(0, anchors::check());

        // Without the role nothing is kept about the person.
        role_unassign_all(['userid' => $manager->id]);
        anchors::check();
        $this->assertFalse($DB->record_exists(anchors::TABLE, ['userid' => $manager->id]));
    }

    /**
     * What is stored about a person can be exported and deleted.
     */
    public function test_privacy(): void {
        global $DB;
        $manager = $this->create_holder();
        anchors::check();
        $DB->delete_records(ledger::TABLE);
        $contexts = privacy\provider::get_contexts_for_userid((int) $manager->id);
        $this->assertCount(1, $contexts);
        $ids = $contexts->get_contextids();
        $approved = new \core_privacy\local\request\approved_contextlist($manager, 'local_activeguard', $ids);
        privacy\provider::export_user_data($approved);
        $path = array_map(static fn(string $key): string => get_string($key, 'local_activeguard'), [
            'pluginname',
            'privacy:metadata:anchors',
        ]);
        $data = \core_privacy\local\request\writer::with_context(\context_system::instance())->get_data($path);
        $this->assertCount(1, $data->rows);
        privacy\provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists(anchors::TABLE, ['userid' => $manager->id]));
        $this->assertTrue($DB->record_exists(anchors::TABLE, ['userid' => get_admin()->id]));
    }
}
