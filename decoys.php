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

/**
 * Creates and deletes decoys.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_activeguard\form\decoys_form;
use local_activeguard\local\dataloss\decoys;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_activeguard_decoys');
require_capability('moodle/site:config', context_system::instance());

$delete = optional_param('delete', 0, PARAM_INT);
if ($delete) {
    require_sesskey();
    decoys::delete($delete);
    redirect($PAGE->url, get_string('changessaved'));
}
$form = new decoys_form($PAGE->url->out(false));
if ($data = $form->get_data()) {
    foreach (decoys_form::split($data->names) as [$firstname, $lastname]) {
        decoys::create($firstname, $lastname);
    }
    redirect($PAGE->url, get_string('changessaved'));
}

$fields = \core_user\fields::for_name()->get_sql('u')->selects;
$rows = $DB->get_records_sql(
    "SELECT d.id, d.userid, d.triggered, d.timetriggered $fields
       FROM {" . decoys::TABLE . "} d
       JOIN {user} u ON u.id = d.userid
   ORDER BY d.timetriggered DESC, d.id",
    [],
    0,
    100
);
$log = new moodle_url('/local/activeguard/ledger.php', ['type' => 'decoy_touched', 'days' => 0, 'level' => 'all']);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('decoyspage', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/decoys', [
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'logurl' => $log->out(false),
    'hasrows' => (bool) $rows,
    'rows' => array_values(array_map(static fn(stdClass $row): array => [
        'id' => $row->userid,
        'name' => fullname($row),
        'state' => $row->triggered ? get_string('decoys_last', 'local_activeguard', [
            'count' => $row->triggered,
            'time' => userdate($row->timetriggered, get_string('strftimedatetimeshort', 'langconfig')),
        ]) : get_string('decoys_never', 'local_activeguard'),
    ], $rows)),
]);
$form->display();
echo $OUTPUT->footer();
