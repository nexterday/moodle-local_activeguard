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

namespace local_activeguard\local\identity;

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\server_config;
use local_activeguard\local\severity;

/**
 * Accounts named in config.php, which can become an administrator or are one.
 *
 * Moodle lets managers change the accounts of everybody who is not an administrator at this moment. Whoever may give such an
 * account a new password or address could log in with it and become an administrator.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class protected_accounts {
    /** @var string[] What opens an account. */
    private const FIELDS = ['username', 'email', 'auth'];

    /**
     * Runs before an account is changed. It does not depend on a control, because it protects a line in config.php.
     *
     * @param \stdClass $new
     * @param \stdClass $old
     */
    public static function check(\stdClass $new, \stdClass $old): void {
        $actor = privileged::present_id();
        if (!self::is_foreign((int) $old->id, $actor)) {
            return;
        }
        $changed = array_filter(
            self::FIELDS,
            static fn(string $name): bool => isset($new->$name) && (string) $new->$name !== (string) $old->$name
        );
        $haspassword = !empty($new->password) && $new->password !== ($old->password ?? '');
        if ($changed || $haspassword) {
            recorder::write('account_protected', severity::CRITICAL, [], $actor, (int) $old->id);
            throw new \moodle_exception('stop_foreign', 'local_activeguard');
        }
    }

    /**
     * Whether somebody who is no administrator changes a protected account of another person.
     *
     * @param int $userid
     * @param int $actor 0 for a synchronisation
     * @return bool
     */
    public static function is_foreign(int $userid, int $actor): bool {
        return !policy::is_paused() && !server_config::is_command() && $actor && $actor !== $userid && !is_siteadmin($actor)
            && in_array($userid, array_merge(server_config::elevatable(), server_config::pinned_admins()), true);
    }
}
