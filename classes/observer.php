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

use core\event\base;
use local_activeguard\local\edge\runtime_settings;
use local_activeguard\local\identity\anchors;
use local_activeguard\local\identity\pinned_admins;
use local_activeguard\local\identity\privileged;
use local_activeguard\local\identity\role_quarantine;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\privilege\elevation;
use local_activeguard\local\severity;

/**
 * Writes security events of Moodle into the log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /** @var string[] Settings of Moodle that decide who gets in, what runs on pages and where the site connects to. */
    private const WATCHED = [
        'additionalhtmlfooter', 'additionalhtmlhead', 'additionalhtmltopofbody', 'allowobjectembed', 'auth', 'cookiehttponly',
        'cookiesecure', 'cronclionly', 'curlsecurityallowedport', 'curlsecurityblockedhosts', 'debug', 'debugdisplay',
        'enablewebservices', 'forcelogin', 'passwordpolicy', 'registerauth', 'siteadmins', 'webserviceprotocols',
    ];

    /** @var string[] Plugins whose settings are all watched. */
    private const WATCHED_PLUGINS = ['local_activeguard', 'tool_mfa', 'auth_antihammer', 'local_csp', 'tool_registrationrules'];

    /** @var string[] Settings of this plugin that decide whether anybody notices something. */
    private const OWN_EYES = ['recording', 'alerts', 'outsideformat', 'outsideurl'];

    /**
     * A setting was changed. Only its name is recorded, because values can hold secrets.
     *
     * @param \core\event\config_log_created $event
     */
    public static function config_changed(\core\event\config_log_created $event): void {
        $name = (string) $event->other['name'];
        $plugin = (string) ($event->other['plugin'] ?? '');
        $iscore = $plugin === '' || $plugin === 'core';
        if ($iscore ? !in_array($name, self::WATCHED, true) : !in_array($plugin, self::WATCHED_PLUGINS, true)) {
            return;
        }
        // The defaults that Moodle stores during an installation are not a change.
        if (!isset($event->other['oldvalue'])) {
            return;
        }
        if ($iscore && $name === 'siteadmins') {
            self::admins_changed($event);
            elevation::admins_changed((string) $event->other['value'], (string) $event->other['oldvalue']);
            return;
        }
        $details = ['name' => $name, 'plugin' => $iscore ? 'core' : $plugin];
        if ($plugin === 'local_activeguard' && in_array($name, self::OWN_EYES, true)) {
            // Moodle has stored the new value already, so without this the end of the recording would not be recorded.
            recorder::write_always('setting_changed', severity::CRITICAL, $details, (int) $event->userid);
            return;
        }
        self::record($event, 'setting_changed', severity::WARNING, $details);
        if ($iscore) {
            runtime_settings::changed($name, (string) ($event->other['value'] ?? ''), (int) $event->userid);
        }
    }

    /**
     * One entry for each person, so that requests about personal data find them.
     *
     * @param \core\event\config_log_created $event
     */
    private static function admins_changed(\core\event\config_log_created $event): void {
        $old = self::ids($event->other['oldvalue']);
        $new = self::ids($event->other['value'] ?? '');
        // Those without approval are missing in the list of the page, so saving it removes them for good.
        $old = array_unique(array_merge($old, pinned_admins::strangers()));
        foreach (array_diff($new, $old) as $userid) {
            self::record($event, 'admin_added', severity::CRITICAL, [], $userid);
        }
        foreach (array_diff($old, $new) as $userid) {
            self::record($event, 'admin_removed', severity::CRITICAL, [], $userid);
        }
    }

    /**
     * Somebody got a role for the whole site.
     *
     * @param \core\event\role_assigned $event
     */
    public static function role_assigned(\core\event\role_assigned $event): void {
        if ((int) $event->contextlevel === CONTEXT_SYSTEM) {
            self::record($event, 'role_assigned', severity::WARNING, ['roleid' => (int) $event->objectid]);
            role_quarantine::check($event);
        }
    }

    /**
     * Somebody lost a role for the whole site.
     *
     * @param \core\event\role_unassigned $event
     */
    public static function role_unassigned(\core\event\role_unassigned $event): void {
        if ((int) $event->contextlevel === CONTEXT_SYSTEM) {
            self::record($event, 'role_unassigned', severity::INFO, ['roleid' => (int) $event->objectid]);
        }
    }

    /**
     * Somebody logged in.
     *
     * @param \core\event\user_loggedin $event
     */
    public static function logged_in(\core\event\user_loggedin $event): void {
        privileged::logged_in();
        session_guard::logged_in((int) $event->userid);
        anchors::check_login((int) $event->userid);
    }

    /**
     * An account was changed through Moodle.
     *
     * @param base $event
     */
    public static function account_changed(base $event): void {
        anchors::renew((int) $event->relateduserid, $event instanceof \core\event\user_password_updated);
    }

    /**
     * A token for web services was created by a person. Those of the Moodle App are left out.
     *
     * @param \core\event\webservice_token_created $event
     */
    public static function token_created(\core\event\webservice_token_created $event): void {
        if (empty($event->other['auto'])) {
            self::record($event, 'token_created', severity::WARNING, ['tokenid' => (int) $event->objectid]);
        }
    }

    /**
     * Somebody logged in as another person.
     *
     * @param \core\event\user_loggedinas $event
     */
    public static function logged_in_as(\core\event\user_loggedinas $event): void {
        self::record($event, 'logged_in_as', severity::WARNING, []);
    }

    /**
     * Writes an entry about an event.
     *
     * @param base $event
     * @param string $type
     * @param int $severity
     * @param array $payload
     * @param int|null $targetid whom it is about, if the event does not say it
     */
    private static function record(
        base $event,
        string $type,
        int $severity,
        array $payload,
        ?int $targetid = null
    ): void {
        recorder::write($type, $severity, $payload, (int) $event->userid, $targetid ?? (int) $event->relateduserid);
    }

    /**
     * Turns a list such as "2,15" into numbers.
     *
     * @param string|null $list
     * @return int[]
     */
    private static function ids(?string $list): array {
        return array_map('intval', array_filter(explode(',', (string) $list), 'is_numeric'));
    }
}
