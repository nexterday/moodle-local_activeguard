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
use local_activeguard\local\edge\origin;
use local_activeguard\local\edge\response_headers;
use local_activeguard\local\edge\runtime_settings;
use local_activeguard\local\ledger\ledger;

#[\PHPUnit\Framework\Attributes\CoversClass(origin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(response_headers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(runtime_settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\local\ledger\recorder::class)]
/**
 * Tests of the controls at the edge of the site.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\edge\origin
 * @covers     \local_activeguard\local\edge\response_headers
 * @covers     \local_activeguard\local\edge\runtime_settings
 * @covers     \local_activeguard\local\ledger\recorder
 */
final class edge_test extends \advanced_testcase {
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
        unset($_SERVER['HTTP_X_ORIGIN_VERIFY']);
        $GLOBALS['SCRIPT'] = null;
        parent::tearDown();
    }

    /**
     * Only the right header opens the way, or an address that is exempt.
     */
    public function test_origin(): void {
        global $CFG;
        [$old, $new] = [str_repeat('a', 40), str_repeat('b', 40)];
        $this->assertTrue(origin::is_allowed());
        $this->assertNotNull(origin::obstacle());
        $CFG->config_php_settings['local_activeguard_origin_secret'] = 'short';
        $this->assertTrue(origin::is_allowed());
        $CFG->config_php_settings['local_activeguard_origin_secret'] = [$old, $new];
        $this->assertFalse(origin::is_allowed());
        $_SERVER['HTTP_X_ORIGIN_VERIFY'] = $old . 'x';
        $this->assertFalse(origin::is_allowed());
        foreach ([$old, $new] as $secret) {
            $_SERVER['HTTP_X_ORIGIN_VERIFY'] = $secret;
            $this->assertTrue(origin::is_allowed());
        }
        unset($_SERVER['HTTP_X_ORIGIN_VERIFY']);
        $_SERVER['REMOTE_ADDR'] = '10.1.2.3';
        $CFG->config_php_settings['local_activeguard_origin_exempt'] = '192.168.0.0/16, 10.1.0.0/16';
        $this->assertTrue(origin::is_allowed());
        $_SERVER['REMOTE_ADDR'] = '10.2.2.3';
        $this->assertFalse(origin::is_allowed());
    }

    /**
     * Without "enforce" there is no header, and https decides about the lasting one.
     */
    public function test_headers(): void {
        global $CFG;
        $this->assertSame([], response_headers::all());
        policy::change(['headers' => policy::ENFORCE]);
        $CFG->referrerpolicy = 'default';
        $this->assertCount(4, response_headers::all());
        $CFG->referrerpolicy = 'no-referrer';
        $this->assertArrayNotHasKey('Referrer-Policy', response_headers::all());
        $CFG->wwwroot = 'https://example.org';
        policy::change(['hsts' => policy::ENFORCE]);
        $this->assertSame('max-age=15552000', response_headers::all()['Strict-Transport-Security']);
        $CFG->wwwroot = 'http://example.org';
        $this->assertArrayNotHasKey('Strict-Transport-Security', response_headers::all());
    }

    /**
     * Addresses of the internal network are refused, and entries of the site stay.
     */
    public function test_network(): void {
        global $CFG;
        $CFG->curlsecurityblockedhosts = "bad.example.org\r\n10.0.0.0/8";
        $CFG->curlsecurityallowedport = '';
        $blocked = static fn(string $url): bool => (new \core\files\curl_security_helper())->url_is_blocked($url);
        runtime_settings::run();
        $this->assertFalse($blocked('http://192.168.1.1/'));
        policy::change(['network' => policy::ENFORCE]);
        runtime_settings::run();
        runtime_settings::run();
        foreach (['192.168.1.1', '169.254.169.254', '127.0.0.1', '[::1]', '[fc00::1]', '[fe80::1]', 'bad.example.org'] as $host) {
            $this->assertTrue($blocked("http://$host/"), $host);
        }
        $this->assertFalse($blocked('http://93.184.216.34/'));
        $this->assertCount(10, explode("\n", $CFG->curlsecurityblockedhosts));
        $this->assertDebuggingNotCalled();
    }

    /**
     * An unsafe value counts neither in the request nor in the database.
     */
    public function test_settings(): void {
        global $CFG, $DB;
        $change = static function (string $name, string $value) use (&$CFG): void {
            $old = $CFG->$name ?? '';
            set_config($name, $value);
            add_to_config_log($name, (string) $old, $value, null);
        };
        $change('allowobjectembed', '1');
        $this->assertEquals('1', get_config('core', 'allowobjectembed'));
        policy::change(['settings' => policy::ENFORCE]);
        runtime_settings::run();
        $this->assertSame('0', $CFG->allowobjectembed);
        $change('cookiehttponly', '0');
        $this->assertEquals('1', get_config('core', 'cookiehttponly'));
        $this->assertSame(1, $DB->count_records(ledger::TABLE, ['eventtype' => 'setting_restored']));
        $change('cookiehttponly', '1');
        $this->assertSame(1, $DB->count_records(ledger::TABLE, ['eventtype' => 'setting_restored']));

        $CFG->cronremotepassword = '';
        $this->assertArrayHasKey('cronclionly', runtime_settings::locked());
        $CFG->cronremotepassword = 'used by a web cron';
        $this->assertArrayNotHasKey('cronclionly', runtime_settings::locked());
    }

    /**
     * In a lockdown nobody new comes in, and the setting itself stays.
     */
    public function test_accounts(): void {
        global $CFG;
        set_config('registerauth', 'email');
        policy::change(['accounts' => policy::ENFORCE]);
        runtime_settings::run();
        $this->assertSame('', $CFG->registerauth);
        $this->assertSame('email', get_config('core', 'registerauth'));

        // A page that saves settings has to show the stored value, else it would be lost.
        $CFG->registerauth = 'email';
        $GLOBALS['SCRIPT'] = '/admin/settings.php';
        runtime_settings::run();
        $this->assertSame('email', $CFG->registerauth);
    }

    /**
     * What could happen on every request is recorded once in a while.
     */
    public function test_once(): void {
        global $DB;
        $clock = $this->mock_clock_with_frozen();
        $write = static fn(string $key): bool => local\ledger\recorder::write_once($key, 60, 'origin_bypassed', 1, ['mode' => 1]);
        $this->assertTrue($write('a'));
        $this->assertFalse($write('a'));
        $this->assertTrue($write('b'));
        $clock->bump(61);
        $this->assertTrue($write('a'));
        $this->assertSame(3, $DB->count_records(ledger::TABLE));
    }
}
