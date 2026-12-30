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

namespace local_activeguard\local\edge;

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Keeps important settings of Moodle at their safe value, whatever the database says.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class runtime_settings {
    /** @var string[] Networks and names that the site should not open. */
    public const PRIVATE_HOSTS = [
        '127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '169.254.0.0/16', '::1', 'fc00::/7', 'fe80::/10',
        'localhost',
    ];

    /** @var string[] Pages that show and save the stored values. With others in them, saving would make those last. */
    private const SETTINGS_PAGES = [
        '/admin/settings.php', '/admin/search.php', '/admin/auth.php', '/admin/upgradesettings.php', '/admin/category.php',
    ];

    /**
     * Sets the values for this request.
     */
    public static function run(): void {
        global $CFG, $SCRIPT;
        if (in_array($SCRIPT ?? '', self::SETTINGS_PAGES, true)) {
            return;
        }
        if (policy::enforces('settings')) {
            foreach (self::locked() as $name => $value) {
                $CFG->$name = $value;
            }
        }
        if (policy::enforces('network')) {
            $present = array_filter(array_map('trim', explode("\n", $CFG->curlsecurityblockedhosts ?? '')));
            $CFG->curlsecurityblockedhosts = implode("\n", array_unique([...$present, ...self::PRIVATE_HOSTS]));
        }
        if (policy::enforces('accounts')) {
            $CFG->registerauth = '';
            $CFG->guestloginbutton = '0';
            $CFG->autologinguests = '0';
        }
    }

    /**
     * Settings with their only safe value.
     *
     * @return string[]
     */
    public static function locked(): array {
        global $CFG;
        $locked = ['allowobjectembed' => '0', 'cookiehttponly' => '1'];
        if (str_starts_with($CFG->wwwroot, 'https://')) {
            $locked['cookiesecure'] = '1';
        }
        // A site that starts cron through a web address with a password would stand still.
        if (empty($CFG->cronremotepassword)) {
            $locked['cronclionly'] = '1';
        }
        return $locked;
    }

    /**
     * Writes the safe value back after somebody has changed it.
     *
     * The cookie settings are used before a plugin can run, so setting them for one request is not enough.
     *
     * @param string $name
     * @param string $value
     * @param int $actorid
     */
    public static function changed(string $name, string $value, int $actorid): void {
        $safe = self::locked()[$name] ?? null;
        if ($safe === null || (bool) $value === (bool) $safe || !policy::enforces('settings')) {
            return;
        }
        set_config($name, $safe);
        recorder::write('setting_restored', severity::WARNING, ['name' => $name], $actorid);
    }
}
