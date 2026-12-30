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
 * Seals the grades of a course.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_activeguard\local\control\policy;
use local_activeguard\local\grades\seals;

require(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$url = new moodle_url('/local/activeguard/seals.php', ['id' => $courseid]);
$PAGE->set_url($url);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/activeguard:sealgrades', $context);
require_capability('moodle/grade:viewall', $context);
if (policy::mode('seals') === policy::OFF) {
    throw new moodle_exception('seals_off', 'local_activeguard');
}
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('seals', 'local_activeguard') . moodle_page::TITLE_SEPARATOR . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));

if ($action !== '') {
    require_sesskey();
    core_php_time_limit::raise(300);
    // Sealing again accepts all changes, and removing hides them, so both are asked once more.
    $isrisky = $DB->record_exists(seals::TABLE, ['courseid' => $course->id]) && in_array($action, ['seal', 'remove'], true);
    if ($isrisky && !optional_param('confirm', 0, PARAM_BOOL)) {
        $params = ['action' => $action, 'confirm' => 1, 'sesskey' => sesskey()];
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('seals_confirm' . $action, 'local_activeguard'),
            new single_button(new moodle_url($url, $params), get_string('continue')),
            $url
        );
        echo $OUTPUT->footer();
        exit;
    }
    $message = match ($action) {
        'seal' => get_string('seals_done', 'local_activeguard', seals::seal((int) $course->id, (int) $USER->id)),
        'check' => get_string('seals_checked', 'local_activeguard', seals::check((int) $course->id)),
        default => get_string('changessaved'),
    };
    if ($action === 'remove') {
        seals::remove((int) $course->id, (int) $USER->id);
    }
    redirect($url, $message);
}

$page = new \local_activeguard\output\seals_page($url, (int) $course->id, optional_param('page', 0, PARAM_INT));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('seals', 'local_activeguard'));
echo $OUTPUT->render_from_template('local_activeguard/seals', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
