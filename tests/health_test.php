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

use core\check\result;
use local_activeguard\local\health;
use local_activeguard\local\ledger\filter;
use local_activeguard\local\ledger\last_check;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\severity;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\local\health::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\output\ledger_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\admins::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\bruteforce::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\bypass::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\csp::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\ledger::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\mfa::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\privatenetwork::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\registration::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\check\signingkey::class)]
/**
 * Tests of the health check and the pages.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\health
 * @covers     \local_activeguard\output\ledger_page
 * @covers     \local_activeguard\check\admins
 * @covers     \local_activeguard\check\bruteforce
 * @covers     \local_activeguard\check\bypass
 * @covers     \local_activeguard\check\csp
 * @covers     \local_activeguard\check\ledger
 * @covers     \local_activeguard\check\mfa
 * @covers     \local_activeguard\check\privatenetwork
 * @covers     \local_activeguard\check\registration
 * @covers     \local_activeguard\check\signingkey
 */
final class health_test extends \advanced_testcase {
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $DB->delete_records(ledger::TABLE);
        // PHPUnit empties the folder with the key file of the site after each test.
        unset_config('storedkey', 'local_activeguard');
    }

    /**
     * Status of a check.
     *
     * @param string $name
     * @return string
     */
    private function check_status(string $name): string {
        $class = "\\local_activeguard\\check\\$name";
        return (new $class())->get_result()->get_status();
    }

    /**
     * All checks have texts and links, and Moodle lists them in its own report.
     */
    public function test_all_checks(): void {
        $refs = array_map(static fn($check): string => $check->get_ref(), \core\check\manager::get_security_checks());
        foreach (health::own_checks() as $check) {
            $this->assertContains($check->get_ref(), $refs);
            $this->assertNotEmpty($check->get_name());
            $this->assertNotEmpty($check->get_result()->get_summary());
        }
        $this->assertDebuggingNotCalled();
    }

    /**
     * The state of the log.
     */
    public function test_ledger_check(): void {
        $this->assertSame(result::INFO, $this->check_status('ledger'));
        $last = ['time' => time(), 'ok' => true, 'count' => 0, 'seq' => 0];
        $set = static fn(array $change) => last_check::store($change + $last);
        $set([]);
        $this->assertSame(result::OK, $this->check_status('ledger'));
        $set(['time' => time() - 3 * DAYSECS]);
        $this->assertSame(result::WARNING, $this->check_status('ledger'));
        $set(['ok' => false]);
        $this->assertSame(result::CRITICAL, $this->check_status('ledger'));
        $set(['seq' => 9]);
        $this->assertSame(result::CRITICAL, $this->check_status('ledger'));
        // Whoever cuts off the log would like to change this result too.
        $set([]);
        $stored = get_config('local_activeguard', 'lastcheck');
        set_config('lastcheck', str_replace('time', 'tine', $stored), 'local_activeguard');
        $this->assertSame(result::CRITICAL, $this->check_status('ledger'));
        set_config('recording', 0, 'local_activeguard');
        $this->assertSame(result::WARNING, $this->check_status('ledger'));
    }

    /**
     * What stands in config.php.
     */
    public function test_server_lines(): void {
        global $CFG;
        $this->assertSame(result::INFO, $this->check_status('signingkey'));
        $this->assertSame(result::OK, $this->check_status('bypass'));
        $stored = get_config('local_activeguard', 'storedkey');
        set_config('storedkey', 'broken', 'local_activeguard');
        $this->assertSame(result::CRITICAL, $this->check_status('signingkey'));
        set_config('storedkey', $stored, 'local_activeguard');
        $CFG->config_php_settings['local_activeguard_key'] = 'short';
        $CFG->config_php_settings['local_activeguard_bypass'] = '1';
        $this->assertSame(result::ERROR, $this->check_status('signingkey'));
        $this->assertSame(result::ERROR, $this->check_status('bypass'));
        $CFG->config_php_settings['local_activeguard_key'] = str_repeat('k', 64);
        $this->assertSame(result::OK, $this->check_status('signingkey'));
    }

    /**
     * Settings of Moodle.
     */
    public function test_moodle_settings(): void {
        set_config('lockoutthreshold', 0);
        $this->assertSame(result::WARNING, $this->check_status('bruteforce'));
        set_config('lockoutthreshold', 10);
        $this->assertSame(result::OK, $this->check_status('bruteforce'));

        set_config('registerauth', 'email');
        $this->assertSame(result::WARNING, $this->check_status('registration'));
        set_config('registerauth', '');
        $this->assertSame(result::OK, $this->check_status('registration'));

        set_config('curlsecurityblockedhosts', "127.0.0.0/8\n10.0.0.0/8\n172.16.0.0/12\n192.168.0.0/16");
        $summary = (new check\privatenetwork())->get_result()->get_summary();
        $this->assertStringContainsString('169.254.169.254', $summary);
        $this->assertStringNotContainsString('10.0.0.1', $summary);
        set_config('curlsecurityblockedhosts', "127.0.0.0/8\n10.0.0.0/8\n172.16.0.0/12\n192.168.0.0/16\n169.254.169.254");
        $this->assertSame(result::OK, $this->check_status('privatenetwork'));

        $this->assertSame(result::OK, $this->check_status('admins'));
        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $ids[] = $this->getDataGenerator()->create_user()->id;
        }
        set_config('siteadmins', implode(',', $ids));
        $this->assertSame(result::WARNING, $this->check_status('admins'));
    }

    /**
     * The second factor.
     */
    public function test_mfa(): void {
        set_config('enabled', 0, 'tool_mfa');
        $this->assertSame(result::WARNING, $this->check_status('mfa'));
        set_config('enabled', 1, 'tool_mfa');
        foreach (\tool_mfa\plugininfo\factor::get_factors() as $factor) {
            set_config('enabled', 0, 'factor_' . $factor->name);
        }
        $this->assertSame(result::WARNING, $this->check_status('mfa'));
        // This one lets everybody in who has not set up a factor.
        set_config('enabled', 1, 'factor_nosetup');
        $this->assertSame(result::WARNING, $this->check_status('mfa'));
        set_config('enabled', 1, 'factor_totp');
        $this->assertSame(result::OK, $this->check_status('mfa'));
    }

    /**
     * The most urgent comes first.
     */
    public function test_order(): void {
        global $CFG;
        $CFG->config_php_settings['local_activeguard_bypass'] = '1';
        $levels = array_column(health::run(), 'level');
        $this->assertSame('act', $levels[0]);
        $this->assertSame('fine', end($levels));
    }

    /**
     * Names are escaped once, and people who are gone do not stop the page.
     */
    public function test_ledger_page(): void {
        global $DB, $PAGE;
        $PAGE->set_url('/local/activeguard/ledger.php');
        $user = $this->getDataGenerator()->create_user(['lastname' => 'Q & A']);
        $DB->set_field('user', 'firstname', '<b>Ann</b>', ['id' => $user->id]);
        ledger::append('admin_added', severity::CRITICAL, [], (int) $user->id, 999999);
        $types = ['admin_removed', 'entries_erased', 'entries_pruned', 'entry_rejected', 'logged_in_as', 'role_assigned'];
        foreach ($types as $type) {
            ledger::append($type);
        }
        $output = $PAGE->get_renderer('core');
        $data = (new output\ledger_page(new filter('all'), 0))->export_for_template($output);
        $this->assertCount(7, $data['days'][0]['lines']);
        $html = $output->render_from_template('local_activeguard/ledger', $data);
        $this->assertStringContainsString('&lt;b&gt;Ann&lt;/b&gt; Q &amp; A', $html);
        $this->assertStringNotContainsString('<b>Ann', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('Deleted user (999999)', $html);
        $data = (new output\ledger_page(new filter('critical'), 0))->export_for_template($output);
        $this->assertCount(1, $data['days'][0]['lines']);
        $this->assertDebuggingNotCalled();
    }
}
