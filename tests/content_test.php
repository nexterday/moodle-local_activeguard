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

use local_activeguard\local\content\login_page;
use local_activeguard\local\content\package_scanner;
use local_activeguard\local\content\restore_guard;
use local_activeguard\local\content\secret_patterns;
use local_activeguard\local\content\secret_scanner;
use local_activeguard\local\content\tool_scanner;
use local_activeguard\local\control\policy;
use local_activeguard\local\findings;
use local_activeguard\local\ledger\ledger;

#[\PHPUnit\Framework\Attributes\CoversClass(findings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(login_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(package_scanner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(restore_guard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(secret_patterns::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(secret_scanner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(tool_scanner::class)]
/**
 * Tests of the controls for the login page, courses and packages.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\check\openfindings
 * @covers     \local_activeguard\check\scripts
 * @covers     \local_activeguard\content_observer
 * @covers     \local_activeguard\external\report_login_change
 * @covers     \local_activeguard\local\content\login_page
 * @covers     \local_activeguard\local\content\package_scanner
 * @covers     \local_activeguard\local\content\restore_guard
 * @covers     \local_activeguard\local\content\secret_patterns
 * @covers     \local_activeguard\local\content\secret_scanner
 * @covers     \local_activeguard\local\content\tool_scanner
 * @covers     \local_activeguard\local\findings
 * @covers     \local_activeguard\output\findings_page
 * @covers     \local_activeguard\task\scan_package
 */
