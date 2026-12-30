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

namespace local_activeguard\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_activeguard\local\grades\seals;
use local_activeguard\local\identity\anchors;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\portions;
use local_activeguard\local\privilege\elevation;

/**
 * Privacy provider.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[][] Other tables with one person in each row, and what they hold. The first column is the person. */
    private const TABLES = [
        anchors::TABLE => ['userid', 'signature', 'hashformat', 'blocked', 'timechanged'],
        elevation::TABLE => ['userid', 'sessionhash', 'reason', 'ticketref', 'timestart', 'timeexpires', 'timeended'],
        seals::TABLE => ['usermodified', 'courseid', 'timecreated'],
    ];

    /**
     * Describes what is stored about people.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $fields = ['actorid', 'targetid', 'eventtype', 'iphash', 'payloadjson', 'timecreated'];
        foreach (self::TABLES as $table => $columns) {
            $short = substr($table, strlen('local_activeguard_'));
            $collection->add_database_table(
                $table,
                array_combine($columns, array_map(static fn(string $name): string => "privacy:metadata:$short:$name", $columns)),
                "privacy:metadata:$short"
            );
        }
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:message');
        $sent = ['actor', 'about', 'source', 'event', 'time'];
        $collection->add_external_location_link(
            'outside',
            array_combine($sent, array_map(static fn(string $name): string => "privacy:metadata:outside:$name", $sent)),
            'privacy:metadata:outside'
        );
        return $collection->add_database_table(
            ledger::TABLE,
            array_combine($fields, array_map(static fn(string $field): string => "privacy:metadata:ledger:$field", $fields)),
            'privacy:metadata:ledger'
        );
    }

    /**
     * Where something about a person is stored.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        $found = $DB->record_exists_select(ledger::TABLE, 'actorid = ? OR targetid = ?', [$userid, $userid]);
        foreach (self::TABLES as $table => [$person]) {
            $found = $found || $DB->record_exists($table, [$person => $userid]);
        }
        if ($found) {
            $list->add_system_context();
        }
        return $list;
    }

    /**
     * Everybody the log knows something about.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context() instanceof \context_system) {
            $userlist->add_from_sql('actorid', 'SELECT actorid FROM {' . ledger::TABLE . '} WHERE actorid <> 0', []);
            $userlist->add_from_sql('targetid', 'SELECT targetid FROM {' . ledger::TABLE . '} WHERE targetid <> 0', []);
            foreach (self::TABLES as $table => [$person]) {
                $userlist->add_from_sql($person, "SELECT $person FROM {" . $table . "} WHERE $person <> 0", []);
            }
        }
    }

    /**
     * Exports the entries of a person. Other people in them are not named.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $entries = [];
            $rows = portions::read(ledger::TABLE, 'actorid = ? OR targetid = ?', [$userid, $userid]);
            foreach ($rows as $row) {
                $entries[] = (object) [
                    'event' => get_string('event_' . $row->eventtype, 'local_activeguard'),
                    'didit' => transform::yesno((int) $row->actorid === $userid),
                    'isabout' => transform::yesno((int) $row->targetid === $userid),
                    'time' => transform::datetime($row->timecreated),
                ];
            }
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_activeguard')],
                (object) ['entries' => $entries]
            );
            self::export_tables($context, $userid);
        }
    }

    /**
     * Removes everybody from the log.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context instanceof \context_system) {
            ledger::erase_everybody();
            self::delete_rows(null);
        }
    }

    /**
     * Removes one person from the log.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                ledger::erase_users([(int) $contextlist->get_user()->id]);
                self::delete_rows([(int) $contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Removes several people from the log.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context() instanceof \context_system) {
            ledger::erase_users(array_map('intval', $userlist->get_userids()));
            self::delete_rows($userlist->get_userids());
        }
    }

    /**
     * Exports the rows of the other tables.
     *
     * @param \context $context
     * @param int $userid
     */
    private static function export_tables(\context $context, int $userid): void {
        global $DB;
        foreach (self::TABLES as $table => $columns) {
            $rows = [];
            foreach ($DB->get_records($table, [$columns[0] => $userid], 'id') as $row) {
                $row = array_intersect_key((array) $row, array_flip($columns));
                foreach ($row as $name => $value) {
                    $row[$name] = str_starts_with($name, 'time') && $value ? transform::datetime($value) : $value;
                }
                $rows[] = (object) $row;
            }
            if ($rows) {
                $name = get_string('privacy:metadata:' . substr($table, strlen('local_activeguard_')), 'local_activeguard');
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_activeguard'), $name],
                    (object) ['rows' => $rows]
                );
            }
        }
    }

    /**
     * Deletes the rows of the other tables.
     *
     * @param int[]|null $userids null for everybody
     */
    private static function delete_rows(?array $userids): void {
        global $DB;
        foreach (array_diff(array_keys(self::TABLES), [seals::TABLE]) as $table) {
            if ($userids === null) {
                $DB->delete_records($table);
            } else {
                $DB->delete_records_list($table, 'userid', $userids);
            }
        }
        // The seals of the grades stay, without the person.
        if ($userids === null) {
            $DB->set_field(seals::TABLE, 'usermodified', 0);
        } else if ($userids) {
            [$insql, $params] = $DB->get_in_or_equal($userids);
            $DB->set_field_select(seals::TABLE, 'usermodified', 0, "usermodified $insql", $params);
        }
    }
}
