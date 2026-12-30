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

namespace local_activeguard\local\privilege;

use local_activeguard\local\control\policy;
use local_activeguard\local\identity\anchors;
use local_activeguard\local\identity\privileged;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\ledger\keyring;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\server_config;
use local_activeguard\local\severity;

/**
 * Makes somebody an administrator for a short time.
 *
 * The right exists only while a request of this session runs. The list of administrators in the database is not touched,
 * so nothing has to be taken back when the time is over.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class elevation {
    /** @var string Table of all times. */
    public const TABLE = 'local_activeguard_jit';

    /** @var int[] Minutes that can be chosen. */
    public const MINUTES = [15, 30, 60, 120];

    /**
     * Whether a person may become an administrator for a time. Only config.php decides about it.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_eligible(int $userid): bool {
        return $userid > 0 && in_array($userid, server_config::elevatable(), true);
    }

    /**
     * Gives the right in this request, if a time is running.
     */
    public static function run(): void {
        global $CFG;
        $userid = privileged::present_id();
        if (!self::is_eligible($userid) || WS_SERVER || \core\session\manager::is_loggedinas() || is_siteadmin($userid)) {
            return;
        }
        if (self::present($userid)) {
            $CFG->siteadmins .= ',' . $userid;
        }
    }

    /**
     * The running time of a person in this session.
     *
     * @param int $userid
     * @return \stdClass|null
     */
    public static function present(int $userid): ?\stdClass {
        global $DB;
        $now = self::now();
        $rows = $DB->get_records_select(
            self::TABLE,
            'userid = ? AND timeended = 0 AND timestart <= ? AND timeexpires > ?',
            [$userid, $now, $now],
            'id DESC'
        );
        foreach ($rows as $row) {
            if (hash_equals(self::session(), $row->sessionhash) && hash_equals(self::sign($row), $row->signature)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Starts a time for the person of this session.
     *
     * @param int $minutes
     * @param string $reason
     * @param string $ticket
     * @param string $password asked again, because a session can be stolen or begin without one
     */
    public static function start(int $minutes, string $reason, string $ticket, string $password): void {
        global $DB;
        $userid = privileged::present_id();
        if (policy::is_paused() || !self::is_eligible($userid) || \core\session\manager::is_loggedinas()) {
            throw new \moodle_exception('nopermissions', 'error', '', get_string('elevatepage', 'local_activeguard'));
        }
        if (!privileged::has_just_logged_in(session_guard::FRESH)) {
            throw new \moodle_exception('stop_login', 'local_activeguard');
        }
        if (!anchors::is_intact($userid)) {
            throw new \moodle_exception('elevate_blocked', 'local_activeguard');
        }
        if (privileged::has_password() && !privileged::confirm_password($password)) {
            throw new \moodle_exception('elevate_wrongpassword', 'local_activeguard');
        }
        if (!in_array($minutes, self::MINUTES, true) || trim($reason) === '') {
            throw new \moodle_exception('invalidformdata', 'error');
        }
        self::end($userid);
        $now = self::now();
        $row = (object) [
            'userid' => $userid,
            'sessionhash' => self::session(),
            'reason' => \core_text::substr(trim($reason), 0, 255),
            'ticketref' => \core_text::substr(trim($ticket), 0, 100),
            'timestart' => $now,
            'timeexpires' => $now + $minutes * MINSECS,
            // Not valid before it is recorded.
            'timeended' => $now,
        ];
        $row->signature = self::sign($row);
        $row->id = $DB->insert_record(self::TABLE, $row);
        ledger::append(
            'elevation_started',
            severity::WARNING,
            ['minutes' => $minutes, 'number' => (int) $row->id],
            $userid,
            $userid
        );
        $DB->set_field(self::TABLE, 'timeended', 0, ['id' => $row->id]);
    }

    /**
     * Ends all running times of a person.
     *
     * @param int $userid
     */
    public static function end(int $userid): void {
        global $DB;
        $now = self::now();
        $rows = $DB->get_records_select(self::TABLE, 'userid = ? AND timeended = 0 AND timeexpires > ?', [$userid, $now]);
        foreach ($rows as $row) {
            $DB->set_field(self::TABLE, 'timeended', $now, ['id' => $row->id]);
            recorder::write(
                'elevation_ended',
                severity::INFO,
                ['number' => (int) $row->id],
                privileged::present_id(),
                $userid
            );
        }
    }

    /**
     * Keeps the right from lasting for ever.
     *
     * The page for administrators saves the list of the present request, so the person with the running time would be in it.
     *
     * @param string $list the list as it was saved
     * @param string $before the list before the change
     */
    public static function admins_changed(string $list, string $before): void {
        $userid = privileged::present_id();
        $ids = array_map('intval', explode(',', $list));
        if (!in_array($userid, $ids, true) || !self::is_eligible($userid) || !self::present($userid)) {
            return;
        }
        $others = array_diff(array_filter($ids), [$userid]);
        if (!$others) {
            // Nobody would be left when the time is over.
            $others = array_diff(array_filter(array_map('intval', explode(',', $before))), [$userid]);
            recorder::write('setting_restored', severity::CRITICAL, ['name' => 'siteadmins'], $userid);
        }
        set_config('siteadmins', implode(',', $others));
        self::run();
    }

    /**
     * Number of people who are administrators for a time now.
     *
     * @return int
     */
    public static function count_running(): int {
        global $DB;
        return $DB->count_records_select(self::TABLE, 'timeended = 0 AND timeexpires > ?', [self::now()]);
    }

    /**
     * A part of the list, the newest first.
     *
     * @param int|null $userid null for everybody
     * @param int $page
     * @param int $size
     * @return array the rows and the number of all rows
     */
    public static function history(?int $userid, int $page, int $size): array {
        global $DB;
        $conditions = $userid === null ? [] : ['userid' => $userid];
        return [
            $DB->get_records(self::TABLE, $conditions, 'id DESC', '*', $page * $size, $size),
            $DB->count_records(self::TABLE, $conditions),
        ];
    }

    /**
     * Signs a time, so that a row written into the database gives no right.
     *
     * @param \stdClass $row
     * @return string
     */
    private static function sign(\stdClass $row): string {
        $values = ['elevation', (int) $row->userid, $row->sessionhash, (int) $row->timestart, (int) $row->timeexpires];
        return hash_hmac('sha256', json_encode($values, JSON_THROW_ON_ERROR), keyring::current());
    }

    /**
     * Stands for the session, without telling its secret.
     *
     * @return string
     */
    private static function session(): string {
        return hash('sha256', 'local_activeguard/' . session_id());
    }

    /**
     * The present time.
     *
     * @return int
     */
    private static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }
}
