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
use local_activeguard\local\identity\privileged;
use local_activeguard\local\identity\protected_accounts;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\privilege\elevation;

#[\PHPUnit\Framework\Attributes\CoversClass(anchors::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(privileged::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(protected_accounts::class)]
/**
 * Tests of the ways to take over an account that has or can get many rights.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\identity\anchors
 * @covers     \local_activeguard\local\identity\privileged
 * @covers     \local_activeguard\local\identity\protected_accounts
 */
final class takeover_test extends \advanced_testcase {
    /** @var string A password that a thief knows. */
    private const KNOWN = 'Lantern-4-meadow';

    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
    }

    protected function tearDown(): void {
        global $SCRIPT;
        $SCRIPT = null;
        parent::tearDown();
    }

    /**
     * Creates a person whom config.php names, and a manager of the site.
     *
     * @return \stdClass[] person and manager
     */
    private function create_people(): array {
        global $CFG, $DB;
        $person = $this->getDataGenerator()->create_user(['password' => 'Orchid-7-harbour']);
        $manager = $this->getDataGenerator()->create_user();
        role_assign($DB->get_field('role', 'id', ['shortname' => 'manager']), $manager->id, \context_system::instance());
        $CFG->config_php_settings['local_activeguard_elevatable'] = $person->id;
        return [$person, $manager];
    }

    /**
     * Changes an account in the way of the Moodle version.
     *
     * @param \stdClass $user
     * @param array $change
     * @return bool whether it was refused
     */
    private function is_refused(\stdClass $user, array $change): bool {
        global $CFG;
        try {
            if (method_exists(\core\user::class, 'update_user')) {
                \core\user::update_user((object) (['id' => $user->id] + $change), false);
            } else {
                require_once($CFG->dirroot . '/user/lib.php');
                user_update_user((object) (['id' => $user->id] + $change), false);
            }
        } catch (\moodle_exception $e) {
            $this->assertSame('stop_foreign', $e->errorcode);
            return true;
        }
        return false;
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
     * A manager can change the name of somebody who can become an administrator, but nothing that opens the account.
     */
    public function test_protected(): void {
        global $CFG;
        [$person, $manager] = $this->create_people();
        $this->setUser($manager);
        $this->assertFalse($this->is_refused($person, ['firstname' => 'Ann', 'email' => $person->email]));
        $this->assertTrue($this->is_refused($person, ['email' => 'thief@example.org']));
        $this->assertTrue($this->is_refused($person, ['username' => 'thief']));
        $this->assertTrue($this->is_refused($person, ['auth' => 'oauth2']));
        $this->assertSame(3, $this->count_entries('account_protected'));
        $this->assertFalse($this->is_refused($manager, ['username' => 'other']));

        // The person, administrators and synchronisations can.
        $this->setUser($person);
        $this->assertFalse($this->is_refused($person, ['username' => 'anna']));
        $this->setAdminUser();
        $this->assertFalse($this->is_refused($person, ['username' => 'annb']));
        $this->setUser(null);
        $this->assertFalse($this->is_refused($person, ['username' => 'annc']));

        // The same for the administrators whom config.php names.
        $CFG->config_php_settings['local_activeguard_elevatable'] = '';
        $CFG->config_php_settings['local_activeguard_pinned_admins'] = $person->id;
        $this->setUser($manager);
        $this->assertTrue($this->is_refused($person, ['username' => 'thief']));
    }

    /**
     * Moodle asks nobody before it stores a password, so the account cannot become an administrator afterwards.
     */
    public function test_foreign_password(): void {
        global $DB, $USER;
        $clock = $this->mock_clock_with_frozen();
        [$person, $manager] = $this->create_people();
        $this->setUser($manager);
        update_internal_user_password($DB->get_record('user', ['id' => $person->id]), self::KNOWN);
        $this->assertSame(1, $this->count_entries('password_foreign'));
        $start = function () use ($person, $clock, $USER): string {
            $this->setUser($person->id);
            $GLOBALS['USER']->currentlogin = $clock->time();
            try {
                elevation::start(15, 'Why', '', self::KNOWN);
            } catch (\moodle_exception $e) {
                return $e->errorcode;
            }
            return '';
        };
        $this->assertSame('elevate_blocked', $start());

        // A new password by the same person, or a switched off control, does not open it again.
        update_internal_user_password($DB->get_record('user', ['id' => $person->id]), self::KNOWN . '2');
        policy::change(['anchors' => policy::OFF]);
        $this->assertFalse($this->is_refused($person, ['firstname' => 'Ann']));
        \core\event\user_updated::create_from_userid($person->id)->trigger();
        $this->assertSame('elevate_blocked', $start());

        // An administrator looks at it and sets a new one.
        $this->setAdminUser();
        update_internal_user_password($DB->get_record('user', ['id' => $person->id]), self::KNOWN);
        $this->assertSame('', $start());
    }

    /**
     * The Moodle App can open a session in the browser with a token only. That is no fresh login.
     */
    public function test_autologin(): void {
        global $SCRIPT, $USER;
        $clock = $this->mock_clock_with_frozen();
        $this->setUser($this->getDataGenerator()->create_user());
        $USER->currentlogin = $clock->time();
        foreach (['/admin/tool/mobile/autologin.php' => false, '/login/index.php' => true] as $page => $isfresh) {
            $SCRIPT = $page;
            \core\event\user_loggedin::create([
                'userid' => $USER->id, 'objectid' => $USER->id, 'other' => ['username' => $USER->username],
            ])->trigger();
            $this->assertSame($isfresh, privileged::has_just_logged_in(session_guard::FRESH));
        }
    }

    /**
     * An old hash of a known password, written into the database, is found although the login replaces it.
     */
    public function test_planted_hash(): void {
        global $DB, $SCRIPT;
        [, $manager] = $this->create_people();
        $this->setAdminUser();
        update_internal_user_password($DB->get_record('user', ['id' => $manager->id]), 'Orchid-7-harbour');
        $this->setUser(null);
        $SCRIPT = '/login/index.php';
        $planted = password_hash(self::KNOWN, PASSWORD_BCRYPT, ['cost' => 4]);
        $DB->set_field('user', 'password', $planted, ['id' => $manager->id]);
        $this->assertNotFalse(authenticate_user_login($manager->username, self::KNOWN));
        $this->assertNotSame($planted, $DB->get_field('user', 'password', ['id' => $manager->id]));
        $this->assertSame(1, $this->count_entries('account_tampered'));
        $this->assertFalse(anchors::is_intact((int) $manager->id));
    }

    /**
     * A hash in the present format is found at the login. The thief cannot settle it, an administrator can.
     */
    public function test_planted_login(): void {
        global $DB;
        [, $manager] = $this->create_people();
        policy::change(['anchors' => policy::ENFORCE]);
        anchors::check();
        $DB->set_field('user', 'password', hash_internal_user_password(self::KNOWN), ['id' => $manager->id]);
        $this->setUser($manager);
        \core\event\user_loggedin::create([
            'userid' => $manager->id, 'objectid' => $manager->id, 'other' => ['username' => $manager->username],
        ])->trigger();
        $this->assertSame(1, $this->count_entries('account_tampered'));
        \core\event\user_updated::create_from_userid($manager->id)->trigger();
        $this->assertFalse(anchors::is_intact((int) $manager->id));
        $this->setAdminUser();
        \core\event\user_updated::create_from_userid($manager->id)->trigger();
        $this->assertTrue(anchors::is_intact((int) $manager->id));
    }

    /**
     * After an update of Moodle the first login stores each password in the new way, which is no manipulation.
     */
    public function test_new_format(): void {
        global $DB, $SCRIPT;
        [, $manager] = $this->create_people();
        $old = password_hash(self::KNOWN, PASSWORD_BCRYPT, ['cost' => 4]);
        $DB->set_field('user', 'password', $old, ['id' => $manager->id]);
        anchors::check();
        $SCRIPT = '/login/index.php';
        $this->assertNotFalse(authenticate_user_login($manager->username, self::KNOWN));
        $this->assertSame(0, $this->count_entries('account_tampered'));
        $this->assertTrue(anchors::is_intact((int) $manager->id));
        $this->assertSame(0, anchors::check());
    }

    /**
     * The emergency switch keeps the signatures, so that a change in the meantime is found.
     */
    public function test_paused(): void {
        global $CFG, $DB;
        [, $manager] = $this->create_people();
        anchors::check();
        $CFG->config_php_settings['local_activeguard_bypass'] = true;
        $DB->set_field('user', 'password', 'planted', ['id' => $manager->id]);
        \core\event\user_updated::create_from_userid($manager->id)->trigger();
        unset($CFG->config_php_settings['local_activeguard_bypass']);
        $this->assertSame(1, anchors::check());
    }
}
