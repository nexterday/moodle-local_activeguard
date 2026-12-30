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

namespace local_activeguard\local;

/**
 * Reads a large table in portions.
 *
 * A record set is not enough: on MariaDB and MySQL, Moodle still loads the whole result into the memory of PHP.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class portions {
    /**
     * All rows that fit, in the order of a column. Rows with the same value are ordered by id.
     *
     * @param string $table
     * @param string $where condition, empty for all rows
     * @param array $params numbered parameters
     * @param int $size rows that are read at once
     * @param string $key column with an index, never empty in the rows that fit
     * @param string $fields has to contain id and the key
     * @return \Generator
     */
    public static function read(
        string $table,
        string $where = '',
        array $params = [],
        int $size = 2000,
        string $key = 'id',
        string $fields = '*'
    ): \Generator {
        global $DB;
        $more = '';
        $place = [];
        do {
            $conditions = implode(' AND ', array_filter([$where === '' ? '' : "($where)", $more]));
            $order = $key === 'id' ? 'id' : "$key, id";
            $rows = $DB->get_records_select($table, $conditions, array_merge($params, $place), $order, $fields, 0, $size);
            foreach ($rows as $row) {
                $last = [$row->$key, $row->$key, $row->id];
                yield $row;
            }
            if ($rows) {
                $more = "$key >= ? AND ($key > ? OR id > ?)";
                $place = $last;
            }
        } while (count($rows) === $size);
    }
}
