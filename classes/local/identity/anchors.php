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
use local_activeguard\local\ledger\keyring;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Remembers a signature of the login data of each privileged person. A change past Moodle does not fit it any more.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class anchors {
    /** @var string Table of the signatures. */
    public const TABLE = 'local_activeguard_anchors';

    /**
     * Takes over the present data of a person, after Moodle itself has changed it.
     *
     * @param int $userid
     */
    public static function renew(int $userid): void {
        global $DB;
        if (policy::mode('anchors') === policy::OFF || !privileged::is_one($userid)) {
            $DB->delete_records(self::TABLE, ['userid' => $userid]);
            return;
        }
        $user = $DB->get_record('user', ['id' => $userid], self::fields());
        if ($user) {
            self::store($user);
        }
    }

    /**
     * Compares all privileged people with their signatures, and makes those that are missing.
     *
     * @return int number of new changes
     */
    public static function check(): int {
        global $DB;
        $mode = policy::mode('anchors');
        if ($mode === policy::OFF) {
            return 0;
        }
        $ids = privileged::ids();
        $known = $DB->get_records(self::TABLE, null, '', 'userid, id, signature, timechanged');
        $found = 0;
        foreach ($DB->get_records_list('user', 'id', $ids, 'id', self::fields()) as $user) {
            $anchor = $known[$user->id] ?? null;
            if (!$anchor) {
                self::store($user);
            } else if (!$anchor->timechanged && !hash_equals($anchor->signature, self::sign($user))) {
                self::report($user, $anchor, $mode);
                $found++;
            }
        }
        // People who are no longer privileged.
        $gone = array_diff(array_keys($known), $ids);
        if ($gone) {
            $DB->delete_records_list(self::TABLE, 'userid', $gone);
        }
        return $found;
    }

    /**
     * Records a change, once until Moodle itself changes the account again.
     *
     * @param \stdClass $user
     * @param \stdClass $anchor
     * @param int $mode
     */
    private static function report(\stdClass $user, \stdClass $anchor, int $mode): void {
        global $DB;
        $DB->set_field(self::TABLE, 'timechanged', \core\di::get(\core\clock::class)->time(), ['id' => $anchor->id]);
        recorder::write('account_tampered', severity::CRITICAL, ['mode' => $mode], 0, (int) $user->id);
        if ($mode === policy::ENFORCE) {
            // Whoever knows the new password is thrown out once. The account stays open for its owner.
            \core\session\manager::destroy_user_sessions((int) $user->id);
        }
    }

    /**
     * Number of accounts with a change that is not settled.
     *
     * @return int
     */
    public static function count_open(): int {
        global $DB;
        return $DB->count_records_select(self::TABLE, 'timechanged > 0');
    }

    /**
     * Stores the signature of a person.
     *
     * @param \stdClass $user
     */
    private static function store(\stdClass $user): void {
        global $DB;
        $row = (object) [
            'userid' => $user->id,
            'signature' => self::sign($user),
            'timechanged' => 0,
            'timemodified' => \core\di::get(\core\clock::class)->time(),
        ];
        $row->id = $DB->get_field(self::TABLE, 'id', ['userid' => $user->id]);
        if ($row->id) {
            $DB->update_record(self::TABLE, $row);
        } else {
            $DB->insert_record(self::TABLE, $row);
        }
    }

    /**
     * Columns of the account that open it.
     *
     * @return string
     */
    private static function fields(): string {
        return 'id, username, password, email, auth';
    }

    /**
     * Signs the login data.
     *
     * @param \stdClass $user
     * @return string
     */
    private static function sign(\stdClass $user): string {
        $values = ['anchor', (int) $user->id, $user->username, $user->password, $user->email, $user->auth];
        return hash_hmac('sha256', json_encode($values, JSON_THROW_ON_ERROR), keyring::current());
    }
}
