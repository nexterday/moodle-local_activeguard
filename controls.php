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
 * Switches the controls and chooses a profile.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_activeguard\local\control\policy;
use local_activeguard\local\control\registry;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_activeguard_controls');
require_capability('moodle/site:config', context_system::instance());

$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '') {
    require_sesskey();
    if ($action === 'end') {
        $refused = policy::end_lockdown();
    } else if ($action === 'save') {
        $refused = policy::change(optional_param_array('mode', [], PARAM_INT));
        set_config('profile', 'custom', 'local_activeguard');
    } else {
        $refused = policy::apply($action);
    }
    $names = array_map(static fn(string $id): string => registry::all()[$id]->name(), $refused);
    redirect(
        $PAGE->url,
        $names ? get_string('notenforced', 'local_activeguard', implode(', ', $names)) : get_string('changessaved'),
        null,
        $names ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS
    );
}

$controls = new \local_activeguard\output\controls_page();
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('controlspage', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/controls', $controls->export_for_template($OUTPUT));
echo $OUTPUT->footer();
