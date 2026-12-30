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

namespace local_activeguard\local\dataloss;

use local_activeguard\local\accounts;
use local_activeguard\local\control\policy;
use local_activeguard\local\edge\counter;
use local_activeguard\local\identity\containment;
use local_activeguard\local\identity\privileged;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Accounts of people who do not exist. Whoever looks at one is probably copying the list of people.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class decoys {
    /** @var string Table of the decoys. */
    public const TABLE = 'local_activeguard_canaries';

    /** @var int Different decoys within an hour after which the account is locked. */
    public const ENOUGH = 2;

    /** @var string[] Pages about one person, with the name of the parameter. */
    private const PAGES = [
        '/user/profile.php' => 'id',
        '/user/view.php' => 'id',
        '/message/index.php' => 'id',
        '/user/contactsitesupport.php' => 'id',
        '/course/loginas.php' => 'user',
    ];

    /**
     * Ids of all decoys. They are kept in the settings, because each request asks for them.
     *
     * @return int[]
     */
    public static function ids(): array {
        return array_values(array_filter(array_map('intval', explode(',', (string) get_config('local_activeguard', 'decoys')))));
    }

    /**
     * Creates a decoy. It can neither log in nor get messages.
     *
     * @param string $firstname
     * @param string $lastname
     * @return int id of the account
     */
    public static function create(string $firstname, string $lastname): int {
        global $CFG, $DB;
        $base = trim(\core_user::clean_field(
            \core_text::strtolower(\core_text::specialtoascii("$firstname.$lastname")),
            'username'
        ), '.') ?: 'person';
        $username = $base;
        for ($i = 2; $DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id]); $i++) {
            $username = $base . $i;
        }
        $host = parse_url($CFG->wwwroot, PHP_URL_HOST);
        $host = str_contains($host, '.') && \core\ip_utils::is_domain_name($host) ? $host : 'example.com';
        $id = accounts::create((object) [
            'username' => $username,
            'firstname' => $firstname,
            'lastname' => $lastname,
            // An address on this host, where nobody gets it. Moodle sends nothing to accounts without a login anyway.
            'email' => $username . '@' . $host,
            'auth' => 'nologin',
            'confirmed' => 1,
            'emailstop' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ]);
        $DB->insert_record(self::TABLE, [
            'userid' => $id, 'triggered' => 0, 'timetriggered' => 0, 'timecreated' => \core\di::get(\core\clock::class)->time(),
        ]);
        self::store_ids();
        return $id;
    }

    /**
     * Deletes a decoy with its account.
     *
     * @param int $userid
     */
    public static function delete(int $userid): void {
        global $DB;
        if (!$DB->record_exists(self::TABLE, ['userid' => $userid])) {
            return;
        }
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
        self::store_ids();
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'auth' => 'nologin']);
        if ($user) {
            delete_user($user);
        }
    }

    /**
     * Copies the ids into the settings.
     */
    private static function store_ids(): void {
        global $DB;
        set_config('decoys', implode(',', $DB->get_fieldset_select(self::TABLE, 'userid', '1 = 1')), 'local_activeguard');
    }

    /**
     * Looks whether the present page is about a decoy. It counts also if Moodle refuses the page afterwards.
     */
    public static function run(): void {
        global $SCRIPT;
        $decoys = self::ids();
        if (!$decoys || !isset(self::PAGES[$SCRIPT ?? ''])) {
            return;
        }
        // A picture or a frame with this address in the text of somebody else is no visit. Scripts do not send the header.
        $kind = $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '';
        if ($kind !== '' && !in_array($kind, ['document', 'empty'], true)) {
            return;
        }
        self::check([optional_param(self::PAGES[$SCRIPT], 0, PARAM_INT)]);
    }

    /**
     * Looks whether a call of a web service names a decoy.
     *
     * @param string $function
     * @param array $params in the order of the function
     */
    public static function check_service(string $function, array $params): void {
        if (!self::ids()) {
            return;
        }
        $ids = match ($function) {
            'core_user_get_users_by_field' => ($params[0] ?? '') === 'id' ? (array) $params[1] : [],
            'core_user_get_course_user_profiles' => array_column((array) $params[0], 'userid'),
            'core_message_send_instant_messages' => array_column((array) $params[0], 'touserid'),
            'core_enrol_get_users_courses', 'core_user_view_user_profile' => [$params[0] ?? 0],
            default => [],
        };
        self::check($ids);
    }

    /**
     * Acts if somebody has touched a decoy.
     *
     * @param array $userids ids of the people who are asked for
     */
    public static function check(array $userids): void {
        global $DB, $USER;
        $mode = policy::mode('decoys');
        $touched = array_intersect(self::ids(), array_map('intval', $userids));
        if ($mode === policy::OFF || !$touched) {
            return;
        }
        // In a web service there is no session, but the person is known.
        $actor = privileged::present_id() ?: (isguestuser() ? 0 : (int) ($USER->id ?? 0));
        $isadmin = $actor && is_siteadmin($actor);
        $decoy = (int) reset($touched);
        $new = recorder::write_once(
            "$mode/$actor/$decoy/" . ($actor ? '' : getremoteaddr('')),
            HOURSECS,
            'decoy_touched',
            $actor && !$isadmin ? severity::CRITICAL : severity::WARNING,
            ['mode' => $mode, 'count' => count($touched)],
            $actor,
            $decoy
        );
        if ($new) {
            [$insql, $params] = $DB->get_in_or_equal(array_values($touched));
            $DB->execute(
                'UPDATE {' . self::TABLE . "} SET triggered = triggered + 1, timetriggered = ? WHERE userid $insql",
                [\core\di::get(\core\clock::class)->time(), ...$params]
            );
        }
        if ($actor && !$isadmin) {
            self::react($actor, $mode, $new ? count($touched) : 0);
        }
    }

    /**
     * Locks the account of a person who has touched several decoys.
     *
     * @param int $actor
     * @param int $mode
     * @param int $count how many were touched for the first time now
     */
    private static function react(int $actor, int $mode, int $count): void {
        // One visit can be the link of a joker. Whoever goes through all accounts meets more of them.
        [$different] = counter::add("decoys/$mode/$actor", HOURSECS, $count);
        if ($mode === policy::ENFORCE && $different >= self::ENOUGH) {
            containment::lock($actor);
            \local_activeguard\local\edge\stop::request(get_string('stop_account', 'local_activeguard'));
        }
    }
}
