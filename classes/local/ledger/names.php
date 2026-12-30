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

namespace local_activeguard\local\ledger;

/**
 * Puts entries into words. People and roles are loaded with one query each.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class names {
    /** @var string[] Full names by user id. */
    private array $people = [];

    /** @var string[] Short names of roles by id. */
    private array $roles = [];

    /**
     * Loads the names for some entries.
     *
     * @param \stdClass[] $rows
     */
    public function __construct(array $rows) {
        global $DB;
        $ids = [];
        foreach ($rows as $row) {
            array_push($ids, (int) $row->actorid, (int) $row->targetid);
        }
        $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
        foreach ($DB->get_records_list('user', 'id', array_unique(array_filter($ids)), '', $fields) as $user) {
            $this->people[(int) $user->id] = fullname($user);
        }
        $this->roles = $DB->get_records_menu('role', null, '', 'id, shortname');
    }

    /**
     * Name of a person as plain text.
     *
     * @param int $userid
     * @return string
     */
    public function person(int $userid): string {
        return $this->people[$userid] ?? get_string('unknownuser', 'local_activeguard', $userid);
    }

    /**
     * Who did it.
     *
     * @param \stdClass $row
     * @return string
     */
    public function actor(\stdClass $row): string {
        return $row->actorid ? $this->person((int) $row->actorid) : get_string('system', 'local_activeguard');
    }

    /**
     * Describes the details of an entry in a few words.
     *
     * The text comes from the language string detail_<type>, with the stored values in its places.
     *
     * @param \stdClass $row
     * @return string plain text
     */
    public function details(\stdClass $row): string {
        if ($row->erased) {
            return get_string('erased', 'local_activeguard');
        }
        $data = json_decode((string) $row->payloadjson, true) ?: [];
        $key = 'detail_' . $row->eventtype;
        if (!$data || !get_string_manager()->string_exists($key, 'local_activeguard')) {
            return '';
        }
        $data = $this->translate($data);
        $text = get_string($key, 'local_activeguard', array_filter($data, 'is_scalar'));
        // An entry of an older version can lack a value.
        return str_contains($text, '{$a') ? '' : $text;
    }

    /**
     * Replaces stored codes by words.
     *
     * @param array $data
     * @return array
     */
    private function translate(array $data): array {
        $words = [
            'roleid' => ['role', fn(mixed $value): string => (string) ($this->roles[(int) $value] ?? $value)],
            'seqs' => ['count', static fn(mixed $value): string => (string) count((array) $value)],
            'mode' => ['mode', static fn(mixed $value): string => self::word('mode', $value)],
            'rule' => ['rulename', static fn(mixed $value): string => self::word('rule', $value)],
            'change' => ['changename', static fn(mixed $value): string => self::word('change', $value)],
            'profile' => ['profile', static fn(mixed $value): string => self::word('profile', $value)],
        ];
        foreach (array_intersect_key($words, $data) as $name => [$place, $translate]) {
            $data[$place] = $translate($data[$name]);
        }
        return $data;
    }

    /**
     * The name of a stored code. An unknown one stays as it is.
     *
     * @param string $kind
     * @param mixed $value
     * @return string
     */
    private static function word(string $kind, mixed $value): string {
        $value = clean_param((string) $value, PARAM_ALPHANUMEXT);
        $key = $kind . '_' . $value;
        return get_string_manager()->string_exists($key, 'local_activeguard') ? get_string($key, 'local_activeguard') : $value;
    }
}
