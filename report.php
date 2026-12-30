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
 * Report of a period, for people who examine how the site is protected.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_activeguard\output\report_page;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_activeguard_report');
require_capability('local/activeguard:viewledger', context_system::instance());
require_capability('local/activeguard:viewhealth', context_system::instance());

$days = optional_param('days', 90, PARAM_INT);
$page = new report_page(in_array($days, report_page::PERIODS, true) ? $days : 90);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reportpage', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/report', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
