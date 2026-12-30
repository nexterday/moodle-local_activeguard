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

namespace local_activeguard\local\server;

use local_activeguard\local\findings;
use local_activeguard\local\severity;

/**
 * Looks what the database account of the site may do, and for triggers and functions in the database.
 *
 * Moodle needs neither, and both can bring a removed right back. Only MariaDB, MySQL and PostgreSQL are known.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class database_scanner {
    /** @var string Rights for the whole server that Moodle does not need. */
    private const RIGHTS = '/\b(ALL PRIVILEGES|FILE|SUPER|PROCESS|SHUTDOWN|CREATE USER|RELOAD|SYSTEM_VARIABLES_ADMIN)\b/';

    /** @var int The most triggers and functions that are listed. */
    private const MOST = 50;

    /**
     * Looks at everything.
     *
     * @return bool whether this kind of database is known
     */
    public static function scan(): bool {
        global $DB;
        $family = $DB->get_dbfamily();
        if (!in_array($family, ['mysql', 'postgres'], true)) {
            return false;
        }
        $start = \core\di::get(\core\clock::class)->time();
        foreach (self::rights($family) as $right) {
            findings::add('database', 'dbright', $right);
        }
        foreach (self::objects($family) as [$rule, $name, $content]) {
            findings::add('database', $rule, $name, 0, $content, severity::CRITICAL);
        }
        findings::sweep('database', $start);
        return true;
    }

    /**
     * Rights of the account that Moodle does not need.
     *
     * @param string $family
     * @return string[]
     */
    private static function rights(string $family): array {
        global $DB;
        if ($family === 'mysql') {
            return self::parse_grants(array_map(
                static fn(\stdClass $row): string => (string) current((array) $row),
                array_values($DB->get_records_sql('SHOW GRANTS'))
            ));
        }
        $row = $DB->get_record_sql('SELECT rolsuper, rolcreaterole FROM pg_roles WHERE rolname = current_user');
        $istrue = static fn(mixed $value): bool => in_array($value, [true, 't', '1', 1], true);
        $rights = [];
        if ($row && $istrue($row->rolsuper)) {
            return ['SUPERUSER'];
        }
        if ($row && $istrue($row->rolcreaterole)) {
            $rights[] = 'CREATEROLE';
        }
        foreach (['pg_execute_server_program', 'pg_read_server_files', 'pg_write_server_files'] as $role) {
            if ($istrue($DB->get_field_sql("SELECT pg_has_role(current_user, ?, 'MEMBER')", [$role]))) {
                $rights[] = $role;
            }
        }
        return $rights;
    }

    /**
     * Reads the answer of MariaDB and MySQL.
     *
     * @param string[] $grants
     * @return string[]
     */
    public static function parse_grants(array $grants): array {
        $rights = [];
        foreach ($grants as $grant) {
            // Rights for one database are what Moodle needs.
            if (!preg_match('/^GRANT (.+?) ON \*\.\* TO /i', $grant, $match)) {
                continue;
            }
            preg_match_all(self::RIGHTS, strtoupper($match[1]), $found);
            array_push($rights, ...$found[1]);
        }
        return array_values(array_unique($rights));
    }

    /**
     * Triggers and functions beside the tables of the site.
     *
     * @param string $family
     * @return string[][] each with rule, name and code
     */
    private static function objects(string $family): array {
        global $DB;
        $schema = $family === 'mysql' ? 'DATABASE()' : 'current_schema()';
        $triggers = $DB->get_recordset_sql(
            "SELECT trigger_name AS name, event_object_table AS place, action_statement AS code
               FROM information_schema.triggers
              WHERE trigger_schema = $schema",
            [],
            0,
            self::MOST
        );
        $objects = [];
        foreach ($triggers as $row) {
            $objects[] = ['dbtrigger', "$row->name ($row->place)", (string) $row->code];
        }
        $triggers->close();
        // Functions of extensions such as pg_trgm are not foreign.
        $sql = $family === 'mysql'
            ? "SELECT routine_name AS name, routine_definition AS code FROM information_schema.routines
                WHERE routine_schema = $schema"
            : "SELECT p.proname AS name, p.prosrc AS code
                 FROM pg_proc p
                 JOIN pg_namespace n ON n.oid = p.pronamespace
                WHERE n.nspname = $schema
                      AND NOT EXISTS (SELECT 1 FROM pg_depend d WHERE d.objid = p.oid AND d.deptype = 'e')";
        $routines = $DB->get_recordset_sql($sql, [], 0, self::MOST);
        foreach ($routines as $row) {
            $objects[] = ['dbroutine', (string) $row->name, (string) $row->code];
        }
        $routines->close();
        return $objects;
    }
}
