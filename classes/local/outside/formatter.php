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

namespace local_activeguard\local\outside;

use local_activeguard\local\ledger\keyring;
use local_activeguard\local\severity;

/**
 * Writes an entry of the log in the way that other systems read it.
 *
 * People have a name that changes every day, so another system can connect the entries of a day, but not follow somebody for
 * years. The number of the entry leads back to the person, for whoever may read the log here.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class formatter {
    /** @var string[] Details that say nothing about a person. */
    private const DETAILS = [
        'mode', 'rule', 'place', 'component', 'page', 'limit', 'count', 'people', 'roleid', 'courseid', 'itemid', 'change', 'host',
        'days', 'profile', 'problems',
    ];

    /** @var string[] Rules whose place holds a name that people have chosen. */
    private const NAMED_BY_PEOPLE = ['package', 'toomany', 'largefile', 'toolemail', 'toolmembers', 'webfile'];

    /** @var int[] Levels of the format CEF, from 0 to 10. */
    private const LEVELS = [severity::INFO => 3, severity::WARNING => 6, severity::CRITICAL => 9];

    /**
     * The parts of an entry that leave the site.
     *
     * @param \stdClass $row
     * @return array
     */
    public static function fields(\stdClass $row): array {
        global $CFG;
        $payload = json_decode((string) $row->payloadjson, true) ?: [];
        // The name of a setting is no secret, but in other entries a name can belong to a person.
        $allowed = array_merge(self::DETAILS, $row->eventtype === 'setting_changed' ? ['name', 'plugin'] : []);
        if (in_array($payload['rule'] ?? '', self::NAMED_BY_PEOPLE, true)) {
            // Here the place has the name of a file or a tool, which somebody has chosen.
            unset($payload['place']);
        }
        $details = array_filter(array_intersect_key($payload, array_flip($allowed)), 'is_scalar');
        return [
            'time' => gmdate('Y-m-d\TH:i:s\Z', (int) $row->timecreated),
            'site' => parse_url($CFG->wwwroot, PHP_URL_HOST),
            'entry' => (int) $row->seq,
            'event' => $row->eventtype,
            'name' => self::name($row->eventtype),
            'severity' => ['info', 'warning', 'critical'][(int) $row->severity] ?? 'info',
            'actor' => self::person((int) $row->actorid, (int) $row->timecreated),
            'about' => self::person((int) $row->targetid, (int) $row->timecreated),
            'source' => $row->iphash ? substr($row->iphash, 0, 16) : null,
            'details' => $details ?: new \stdClass(),
            // Whoever keeps this outside can later prove that the log here was not cut off.
            'signature' => $row->rowhash,
        ];
    }

    /**
     * One line of JSON.
     *
     * @param \stdClass $row
     * @return string
     */
    public static function json(\stdClass $row): string {
        return json_encode(self::fields($row), JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * One line in the Common Event Format.
     *
     * @param \stdClass $row
     * @return string
     */
    public static function cef(\stdClass $row): string {
        $fields = self::fields($row);
        $head = array_map(
            static fn(string $value): string => str_replace(['\\', '|', "\r", "\n"], ['\\\\', '\\|', ' ', ' '], $value),
            ['Nexterday', 'Active Guard', self::release(), $fields['event'], $fields['name']]
        );
        $more = [
            'rt' => (string) ((int) $row->timecreated * 1000),
            'dvchost' => $fields['site'],
            'externalId' => (string) $fields['entry'],
            'suid' => $fields['actor'],
            'duid' => $fields['about'],
            'cs1Label' => 'source',
            'cs1' => $fields['source'],
            'cs2Label' => 'signature',
            'cs2' => $fields['signature'],
            'msg' => http_build_query((array) $fields['details'], '', ' ', PHP_QUERY_RFC3986),
        ];
        $pairs = [];
        foreach (array_filter($more, static fn(?string $value): bool => $value !== null && $value !== '') as $name => $value) {
            $pairs[] = $name . '=' . str_replace(['\\', '=', "\r", "\n"], ['\\\\', '\\=', ' ', '\\n'], $value);
        }
        $level = self::LEVELS[(int) $row->severity] ?? 3;
        return 'CEF:0|' . implode('|', $head) . "|$level|" . implode(' ', $pairs);
    }

    /**
     * A short message for a chat.
     *
     * @param \stdClass[] $rows
     * @return string JSON
     */
    public static function chat(array $rows): string {
        global $CFG;
        $lines = [];
        foreach (array_slice($rows, 0, 10) as $row) {
            $lines[] = severity::options()[(int) $row->severity] . ': ' . self::name($row->eventtype) . " (No. $row->seq)";
        }
        if (count($rows) > 10) {
            $lines[] = get_string('chat_more', 'local_activeguard', count($rows) - 10);
        }
        $title = get_string('chat_title', 'local_activeguard', parse_url($CFG->wwwroot, PHP_URL_HOST));
        $text = $title . "\n" . implode("\n", $lines);
        return json_encode(['text' => $text], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Name of an event.
     *
     * @param string $type
     * @return string
     */
    public static function name(string $type): string {
        $key = 'event_' . $type;
        return get_string_manager()->string_exists($key, 'local_activeguard') ? get_string($key, 'local_activeguard') : $type;
    }

    /**
     * Name of a person for one day.
     *
     * @param int $userid
     * @param int $time
     * @return string|null null for nobody
     */
    private static function person(int $userid, int $time): ?string {
        if (!$userid) {
            return null;
        }
        return substr(hash_hmac('sha256', 'person ' . gmdate('Y-m-d', $time) . " $userid", keyring::current()), 0, 16);
    }

    /**
     * Version of this plugin.
     *
     * @return string
     */
    private static function release(): string {
        return (string) (\core_plugin_manager::instance()->get_plugin_info('local_activeguard')->release ?? '');
    }
}
