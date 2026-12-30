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
 * The dashboard: shows in plain words how well the site is protected.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_activeguard_health');
require_capability('local/activeguard:viewhealth', context_system::instance());

if (optional_param('refresh', 0, PARAM_BOOL)) {
    require_sesskey();
    \local_activeguard\local\dashboard::refresh();
    redirect($PAGE->url);
}

$health = new \local_activeguard\output\health_page();
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('healthpage', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/health', $health->export_for_template($OUTPUT));
echo $OUTPUT->footer();
