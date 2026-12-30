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
use local_activeguard\local\dataloss\decoys;
use local_activeguard\local\dataloss\export_meter;
use local_activeguard\local\edge\counter;
use local_activeguard\local\edge\rate_limits;
use local_activeguard\local\identity\containment;
use local_activeguard\local\ledger\ledger;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(containment::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(counter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(decoys::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(export_meter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rate_limits::class)]
/**
 * Tests of the limits, the decoys and the meter for exports.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\check\decoycheck
 * @covers     \local_activeguard\form\decoys_form
 * @covers     \local_activeguard\local\accounts
 * @covers     \local_activeguard\local\dataloss\decoys
 * @covers     \local_activeguard\local\dataloss\export_meter
 * @covers     \local_activeguard\local\edge\counter
 * @covers     \local_activeguard\local\edge\rate_limits
 * @covers     \local_activeguard\local\identity\containment
 */
final class dataloss_test extends \advanced_testcase {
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
        $_GET = [];
        $_POST = [];
        unset($_SERVER['REQUEST_METHOD']);
        parent::tearDown();
    }

    /**
     * Opens a page and tells whether the controls have stopped it.
     *
     * @param callable $control
     * @param string $script
     * @param array $get
     * @param array $post
     * @return int status of the answer, 0 if it was not stopped
     */
    private function visit(callable $control, string $script, array $get = [], array $post = []): int {
        global $SCRIPT;
        [$SCRIPT, $_GET, $_POST] = [$script, $get, $post];
        $_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET';
        try {
            $control();
        } catch (\moodle_exception $e) {
            $this->assertSame('stopped', $e->errorcode);
            return (int) $e->a;
        }
        return 0;
    }

    /**
     * Switches a control to "enforce".
     *
     * @param string $id
     */
    private function enforce(string $id): void {
        set_config('mode_' . $id, policy::ENFORCE, 'local_activeguard');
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
     * The number starts again when the time is over, not later with each request.
     */
    public function test_counter(): void {
        $clock = $this->mock_clock_with_frozen();
        $this->assertSame([1, 60], counter::add('a', 60));
        $clock->bump(40);
        $this->assertSame([6, 20], counter::add('a', 60, 5));
        $this->assertSame([1, 60], counter::add('b', 60));
        $clock->bump(20);
        $this->assertSame([1, 60], counter::add('a', 60));
    }

    /**
     * Forms are counted, looking at the page is not, and another network has its own number.
     */
    public function test_limits(): void {
        $this->enforce('limits');
        $_SERVER['REMOTE_ADDR'] = '192.0.2.7';
        $page = '/login/forgot_password.php';
        $visit = fn(array $post = []): int => $this->visit([rate_limits::class, 'run'], $page, [], $post);
        for ($i = 0; $i < 60; $i++) {
            $this->assertSame(0, $visit(['username' => 'x']));
        }
        $this->assertSame(429, $visit(['username' => 'x']));
        $this->assertSame(429, $visit(['username' => 'x']));
        $this->assertSame(0, $visit());
        $this->assertSame(1, $this->count_entries('too_many_requests'));
        $_SERVER['REMOTE_ADDR'] = '198.51.100.7';
        $this->assertSame(0, $visit(['username' => 'x']));
        // A neighbour has an own number, but the whole network has one too.
        for ($i = 1; $i <= 538; $i++) {
            $_SERVER['REMOTE_ADDR'] = '192.0.2.' . (10 + $i % 200);
            $this->assertSame(0, $visit(['username' => 'x']), $i);
        }
        $this->assertSame(429, $visit(['username' => 'x']));
        set_config('limitfactor', 2, 'local_activeguard');
        $this->assertSame(0, $visit(['username' => 'x']));
        $this->assertSame(0, $this->visit([rate_limits::class, 'run'], '/course/view.php', ['id' => 1]));
    }

    /**
     * Each token has its own number, but changing the token all the time does not help.
     */
    public function test_limits_tokens(): void {
        $this->enforce('limits');
        $_SERVER['REMOTE_ADDR'] = '192.0.2.7';
        $visit = fn(string $token): int => $this->visit(
            [rate_limits::class, 'run'],
            '/calendar/export_execute.php',
            ['authtoken' => $token]
        );
        for ($i = 0; $i < 60; $i++) {
            $visit('same');
        }
        $this->assertSame(429, $visit('same'));
        $this->assertSame(0, $visit('other'));
        for ($i = 0; $i < 540; $i++) {
            $visit("t$i");
        }
        $this->assertSame(429, $visit('new'));
    }

    /**
     * A decoy looks like a person, cannot log in, and goes away completely.
     */
    public function test_create_decoy(): void {
        global $DB;
        $first = decoys::create('Zoë', 'Brändli');
        $second = decoys::create('Zoë', 'Brändli');
        $user = $DB->get_record('user', ['id' => $first]);
        $this->assertSame(['zoe.braendli', 'nologin'], [str_replace('brandli', 'braendli', $user->username), $user->auth]);
        $this->assertStringContainsString('@', $user->email);
        $this->assertSame([$first, $second], decoys::ids());
        decoys::delete($first);
        $this->assertSame([$second], decoys::ids());
        $this->assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $first]));
        // Real accounts cannot be deleted this way.
        $person = $this->getDataGenerator()->create_user();
        decoys::delete((int) $person->id);
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $person->id]));
    }

    /**
     * Whoever opens a decoy is recorded, and locked if the control acts.
     */
    public function test_touch_decoy(): void {
        global $DB;
        $status = static fn(): string => (new check\decoycheck())->get_result()->get_status();
        $this->assertSame('info', $status());
        $decoy = decoys::create('Livia', 'Brandt');
        $this->assertSame('ok', $status());
        $person = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($person);
        $visit = fn(int $id): int => $this->visit([decoys::class, 'run'], '/user/profile.php', ['id' => $id]);
        $this->assertSame(0, $visit((int) $other->id));
        $this->assertSame(0, $this->count_entries('decoy_touched'));
        $this->assertSame(0, $visit($decoy));
        $this->assertSame(1, $this->count_entries('decoy_touched'));
        $this->assertEquals(1, $DB->get_field(decoys::TABLE, 'triggered', ['userid' => $decoy]));
        $this->assertSame('warning', $status());

        $this->enforce('decoys');
        $DB->insert_record('external_tokens', [
            'token' => 'abc', 'tokentype' => EXTERNAL_TOKEN_PERMANENT, 'userid' => $person->id, 'externalserviceid' => 1,
            'contextid' => 1, 'creatorid' => 2, 'timecreated' => 1,
        ]);
        // One visit can come from a link, and a picture in a text is none.
        $second = decoys::create('Mara', 'Olsen');
        $this->assertSame(0, $visit($decoy));
        $this->assertSame(0, $visit($decoy));
        $_SERVER['HTTP_SEC_FETCH_DEST'] = 'image';
        $this->assertSame(0, $visit($second));
        $_SERVER['HTTP_SEC_FETCH_DEST'] = 'document';
        $this->assertEquals(0, $DB->get_field('user', 'suspended', ['id' => $person->id]));
        $this->assertSame(403, $visit($second));
        unset($_SERVER['HTTP_SEC_FETCH_DEST']);
        $this->assertEquals(1, $DB->get_field('user', 'suspended', ['id' => $person->id]));
        $this->assertFalse($DB->record_exists('external_tokens', ['userid' => $person->id]));
        $this->assertSame(1, $this->count_entries('account_locked'));

        // Administrators and visitors without a login are only recorded.
        $this->setAdminUser();
        $this->assertSame(0, $visit($decoy));
        $this->setUser(null);
        $this->assertSame(0, $visit($decoy));
        $this->assertSame(5, $this->count_entries('decoy_touched'));
        $this->assertFalse(containment::lock((int) get_admin()->id));
    }

    /**
     * Web services are looked at too, and an equal number of a course is no decoy.
     */
    public function test_decoy_service(): void {
        $decoy = decoys::create('Livia', 'Brandt');
        $this->setUser($this->getDataGenerator()->create_user());
        $call = static fn(string $name, array $params): bool =>
            local_activeguard_override_webservice_execution((object) ['name' => $name], $params);
        $call('core_user_get_users_by_field', ['email', ["$decoy"]]);
        $call('core_user_get_course_user_profiles', [[['userid' => 5, 'courseid' => $decoy]]]);
        $call('core_course_get_contents', [$decoy, []]);
        $this->assertSame(0, $this->count_entries('decoy_touched'));
        $call('core_user_get_users_by_field', ['id', ['5', "$decoy"]]);
        $this->assertSame(1, $this->count_entries('decoy_touched'));
        $second = decoys::create('Mara', 'Olsen');
        $this->enforce('decoys');
        $call('core_user_get_users_by_field', ['id', ["$second"]]);
        $this->expectExceptionMessage(get_string('stopped', 'local_activeguard'));
        $call('core_user_get_course_user_profiles', [[['userid' => $decoy, 'courseid' => 1]]]);
    }

    /**
     * Names of the form.
     */
    public function test_names(): void {
        $names = form\decoys_form::split("Ann Lee\r\n\n  Jo   van der Berg \nAlone");
        $this->assertSame([['Ann', 'Lee'], ['Jo', 'van der Berg']], $names);
    }

    /**
     * Exports add up, and the limit counts for each person.
     */
    public function test_exports(): void {
        global $DB, $SESSION;
        $clock = $this->mock_clock_with_frozen();
        $course = $this->getDataGenerator()->create_course();
        for ($i = 0; $i < 4; $i++) {
            $this->getDataGenerator()->create_and_enrol($course);
        }
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $this->setUser($teacher);
        set_config('exportlimit', 1000, 'local_activeguard');
        $visit = fn(string $script, array $get = [], array $post = []): int => $this->visit(
            [export_meter::class, 'run'],
            $script,
            $get,
            $post
        );
        $last = function () use ($DB): int {
            $rows = $DB->get_records(ledger::TABLE, ['eventtype' => 'people_exported'], 'id DESC', '*', 0, 1);
            $DB->delete_records(ledger::TABLE);
            return $rows ? json_decode(reset($rows)->payloadjson)->people : 0;
        };
        $visit('/grade/export/xls/export.php', ['id' => $course->id]);
        $this->assertSame(5, $last());
        $visit('/mod/quiz/report.php', ['id' => $quiz->cmid, 'download' => 'csv']);
        $this->assertSame(5, $last());
        $visit('/mod/quiz/report.php', ['id' => $quiz->cmid]);
        $this->assertSame(0, $last());
        $visit('/user/action_redir.php', [], [
            'formaction' => 'bulkchange.php?operation=download_participants&dataformat=csv', 'user3' => 'on', 'user4' => 'on',
        ]);
        $this->assertSame(2, $last());
        $visit('/user/action_redir.php', [], ['formaction' => 'messageselect.php', 'user3' => 'on']);
        $this->assertSame(0, $last());
        $visit('/grade/export/xls/export.php', ['id' => 999999]);
        $this->assertSame(0, $last());
        local_activeguard_override_webservice_execution((object) ['name' => 'core_enrol_get_enrolled_users'], [$course->id, []]);
        $this->assertSame(5, $last());

        // The Moodle App asks for a part only.
        $parts = [['name' => 'limitfrom', 'value' => 0], ['name' => 'limitnumber', 'value' => 2]];
        $function = (object) ['name' => 'core_enrol_get_enrolled_users'];
        local_activeguard_override_webservice_execution($function, [$course->id, $parts]);
        $this->assertSame(2, $last());
        $visit('/mod/quiz/report.php', ['q' => $quiz->id, 'download' => 'csv']);
        $this->assertSame(5, $last());
        foreach (['format', 'dataformat'] as $name) {
            $visit('/report/progress/index.php', ['course' => $course->id, $name => 'csv']);
            $this->assertSame(5, $last());
        }

        // The sum of all exports counts.
        $this->enforce('exports');
        $SESSION->bulk_users = range(1, 990);
        $this->assertSame(429, $visit('/admin/user/user_bulk_download.php', ['dataformat' => 'csv']));
        $this->assertSame(1, $this->count_entries('export_limit'));
        $this->assertSame(429, $visit('/grade/export/xls/export.php', ['id' => $course->id]));
        $clock->bump(export_meter::WINDOW);
        $this->assertSame(0, $visit('/grade/export/xls/export.php', ['id' => $course->id]));
    }

    /**
     * A role can be left out.
     */
    public function test_exports_exempt(): void {
        global $DB;
        $this->enforce('exports');
        $user = $this->getDataGenerator()->create_user();
        $role = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($role, $user->id, \context_system::instance());
        set_config('exportexempt', "1234,$role", 'local_activeguard');
        export_meter::add(5000, (int) $user->id);
        $this->assertSame(0, $this->count_entries('export_limit'));
        $this->expectException(\moodle_exception::class);
        export_meter::add(5000, (int) $this->getDataGenerator()->create_user()->id);
    }
}
