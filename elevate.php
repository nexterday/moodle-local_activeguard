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
 * Makes the person of this session an administrator for a short time.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_activeguard\form\elevate_form;
use local_activeguard\local\control\policy;
use local_activeguard\local\identity\anchors;
use local_activeguard\local\identity\privileged;
use local_activeguard\local\identity\session_guard;
use local_activeguard\local\privilege\elevation;

require(__DIR__ . '/../../config.php');

require_login(null, false);
$context = context_system::instance();
$url = new moodle_url('/local/activeguard/elevate.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('elevatepage', 'local_activeguard'));
$PAGE->set_heading(get_string('elevatepage', 'local_activeguard'));

$userid = privileged::present_id();
$iseligible = elevation::is_eligible($userid) && !\core\session\manager::is_loggedinas();
$seesall = has_capability('local/activeguard:viewledger', $context);
if (!$iseligible && !$seesall) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('elevatepage', 'local_activeguard'));
}

if ($iseligible && optional_param('end', 0, PARAM_BOOL)) {
    require_sesskey();
    elevation::end($userid);
    redirect($url, get_string('elevate_done', 'local_activeguard'));
}

$present = $iseligible ? elevation::present($userid) : null;
$form = null;
$notice = null;
if ($iseligible && !$present) {
    if (policy::is_paused()) {
        $notice = 'bypass_on';
    } else if (!anchors::is_intact($userid)) {
        $notice = 'elevate_blocked';
    } else if (!privileged::has_just_logged_in(session_guard::FRESH)) {
        $notice = 'stop_login';
    } else {
        $form = new elevate_form($url->out(false));
        if ($data = $form->get_data()) {
            elevation::start((int) $data->minutes, $data->reason, $data->ticket, $data->password ?? '');
            redirect($url, get_string('elevate_started', 'local_activeguard'));
        }
    }
}

$page = new \local_activeguard\output\elevate_page($seesall ? null : $userid, $present, optional_param('page', 0, PARAM_INT));
echo $OUTPUT->header();
echo html_writer::tag('p', get_string($iseligible ? 'elevate_intro' : 'elevate_introreader', 'local_activeguard'));
if ($notice) {
    echo $OUTPUT->notification(get_string($notice, 'local_activeguard'), 'warning', false);
}
if ($form) {
    $form->display();
}
echo $OUTPUT->render_from_template('local_activeguard/elevate', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
