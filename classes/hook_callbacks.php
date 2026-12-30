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

use local_activeguard\local\ai\guarded_manager;
use local_activeguard\local\content\login_page;
use local_activeguard\local\control\policy;
use local_activeguard\local\dataloss;
use local_activeguard\local\edge;
use local_activeguard\local\identity;
use local_activeguard\local\privilege\elevation;
use local_activeguard\local\server\commands;
use local_activeguard\local\server\plugin_scanner;

/**
 * Runs the controls at the points that Moodle offers.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Runs on every request, as soon as Moodle has read its settings.
     *
     * A fault in one control must neither stop the site nor the other controls.
     *
     * @param \core\hook\after_config $hook
     */
    public static function after_config(\core\hook\after_config $hook): void {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning) || policy::is_paused()) {
            return;
        }
        self::each([
            [edge\origin::class, 'run'],
            [identity\pinned_admins::class, 'run'],
            [elevation::class, 'run'],
            [edge\runtime_settings::class, 'run'],
            [edge\response_headers::class, 'run'],
            [login_page::class, 'run'],
            [plugin_scanner::class, 'run'],
            [commands::class, 'run'],
            [identity\session_guard::class, 'run'],
            [identity\service_guard::class, 'run'],
            [edge\rate_limits::class, 'run'],
            [dataloss\decoys::class, 'run'],
            [dataloss\export_meter::class, 'run'],
        ]);
    }

    /**
     * Runs before an account is changed. The exception of the control reaches the person.
     *
     * @param \core_user\hook\before_user_updated $hook
     */
    public static function before_user_updated(\core_user\hook\before_user_updated $hook): void {
        identity\protected_accounts::check($hook->user, $hook->currentuserdata);
        identity\email_lock::check($hook->user, $hook->currentuserdata);
    }

    /**
     * Shows people who can become an administrator for a time the way to it.
     *
     * @param \core_user\hook\extend_user_menu $hook
     */
    public static function extend_user_menu(\core_user\hook\extend_user_menu $hook): void {
        if (!elevation::is_eligible(identity\privileged::present_id())) {
            return;
        }
        $url = new \moodle_url('/local/activeguard/elevate.php');
        $title = get_string('elevatepage', 'local_activeguard');
        if (method_exists($hook, 'add_menu_item')) {
            $hook->add_menu_item(new \core_user\output\user_action_menu\link($url, $title));
            return;
        }
        // Moodle 5.2 and older.
        $hook->add_navitem((object) [
            'itemtype' => 'link',
            'url' => $url,
            'title' => $title,
            'titleidentifier' => 'elevatepage,local_activeguard',
        ]);
    }

    /**
     * Runs before a page is sent.
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        login_page::watch($PAGE);
    }

    /**
     * Puts the guarded AI manager into the place of the one of Moodle.
     *
     * @param \core\hook\di_configuration $hook
     */
    public static function di_configuration(\core\hook\di_configuration $hook): void {
        $hook->add_definition(\core_ai\manager::class, \DI\autowire(guarded_manager::class));
    }

    /**
     * Runs several controls.
     *
     * @param callable[] $controls
     */
    private static function each(array $controls): void {
        foreach ($controls as $control) {
            try {
                $control();
            } catch (\Throwable $e) {
                debugging('local_activeguard: ' . $e->getMessage(), DEBUG_NORMAL);
            }
        }
    }
}
