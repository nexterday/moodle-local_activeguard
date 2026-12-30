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
 * What the scanners have found.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_activeguard\local\content\secret_scanner;
use local_activeguard\local\findings;
use local_activeguard\local\server\data_scanner;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_activeguard_findings');
require_capability('moodle/site:config', context_system::instance());

$scanner = optional_param('scanner', '', PARAM_ALPHA);
$state = optional_param('state', findings::OPEN, PARAM_INT);
$url = new moodle_url('/local/activeguard/findings.php', ['scanner' => $scanner, 'state' => $state]);
$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

if ($action !== '' && $id) {
    require_sesskey();
    if ($action === 'move') {
        $row = $DB->get_record(findings::TABLE, ['id' => $id, 'scanner' => 'files'], '*', MUST_EXIST);
        $ismoved = data_scanner::quarantine($row->place);
        redirect($url, get_string($ismoved ? 'file_moved' : 'file_notmoved', 'local_activeguard'));
    }
    if ($action !== 'redact') {
        findings::set_state($id, $action === 'accept' ? findings::ACCEPTED : findings::OPEN);
        redirect($url, get_string('changessaved'));
    }
    $row = $DB->get_record(findings::TABLE, ['id' => $id, 'scanner' => 'secrets'], '*', MUST_EXIST);
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        secret_scanner::redact($row->place);
        redirect($url, get_string('changessaved'));
    }
    $secrets = secret_scanner::preview($row->place);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string($secrets ? 'redact_confirm' : 'redact_gone', 'local_activeguard', [
            'place' => s($row->place), 'secrets' => s(implode(', ', $secrets)),
        ]),
        new single_button(
            new moodle_url($url, ['action' => 'redact', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
            get_string('redact', 'local_activeguard')
        ),
        $url
    );
    echo $OUTPUT->footer();
    exit;
}

$page = new \local_activeguard\output\findings_page($url, $scanner, $state, optional_param('page', 0, PARAM_INT));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('findingspage', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/findings', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
