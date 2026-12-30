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

use local_activeguard\local\severity;

/**
 * What somebody wants to see of the log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class filter {
    /** @var int[] Lowest severity of each choice. */
    private const LEVELS = ['attention' => severity::WARNING, 'critical' => severity::CRITICAL, 'all' => severity::INFO];

    /** @var int[] Periods in days, 0 for no limit. */
    private const PERIODS = [1, 7, 30, 90, 0];

    /** @var int With more people of that name the search has to be more precise. */
    private const MAX_PEOPLE = 200;

    /** @var int[]|null People that fit the name, null without a name. */
    private ?array $people = null;

    /** @var bool Whether the name fits too many people. */
    private bool $toomany = false;

    /**
     * Takes over the choices. Unknown values become the default.
     *
     * @param string $level attention, critical or all
     * @param int $days
     * @param string $type kind of event, empty for all
     * @param string $person part of a name
     * @param int $entry number of one entry, 0 for all
     * @param int $actorid only what this person did, -1 for everybody, 0 for the system
     * @param int $hour only the hour that starts at this time
     */
    public function __construct(
        /** @var string Lowest severity. */
        public string $level = 'attention',
        /** @var int Period in days. */
        public int $days = 7,
        /** @var string Kind of event. */
        public string $type = '',
        /** @var string Part of a name. */
        public string $person = '',
        /** @var int Number of one entry. */
        public int $entry = 0,
        /** @var int Who did it. */
        public int $actorid = -1,
        /** @var int Start of one hour. */
        public int $hour = 0
    ) {
        $this->level = isset(self::LEVELS[$level]) ? $level : 'attention';
        $this->days = in_array($days, self::PERIODS, true) ? $days : 7;
        $this->type = in_array($type, self::types(), true) ? $type : '';
        $this->person = \core_text::substr(trim($person), 0, 100);
        $this->find_people();
    }

    /**
     * Reads the choices from the address of the page.
     *
     * @return self
     */
    public static function from_request(): self {
        return new self(
            optional_param('level', 'attention', PARAM_ALPHA),
            optional_param('days', 7, PARAM_INT),
            optional_param('type', '', PARAM_ALPHANUMEXT),
            optional_param('person', '', PARAM_NOTAGS),
            max(0, optional_param('entry', 0, PARAM_INT)),
            max(-1, optional_param('actorid', -1, PARAM_INT)),
            max(0, optional_param('hour', 0, PARAM_INT))
        );
    }

    /**
     * The choices that differ from the default, for addresses.
     *
     * @return array
     */
    public function params(): array {
        $default = ['level' => 'attention', 'days' => 7, 'type' => '', 'person' => '', 'entry' => 0, 'actorid' => -1, 'hour' => 0];
        return array_filter(
            array_intersect_key(get_object_vars($this), $default),
            static fn(mixed $value, string $name): bool => $value !== $default[$name],
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * All kinds of events that have a name.
     *
     * @return string[]
     */
    public static function types(): array {
        $keys = array_keys(get_string_manager()->load_component_strings('local_activeguard', 'en'));
        return array_values(array_map(
            static fn(string $key): string => substr($key, 6),
            array_filter($keys, static fn(string $key): bool => str_starts_with($key, 'event_'))
        ));
    }

    /**
     * Whether repeated entries are shown as one.
     *
     * @return bool
     */
    public function is_grouped(): bool {
        return !$this->hour && !$this->entry;
    }

    /**
     * Whether the name fits too many people.
     *
     * @return bool
     */
    public function is_too_wide(): bool {
        return $this->toomany;
    }

    /**
     * The condition for the database.
     *
     * @return array condition and values
     */
    public function sql(): array {
        global $DB;
        if ($this->entry) {
            return ['seq = :entry', ['entry' => $this->entry]];
        }
        $where = ['1 = 1'];
        $params = [];
        if (self::LEVELS[$this->level] > severity::INFO) {
            // A list of values uses the index, "at least" would not.
            $where[] = 'severity IN (' . implode(', ', range(self::LEVELS[$this->level], severity::CRITICAL)) . ')';
        }
        if ($this->days && !$this->hour) {
            $where[] = 'timecreated >= :since';
            $params['since'] = \core\di::get(\core\clock::class)->time() - $this->days * DAYSECS;
        }
        if ($this->type !== '') {
            $where[] = 'eventtype = :type';
            $params['type'] = $this->type;
        }
        if ($this->actorid >= 0) {
            $where[] = 'actorid = :actorid';
            $params['actorid'] = $this->actorid;
        }
        if ($this->hour) {
            $where[] = 'timecreated >= :hourstart AND timecreated < :hourend';
            $params += ['hourstart' => $this->hour, 'hourend' => $this->hour + HOURSECS];
        }
        if ($this->people !== null) {
            [$actors, $actorparams] = $DB->get_in_or_equal($this->people, SQL_PARAMS_NAMED, 'pa', true, -1);
            [$targets, $targetparams] = $DB->get_in_or_equal($this->people, SQL_PARAMS_NAMED, 'pt', true, -1);
            $where[] = "(actorid $actors OR targetid $targets)";
            $params += $actorparams + $targetparams;
        }
        return [implode(' AND ', $where), $params];
    }

    /**
     * Looks for the people that the name fits.
     */
    private function find_people(): void {
        global $DB;
        if ($this->person === '') {
            return;
        }
        $like = $DB->sql_like($DB->sql_fullname('firstname', 'lastname'), ':name', false, false);
        $params = ['name' => '%' . $DB->sql_like_escape($this->person) . '%'];
        $ids = array_keys($DB->get_records_select_menu('user', $like, $params, '', 'id, id AS same', 0, self::MAX_PEOPLE + 1));
        $this->toomany = count($ids) > self::MAX_PEOPLE;
        $this->people = $this->toomany ? [] : $ids;
    }
}
