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
use local_activeguard\local\control\registry;
use local_activeguard\local\control\reset;
use local_activeguard\local\ledger\ledger;

#[\PHPUnit\Framework\Attributes\CoversClass(policy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(registry::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(reset::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_activeguard\output\controls_page::class)]
/**
 * Tests of the modes and the profiles.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_activeguard\local\control\control
 * @covers     \local_activeguard\local\control\policy
 * @covers     \local_activeguard\local\control\registry
 * @covers     \local_activeguard\local\control\reset
 * @covers     \local_activeguard\output\controls_page
 */
final class control_test extends \advanced_testcase {
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $DB->delete_records(ledger::TABLE);
        unset_config('storedkey', 'local_activeguard');
        $this->setAdminUser();
    }

    /**
     * Kinds of all entries.
     *
     * @return string[]
     */
    private function types(): array {
        global $DB;
        return $DB->get_fieldset_select(ledger::TABLE, 'eventtype', '1 = 1 ORDER BY id');
    }

    /**
     * A new installation only watches, and nonsense in the database does not switch anything on.
     */
    public function test_default(): void {
        $this->assertSame([policy::OBSERVE], array_values(array_unique(policy::modes())));
        $this->assertSame('observe', policy::profile());
        set_config('mode_headers', '7', 'local_activeguard');
        $this->assertSame(policy::OBSERVE, policy::mode('headers'));
    }

    /**
     * The emergency switch stops every control.
     */
    public function test_pause(): void {
        global $CFG;
        policy::apply('strict');
        $this->assertContains(policy::ENFORCE, policy::modes());
        $CFG->config_php_settings['local_activeguard_bypass'] = '1';
        $modes = array_map([policy::class, 'mode'], array_keys(policy::modes()));
        $this->assertSame([policy::OFF], array_values(array_unique($modes)));
    }

    /**
     * A control that cannot act now is not switched to it, and the rest of the profile is.
     */
    public function test_obstacle(): void {
        global $CFG;
        $CFG->wwwroot = 'http://example.org';
        $this->assertSame(['hsts'], policy::change(['hsts' => policy::ENFORCE, 'headers' => policy::ENFORCE, 'unknown' => 2]));
        $this->assertSame(policy::OBSERVE, policy::mode('hsts'));
        $this->assertTrue(policy::enforces('headers'));
        $this->assertContains('origin', policy::apply('strict'));
        $CFG->wwwroot = 'https://example.org';
        $this->assertSame([], policy::change(['hsts' => policy::ENFORCE]));
        $this->assertTrue(policy::enforces('hsts'));
    }

    /**
     * After a lockdown everything is as it was before.
     */
    public function test_lockdown(): void {
        policy::apply('balanced');
        policy::change(['network' => policy::OFF]);
        $before = policy::modes();
        policy::apply('lockdown');
        policy::apply('lockdown');
        $this->assertTrue(policy::enforces('accounts'));
        $this->assertSame('lockdown', policy::profile());
        policy::end_lockdown();
        $this->assertSame($before, policy::modes());
        $this->assertSame('balanced', policy::profile());
        $types = $this->types();
        $this->assertSame(3, count(array_keys($types, 'profile_chosen', true)) - 1);
        $this->assertContains('setting_changed', $types);
    }

    /**
     * The command takes away the power of all controls and leaves a record.
     */
    public function test_reset(): void {
        policy::apply('strict');
        reset::run(false);
        $this->assertSame([policy::OBSERVE], array_values(array_unique(policy::modes())));
        reset::run(true);
        $this->assertSame([policy::OFF], array_values(array_unique(policy::modes())));
        $this->assertCount(2, array_keys($this->types(), 'controls_reset', true));
    }

    /**
     * Every control has its texts, and the page shows each once.
     */
    public function test_page(): void {
        global $PAGE;
        $PAGE->set_url('/local/activeguard/controls.php');
        $output = $PAGE->get_renderer('core');
        $data = (new output\controls_page())->export_for_template($output);
        $this->assertCount(count(registry::all()), array_merge(...array_column($data['areas'], 'controls')));
        $html = $output->render_from_template('local_activeguard/controls', $data);
        $this->assertStringNotContainsString('[[', $html);
        foreach (array_keys(registry::all()) as $id) {
            $this->assertStringContainsString('name="mode[' . $id . ']"', $html);
        }
        $this->assertDebuggingNotCalled();
    }

    /**
     * A mode in config.php counts, whatever stands in the database.
     */
    public function test_fixed(): void {
        global $CFG;
        $CFG->config_php_settings['local_activeguard_modes'] = ['headers' => 2, 'network' => 7];
        set_config('mode_headers', 0, 'local_activeguard');
        $this->assertTrue(policy::enforces('headers'));
        policy::change(['headers' => policy::OFF]);
        $this->assertTrue(policy::enforces('headers'));
        $this->assertSame(policy::OBSERVE, policy::mode('network'));
    }

    /**
     * Choosing a profile while the emergency switch is on changes what is stored, and counts later.
     */
    public function test_change_while_paused(): void {
        global $CFG;
        policy::change(['headers' => policy::ENFORCE]);
        $CFG->config_php_settings['local_activeguard_bypass'] = true;
        policy::change(['headers' => policy::OFF]);
        $this->assertSame(policy::OFF, policy::stored('headers'));
        policy::change(['headers' => policy::ENFORCE]);
        $this->assertSame(policy::OFF, policy::mode('headers'));
        $CFG->config_php_settings['local_activeguard_bypass'] = false;
        $this->assertTrue(policy::enforces('headers'));
    }
}
