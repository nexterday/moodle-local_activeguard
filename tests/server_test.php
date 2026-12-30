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
use local_activeguard\local\findings;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\server\code_patterns;
use local_activeguard\local\server\commands;
use local_activeguard\local\server\data_scanner;
use local_activeguard\local\server\database_scanner;
use local_activeguard\local\server\plugin_scanner;
use local_activeguard\local\server\web_scanner;

#[\PHPUnit\Framework\Attributes\CoversClass(code_patterns::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(commands::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(data_scanner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(database_scanner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(plugin_scanner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(web_scanner::class)]
/**
 * Tests of the controls for the server.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\server\code_patterns
 * @covers     \local_activeguard\local\server\commands
 * @covers     \local_activeguard\local\server\data_scanner
 * @covers     \local_activeguard\local\server\database_scanner
 * @covers     \local_activeguard\local\server\plugin_scanner
 * @covers     \local_activeguard\local\server\web_scanner
 */
final class server_test extends \advanced_testcase {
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
        unset($_GET['installzipstorage'], $_GET['installzipcomponent']);
        parent::tearDown();
    }

    /**
     * Code of typical back doors is found, code that only looks similar is not.
     */
    public function test_patterns(): void {
        $bad = [
            'codehidden' => ['eval(base64_decode("aGk="));', '@assert( gzinflate ( str_rot13($x)));'],
            'coderequest' => ['system($_GET["c"]);', 'echo shell_exec("ls " . $_REQUEST[\'c\']);', 'eval($_POST[1]);'],
            'codecall' => ['$_GET["f"]($_GET["a"]);'],
            'codeinclude' => ['include $_GET["page"];', 'require_once($_COOKIE["x"] . ".php");'],
            'codeobject' => ['$a = unserialize($_POST["a"]);', '$a = unserialize(base64_decode($_COOKIE["a"]));'],
            'codeshell' => ["echo \x60ping \$_GET[host]\x60;"],
        ];
        foreach ($bad as $rule => $codes) {
            foreach ($codes as $code) {
                $this->assertContains($rule, code_patterns::find('a.php', "<?php\n$code"), $code);
            }
        }
        foreach (
            [
                '// Never write eval(base64_decode($x)).',
                '$rule = "eval(base64_decode(";',
                '$x = base64_decode($y); $z = evaluate($x);',
                'exec("ls"); $name = $_GET["name"];',
                '$a = unserialize($_POST["a"], ["allowed_classes" => false]);',
                '$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;',
                'function system($a) { return $a; }',
            ] as $code
        ) {
            $this->assertSame([], code_patterns::find('a.php', "<?php\n$code"), $code);
        }
        $this->assertSame(['codepicture'], code_patterns::find('pix/a.PNG', "\x89PNG<?php echo 1;"));
        $this->assertSame([], code_patterns::find('pix/a.png', "\x89PNG<?xpacket <?= x"));
    }

    /**
     * Creates a package.
     *
     * @param string $path
     * @param string $code
     */
    private static function create_package(string $path, string $code): void {
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('evil/version.php', "<?php\n\$plugin->component = 'block_evil';");
        $zip->addFromString('evil/lib.php', "<?php\n$code");
        $zip->close();
    }

    /**
     * A suspicious package is refused on the page that installs it.
     */
    public function test_upload(): void {
        global $DB, $SCRIPT;
        $folder = make_temp_directory('tool_installaddon/agtest');
        self::create_package("$folder/plugin.zip", 'eval(base64_decode($x));');
        $SCRIPT = '/admin/tool/installaddon/index.php';
        $_GET['installzipstorage'] = 'agtest';
        $_GET['installzipcomponent'] = 'block_evil';
        plugin_scanner::run();
        $this->assertSame(1, $DB->count_records(ledger::TABLE, ['eventtype' => 'plugin_refused']));
        set_config('mode_uploads', policy::ENFORCE, 'local_activeguard');
        try {
            plugin_scanner::run();
            $this->fail('Not refused');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('evil/lib.php: Hidden code', $e->debuginfo);
        }
        self::create_package("$folder/plugin.zip", 'echo 1;');
        plugin_scanner::run();
        // What is too large to be looked at is not called harmless.
        self::create_package("$folder/plugin.zip", str_repeat("// Text.\n", 700000));
        try {
            plugin_scanner::run();
            $this->fail('Not refused');
        } catch (\moodle_exception $e) {
            $this->assertStringContainsString('too large', $e->debuginfo);
        }
        $_GET['installzipstorage'] = '../../secret';
        plugin_scanner::run();
        $this->assertSame(3, $DB->count_records(ledger::TABLE, ['eventtype' => 'plugin_refused']));
    }

    /**
     * Code of installed plugins is looked at, and this plugin itself is clean.
     */
    public function test_folder(): void {
        global $CFG, $DB;
        $this->assertSame(0, plugin_scanner::scan_folder($CFG->dirroot . '/local/activeguard', 'local_activeguard'));
        $folder = make_request_directory();
        mkdir("$folder/classes");
        file_put_contents("$folder/classes/a.php", '<?php system($_GET["c"]);');
        $this->assertSame(1, plugin_scanner::scan_folder($folder, 'block_evil'));
        $this->assertSame('block_evil/classes/a.php', $DB->get_field(findings::TABLE, 'place', []));
        plugin_scanner::scan_installed();
        $this->assertSame(1, $DB->count_records(findings::TABLE, ['place' => 'block_evil/classes/a.php']));
    }

    /**
     * A file with code in the data folder is found and can be moved away. Those of Moodle are left alone.
     */
    public function test_data(): void {
        global $CFG, $DB;
        $clock = $this->mock_clock_with_frozen(time());
        $old = time() - DAYSECS;
        $create = static function (string $place, int $time) use ($CFG): void {
            check_dir_exists(dirname("$CFG->dataroot/$place"));
            file_put_contents("$CFG->dataroot/$place", '<?php echo 1;');
            touch("$CFG->dataroot/$place", $time);
        };
        $create('temp/agtest/shell.php', $old);
        $create('temp/agtest/new.php', time());
        $create('agunknown/x.phtml', $old);
        $create('cache/agtest/legit.php', $old);
        $part = sprintf('%02x', (int) floor(time() / DAYSECS) * 16 % 256);
        $create("filedir/$part/aa/y.php", $old);
        $this->assertSame(3, data_scanner::scan());
        $places = $DB->get_fieldset_select(findings::TABLE, 'place', 'state = 0 ORDER BY place');
        $this->assertSame(['agunknown/x.phtml', "filedir/$part/aa/y.php", 'temp/agtest/shell.php'], $places);

        $this->assertTrue(data_scanner::quarantine('temp/agtest/shell.php'));
        $this->assertFileDoesNotExist("$CFG->dataroot/temp/agtest/shell.php");
        $moved = "$CFG->dataroot/activeguard_quarantine/" . hash('sha256', '<?php echo 1;') . '.txt';
        $this->assertFileExists($moved);
        unlink("$CFG->dataroot/agunknown/x.phtml");
        $clock->bump(5);
        $this->assertSame(1, data_scanner::scan());
        $this->assertSame(1, findings::count_open());

        // A changed row in the database must not move other files.
        foreach (['../config.php', 'cache/agtest/legit.php', 'muc/config.php', 'temp/agtest/../agtest/new.php', ''] as $place) {
            $this->assertFalse(data_scanner::quarantine($place), $place);
        }
        foreach (['temp/agtest', 'cache/agtest', 'agunknown', "filedir/$part/aa/y.php", 'activeguard_quarantine'] as $place) {
            remove_dir("$CFG->dataroot/$place");
        }
        @unlink("$CFG->dataroot/filedir/$part/aa/y.php");
    }

    /**
     * Rights for the whole server are listed, those for the database of the site are not.
     */
    public function test_grants(): void {
        $this->assertSame([], database_scanner::parse_grants([
            'GRANT USAGE ON *.* TO moodle@% IDENTIFIED BY PASSWORD \'*A\'',
            'GRANT ALL PRIVILEGES ON moodle.* TO moodle@%',
        ]));
        $this->assertSame(['FILE', 'SUPER', 'ALL PRIVILEGES'], database_scanner::parse_grants([
            'GRANT SELECT, FILE, SUPER ON *.* TO m@%', 'GRANT ALL PRIVILEGES ON *.* TO m@% WITH GRANT OPTION',
        ]));
    }

    /**
     * A trigger in the database is found, and the finding goes away with it.
     */
    public function test_database(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $prefix = $DB->get_prefix();
        $ismysql = $DB->get_dbfamily() === 'mysql';
        $names = static fn(): array => $DB->get_fieldset_select(
            findings::TABLE,
            'rule',
            "state = 0 AND (rule = 'dbtrigger' OR rule = 'dbroutine') ORDER BY rule"
        );
        $run = static fn(string $sql) => $DB->change_database_structure($sql);
        $on = "BEFORE INSERT ON {$prefix}config_log FOR EACH ROW";
        try {
            if ($ismysql) {
                $run("CREATE TRIGGER {$prefix}agtest $on SET NEW.plugin = NEW.plugin");
            } else {
                $run("CREATE FUNCTION {$prefix}agtest() RETURNS trigger AS 'BEGIN RETURN NEW; END' LANGUAGE plpgsql");
                $run("CREATE TRIGGER {$prefix}agtest $on EXECUTE FUNCTION {$prefix}agtest()");
            }
            $this->assertTrue(database_scanner::scan());
            $this->assertSame($ismysql ? ['dbtrigger'] : ['dbroutine', 'dbtrigger'], $names());
        } finally {
            $run($ismysql ? "DROP TRIGGER {$prefix}agtest" : "DROP FUNCTION {$prefix}agtest() CASCADE");
        }
        $clock->bump(5);
        database_scanner::scan();
        $this->assertSame([], $names());
    }

    /**
     * Only the file itself counts, not a friendly page for a wrong address.
     */
    public function test_web(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');
        $curl = new class extends \curl {
            /** @var string Address of the last request. */
            private string $last = '';

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function get($url, $params = [], $options = []) {
                $this->last = $url;
                return match (basename($url)) {
                    'config.php~' => '<?php $CFG->dbpass = "x";',
                    '.env' => '<!DOCTYPE html><html lang="en">a = b</html>',
                    'backup.sql' => 'CREATE TABLE',
                    default => 'Not found',
                };
            }

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function get_errno() {
                return 0;
            }

            // phpcs:ignore moodle.Commenting.MissingDocblock
            public function get_info() {
                return ['http_code' => str_contains($this->last, '.sql') ? 403 : 200];
            }
        };
        $this->assertSame(1, web_scanner::scan($curl));
        $this->assertSame('/config.php~', $DB->get_field(findings::TABLE, 'place', []));
    }

    /**
     * Commands are recorded without the values of their options.
     */
    public function test_commands(): void {
        global $CFG, $DB;
        $script = $CFG->dirroot . '/admin/cli/reset_password.php';
        $this->assertTrue(commands::record([$script, '--username=ann', '--password=Secret-1', '-i', 'Secret-2']));
        $this->assertFalse(commands::record([$script, '--username=bob']), 'Only once in a minute');
        $this->assertFalse(commands::record([$CFG->dirroot . '/admin/cli/cron.php']));
        $this->assertFalse(commands::record([]));
        $payload = $DB->get_field(ledger::TABLE, 'payloadjson', ['eventtype' => 'command'], MUST_EXIST);
        $this->assertStringContainsString('admin/cli/reset_password.php', stripslashes($payload));
        $this->assertStringContainsString('--username --password -i', $payload);
        $this->assertStringNotContainsString('Secret', $payload);
        $this->assertStringNotContainsString('ann', $payload);
    }
}
