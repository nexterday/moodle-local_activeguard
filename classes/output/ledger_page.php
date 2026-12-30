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

namespace local_activeguard\output;

use local_activeguard\local\ledger\ledger;
use local_activeguard\local\severity;

/**
 * Data for the page with the security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ledger_page implements \renderable, \templatable {
    /** @var int Entries on one page. */
    private const PERPAGE = 50;

    /** @var string[] Style of the label of each severity. */
    private const LEVELS = [
        severity::INFO => 'info',
        severity::WARNING => 'look',
        severity::CRITICAL => 'act',
    ];

    /** @var string[] Full names by user id. */
    private array $names = [];

    /** @var string[] Short names of roles by id. */
    private array $roles = [];

    /**
     * Prepares the page.
     *
     * @param int $severity only entries of this severity, -1 for all
     * @param int $page
     */
    public function __construct(
        /** @var int Only entries of this severity, -1 for all. */
        private int $severity,
        /** @var int Number of the page. */
        private int $page
    ) {
    }

    /**
     * Collects what the template needs.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $DB;
        $options = severity::options();
        $filter = isset($options[$this->severity]) ? ['severity' => $this->severity] : [];
        $total = $DB->count_records(ledger::TABLE, $filter);
        $rows = $DB->get_records(ledger::TABLE, $filter, 'id DESC', '*', $this->page * self::PERPAGE, self::PERPAGE);
        $this->load_names($rows);

        $url = new \moodle_url('/local/activeguard/ledger.php', $filter);
        $select = new \single_select(
            new \moodle_url('/local/activeguard/ledger.php'),
            'severity',
            [-1 => get_string('all')] + $options,
            $filter['severity'] ?? -1,
            null
        );
        $select->set_label(get_string('severity', 'local_activeguard'));
        return [
            'filter' => $output->render($select),
            'paging' => $output->render(new \paging_bar($total, $this->page, self::PERPAGE, $url)),
            'hasrows' => (bool) $rows,
            'rows' => array_values(array_map(fn(\stdClass $row): array => $this->export_row($row), $rows)),
        ];
    }

    /**
     * Prepares one entry.
     *
     * @param \stdClass $row
     * @return array
     */
    private function export_row(\stdClass $row): array {
        return [
            'seq' => $row->seq,
            'time' => userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            'severity' => severity::options()[$row->severity],
            'level' => self::LEVELS[$row->severity],
            'event' => get_string('event_' . $row->eventtype, 'local_activeguard'),
            'details' => $row->erased ? get_string('erased', 'local_activeguard') : $this->details($row),
            'actor' => $row->actorid ? $this->name((int) $row->actorid) : get_string('system', 'local_activeguard'),
            'target' => $row->targetid ? $this->name((int) $row->targetid) : '',
        ];
    }

    /**
     * Describes in a few words what happened.
     *
     * @param \stdClass $row
     * @return string plain text
     */
    private function details(\stdClass $row): string {
        $data = json_decode((string) $row->payloadjson, true) ?: [];
        return match ($row->eventtype) {
            'setting_changed' => ($data['plugin'] ?? '') . ' / ' . ($data['name'] ?? ''),
            'role_assigned', 'role_unassigned' => $this->roles[$data['roleid'] ?? 0] ?? '',
            'entries_erased' => get_string('entries', 'local_activeguard', count($data['seqs'] ?? [])),
            'entries_pruned' => get_string('upto', 'local_activeguard', $data['upto'] ?? 0),
            default => '',
        };
    }

    /**
     * Loads all names with one query each.
     *
     * @param \stdClass[] $rows
     */
    private function load_names(array $rows): void {
        global $DB;
        $ids = [];
        foreach ($rows as $row) {
            array_push($ids, (int) $row->actorid, (int) $row->targetid);
        }
        $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
        foreach ($DB->get_records_list('user', 'id', array_unique(array_filter($ids)), '', $fields) as $user) {
            $this->names[(int) $user->id] = fullname($user);
        }
        $this->roles = $DB->get_records_menu('role', null, '', 'id, shortname');
    }

    /**
     * Name of a person as plain text.
     *
     * @param int $userid
     * @return string
     */
    private function name(int $userid): string {
        return $this->names[$userid] ?? get_string('unknownuser', 'local_activeguard', $userid);
    }
}