final class content_test extends \advanced_testcase {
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
        parent::tearDown();
    }

    /**
     * Makes a key that no scanner of repositories takes for a real one in this file.
     *
     * @param string $kind
     * @return string
     */
    private static function key(string $kind): string {
        $random = 'Zx9Kq2Lm7Rt4Wv8Np3Bc6Hd1Fg5Js0Ty9Qw2';
        return match ($kind) {
            'aws' => 'AK' . 'IA' . 'Q2LM7RT4WV8NP3BC',
            'github' => 'gh' . 'p_' . $random,
            'slack' => 'xo' . 'xb-' . '1234567890-' . substr($random, 0, 20),
            'google' => 'AI' . 'za' . substr($random, 0, 35),
            'stripe' => 'sk' . '_live_' . substr($random, 0, 24),
            'gitlab' => 'gl' . 'pat-' . substr($random, 0, 20),
            default => $random,
        };
    }

    /**
     * Finds the rules that match a text.
     *
     * @param string $text
     * @return string[]
     */
    private static function rules(string $text): array {
        return array_column(secret_patterns::find($text), 0);
    }

    /**
     * Each kind of key is found once.
     */
    public function test_patterns(): void {
        foreach (['aws', 'github', 'slack', 'google', 'stripe', 'gitlab'] as $kind) {
            $this->assertSame([$kind], self::rules('<p>Use token = ' . self::key($kind) . ' for it.</p>'), $kind);
        }
        $this->assertSame(['assigned'], self::rules('password: "' . self::key('') . '"'));
        $this->assertSame(['privatekey'], self::rules("-----BEGIN RSA PRIVATE KEY-----\nabc"));
    }

    /**
     * Ordinary texts, words and addresses are left alone.
     */
    public function test_patterns_ordinary(): void {
        foreach (
            [
                'Your password: choose at least eight characters',
                'token = https://example.org/mod/page/view.php?id=12',
                'secret: aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa1',
                'The key AKIA is short.',
                'password=internationalisierungsbeauftragte',
                str_repeat('<div class="token">', 20000),
            ] as $text
        ) {
            $this->assertSame([], self::rules($text), substr($text, 0, 60));
        }
    }

    /**
     * The key goes away, everything around it stays.
     */
    public function test_redact(): void {
        $aws = self::key('aws');
        $this->assertSame('<p>a [x] b [x]</p>', secret_patterns::redact("<p>a $aws b $aws</p>", '[x]'));
        $line = str_repeat('MIIEow+/', 8);
        $begin = '-----BEGIN PRIVATE KEY-----';
        $this->assertSame(
            '<p>Before [x] after</p>',
            secret_patterns::redact("<p>Before $begin<br>\n$line<br>\n$line\n-----END PRIVATE KEY----- after</p>", '[x]')
        );
        $this->assertSame('[x]<br>Text behind it.', secret_patterns::redact("$begin<br>$line\n$line<br>Text behind it.", '[x]'));
        $this->assertStringNotContainsString(substr($aws, 4), secret_patterns::mask($aws));
    }

    /**
     * A key in a page is found when it is saved, shown without its value, and can be removed.
     */
    public function test_page(): void {
        global $DB, $PAGE;
        $status = static fn(): string => (new check\openfindings())->get_result()->get_status();
        $this->assertSame('ok', $status());
        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', [
            'course' => $course->id, 'content' => '<p>Key ' . self::key('aws') . '!</p>', 'name' => 'A & B',
        ]);
        $finding = $DB->get_record(findings::TABLE, [], '*', MUST_EXIST);
        $this->assertSame(['secrets', 'aws', "page/$page->id/content"], [$finding->scanner, $finding->rule, $finding->place]);
        $this->assertEquals(\context_module::instance($page->cmid)->id, $finding->contextid);
        $this->assertStringNotContainsString(self::key('aws'), json_encode($DB->get_records(ledger::TABLE)));
        $this->assertSame('warning', $status());

        $url = new \moodle_url('/local/activeguard/findings.php');
        $PAGE->set_url($url);
        $output = $PAGE->get_renderer('core');
        $data = (new output\findings_page($url, '', findings::OPEN, 0))->export_for_template($output);
        $html = $output->render_from_template('local_activeguard/findings', $data);
        $this->assertStringContainsString('A &amp; B', $html);
        $this->assertStringNotContainsString('[[', $html);
        $this->assertStringNotContainsString(self::key('aws'), $html);

        // Found again, it stays one row, and an accepted one stays accepted.
        secret_scanner::scan('page', []);
        $this->assertSame(1, $DB->count_records(findings::TABLE));
        findings::set_state((int) $finding->id, findings::ACCEPTED);
        secret_scanner::scan('page', []);
        $this->assertSame(0, findings::count_open());
        findings::set_state((int) $finding->id, findings::OPEN);

        $this->assertCount(1, secret_scanner::preview($finding->place));
        secret_scanner::redact($finding->place);
        $this->assertSame('<p>Key [removed: key or password]!</p>', $DB->get_field('page', 'content', ['id' => $page->id]));
        $this->assertSame('ok', $status());
        $this->assertSame([], secret_scanner::preview($finding->place));
    }

    /**
     * Only places in the known columns can be changed.
     */
    public function test_redact_place(): void {
        foreach (['user/2/password', 'page/1/name', 'page/1', ''] as $place) {
            $this->assertSame([], secret_scanner::preview($place));
            try {
                secret_scanner::redact($place);
                $this->fail($place);
            } catch (\moodle_exception $e) {
                $this->assertSame('invalidformdata', $e->errorcode);
            }
        }
    }

    /**
     * Posts are looked at too, and the finding goes away when the author removes the key.
     */
    public function test_forum(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $discussion = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id, 'forum' => $forum->id, 'userid' => get_admin()->id, 'message' => self::key('github'),
        ]);
        $context = \context_module::instance($forum->cmid);
        $event = \mod_forum\event\discussion_created::create([
            'context' => $context, 'objectid' => $discussion->id, 'other' => ['forumid' => $forum->id],
        ]);
        $event->trigger();
        $this->assertSame(1, findings::count_open());
        $this->assertEquals($context->id, $DB->get_field(findings::TABLE, 'contextid', []));
        $DB->set_field('forum_posts', 'message', 'Sorry', ['discussion' => $discussion->id]);
        $event = \mod_forum\event\post_updated::create([
            'context' => $context, 'objectid' => $discussion->firstpost,
            'other' => ['discussionid' => $discussion->id, 'forumid' => $forum->id, 'forumtype' => 'general'],
        ]);
        $event->trigger();
        $this->assertSame(0, findings::count_open());
    }

    /**
     * A switched off scanner does nothing.
     */
    public function test_off(): void {
        policy::change(['secrets' => policy::OFF, 'packages' => policy::OFF]);
        $course = $this->getDataGenerator()->create_course(['summary' => self::key('aws')]);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'content' => self::key('aws')]);
        $this->assertSame(0, findings::count_open());
        // Scanners cannot be told to act.
        policy::change(['secrets' => policy::ENFORCE]);
        $this->assertSame(policy::OBSERVE, policy::mode('secrets'));
    }

    /**
     * Servers in the code of a package are found, comments, this site and pictures are not.
     */
    public function test_package(): void {
        global $CFG;
        $path = make_request_directory() . '/package.zip';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $picture = '<img src="https://pictures.example.org/a.png">';
        $zip->addFromString('index.html', '<script src="//cdn.example.net/x.js"></script>' . $picture);
        $zip->addFromString('js/a.js', "// See https://docs.example.org\nfetch( 'https://collect.example.com/x', {});"
            . "var r = new XMLHttpRequest(); r.open('POST', \"http://post.example.com:8080/\");"
            . "navigator.sendBeacon(`https://beacon.example.com`, d); fetch('$CFG->wwwroot/x'); fetch('data.json');");
        $zip->addFromString('notes.txt', "fetch('https://text.example.com')");
        $zip->close();
        $hosts = package_scanner::scan_archive($path);
        sort($hosts);
        $this->assertSame(['beacon.example.com', 'cdn.example.net', 'collect.example.com', 'post.example.com'], $hosts);
        file_put_contents($path, 'no archive');
        $this->assertSame([], package_scanner::scan_archive($path));
    }

    /**
     * The package of an activity is looked at in the background.
     */
    public function test_package_activity(): void {
        global $CFG, $DB;
        $path = make_request_directory() . '/package.zip';
        copy($CFG->dirroot . '/mod/scorm/tests/packages/singlescobasic.zip', $path);
        $zip = new \ZipArchive();
        $zip->open($path);
        $zip->addFromString('extra.js', "fetch('https://collect.example.com/x')");
        $zip->close();
        $course = $this->getDataGenerator()->create_course();
        $draft = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance(get_admin()->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draft, 'filepath' => '/', 'filename' => 'my.zip',
        ], $path);
        $this->getDataGenerator()->create_module('scorm', [
            'course' => $course->id, 'packagefile' => $draft, 'packagefilepath' => '',
        ]);
        $this->runAdhocTasks(task\scan_package::class);
        $finding = $DB->get_record(findings::TABLE, ['scanner' => 'packages'], '*', MUST_EXIST);
        $this->assertStringEndsWith('collect.example.com', $finding->place);

        // Many invented addresses do not fill the list.
        $zip->open($path);
        $calls = array_map(static fn(int $i): string => "fetch('https://a$i.example.com/')", range(1, 50));
        $zip->addFromString('more.js', implode("\n", $calls));
        $zip->close();
        $draft = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance(get_admin()->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draft, 'filepath' => '/', 'filename' => 'many.zip',
        ], $path);
        $this->getDataGenerator()->create_module('scorm', [
            'course' => $course->id, 'packagefile' => $draft, 'packagefilepath' => '',
        ]);
        $this->runAdhocTasks(task\scan_package::class);
        $this->assertSame(12, $DB->count_records(findings::TABLE, ['scanner' => 'packages']));
        $this->assertSame(1, $DB->count_records(findings::TABLE, ['rule' => 'toomany']));
    }

    /**
     * Tools that always get data are listed until somebody changes that.
     */
    public function test_tools(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $id = $DB->insert_record('lti_types', [
            'name' => 'Tool', 'baseurl' => 'https://tool.example.com', 'tooldomain' => 'tool.example.com', 'state' => 1,
            'course' => 1, 'createdby' => 2, 'timecreated' => 1, 'timemodified' => 1,
        ]);
        $DB->insert_record('lti_types_config', ['typeid' => $id, 'name' => 'sendemailaddr', 'value' => '1']);
        $DB->insert_record('lti_types_config', ['typeid' => $id, 'name' => 'ltiservice_memberships', 'value' => '0']);
        tool_scanner::scan();
        $this->assertSame(['toolemail'], $DB->get_fieldset_select(findings::TABLE, 'rule', 'state = 0'));
        $DB->set_field('lti_types_config', 'value', '0', ['typeid' => $id]);
        $clock->bump(60);
        tool_scanner::scan();
        $this->assertSame(0, findings::count_open());
    }

    /**
     * A role of a manager from a backup goes away again, if the person could not have given it.
     */
    public function test_restore(): void {
        global $DB;
        set_config('mode_restore', policy::ENFORCE, 'local_activeguard');
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $roles = $DB->get_records_menu('role', null, '', 'shortname, id');
        [$manager, $student] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        $restore = static function (int $userid) use ($context, $course): void {
            \core\event\course_restored::create([
                'objectid' => $course->id, 'userid' => $userid, 'context' => $context,
                'other' => ['type' => 'course', 'target' => 2, 'mode' => 10, 'operation' => 'restore', 'samesite' => true],
            ])->trigger();
        };
        $this->setUser($teacher);
        role_assign($roles['manager'], $manager->id, $context->id);
        role_assign($roles['student'], $student->id, $context->id);
        $restore((int) $teacher->id);
        $this->assertFalse($DB->record_exists('role_assignments', ['userid' => $manager->id]));
        $this->assertTrue($DB->record_exists('role_assignments', ['userid' => $student->id]));
        $this->assertSame(1, $DB->count_records(ledger::TABLE, ['eventtype' => 'restored_role']));

        $this->setAdminUser();
        role_assign($roles['manager'], $manager->id, $context->id);
        $restore((int) get_admin()->id);
        $this->assertTrue($DB->record_exists('role_assignments', ['userid' => $manager->id]));
    }

    /**
     * On the login page only scripts of the site, or with a checksum, are left.
     */
    public function test_login_scripts(): void {
        global $CFG, $SCRIPT;
        $own = '<script src="' . $CFG->wwwroot . '/local/x.js"></script>';
        $safe = '<script src="https://cdn.example.net/a.js" integrity="sha384-abc" crossorigin="anonymous"></script>';
        $html = $own . $safe . '<script async src=//stats.example.com/b.js></script><script>var a = 1;</script><p>Hi</p>';
        $CFG->additionalhtmlhead = $html;
        $this->assertSame(['stats.example.com'], login_page::unsafe_hosts());
        $this->assertSame('warning', (new check\scripts())->get_result()->get_status());
        set_config('mode_loginpage', policy::ENFORCE, 'local_activeguard');
        $SCRIPT = '/course/view.php';
        login_page::run();
        $this->assertSame($html, $CFG->additionalhtmlhead);
        $SCRIPT = '/login/index.php';
        login_page::run();
        $this->assertSame($own . $safe . '<script>var a = 1;</script><p>Hi</p>', $CFG->additionalhtmlhead);
        $this->assertSame('ok', (new check\scripts())->get_result()->get_status());
    }

    /**
     * Reports of browsers are recorded once, and nobody can fill the log with them.
     */
    public function test_report(): void {
        global $DB;
        $this->setUser(null);
        $_SERVER['REMOTE_ADDR'] = '192.0.2.7';
        $this->assertTrue(external\report_login_change::execute('script', 'evil.example.com'));
        $this->assertTrue(external\report_login_change::execute('script', 'evil.example.com'));
        $this->assertFalse(external\report_login_change::execute('nonsense', 'evil.example.com'));
        for ($i = 0; $i < 30; $i++) {
            external\report_login_change::execute('form', "h$i.example.com");
        }
        $this->assertSame(19, $DB->count_records(ledger::TABLE, ['eventtype' => 'login_page_changed']));
    }

    /**
     * A text full of invented keys gives a few findings only.
     */
    public function test_many_keys(): void {
        global $DB;
        $keys = array_map(static fn(int $i): string => sprintf('AKIA%016d', $i), range(1, 300));
        $course = $this->getDataGenerator()->create_course(['summary' => implode(' ', $keys)]);
        secret_scanner::scan('course', ['id' => (int) $course->id]);
        $this->assertSame(11, $DB->count_records(findings::TABLE, ['scanner' => 'secrets']));
        $this->assertSame(1, $DB->count_records(findings::TABLE, ['rule' => 'toomany']));
    }
}
