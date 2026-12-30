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
 * Shows the security log.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$filter = \local_activeguard\local\ledger\filter::from_request();
$before = max(0, optional_param('before', 0, PARAM_INT));

admin_externalpage_setup('local_activeguard_ledger', '', $filter->params());
require_capability('local/activeguard:viewledger', context_system::instance());

$ledger = new \local_activeguard\output\ledger_page($filter, $before);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('ledgerpage', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/ledger', $ledger->export_for_template($OUTPUT));
echo $OUTPUT->footer();
