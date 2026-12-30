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

namespace local_activeguard\local\dataloss;

use local_activeguard\local\control\policy;
use local_activeguard\local\edge\counter;
use local_activeguard\local\edge\stop;
use local_activeguard\local\identity\privileged;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\server_config;
use local_activeguard\local\severity;

/**
 * Adds up how many people somebody takes out of the site in lists, and stops at a limit.
 *
 * It knows the exports of Moodle itself. Other plugins and copying from pages are not seen.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_meter {
    /** @var int Seconds that are looked at together. */
    public const WINDOW = 900;

    /** @var int People that a report counts whose size is not known before. */
    private const UNKNOWN = 100;

    /** @var string[] Functions of web services that return the people of a course. The first parameter is the course. */
    private const SERVICES = ['core_enrol_get_enrolled_users', 'gradereport_user_get_grade_items'];

    /** @var int The limit, if the setting has no valid value. */
    private const LIMIT = 2000;

    /**
     * Looks whether this request is an export.
     */
    public static function run(): void {
        global $SCRIPT;
        if (server_config::is_command() || policy::mode('exports') === policy::OFF || !privileged::present_id()) {
            return;
        }
        $people = self::count_people((string) $SCRIPT);
        if ($people) {
            self::add($people, privileged::present_id());
        }
    }

    /**
     * Looks whether a call of a web service returns the people of a course.
     *
     * @param string $function
     * @param array $params in the order of the function
     */
    public static function check_service(string $function, array $params): void {
        global $USER;
        if (policy::mode('exports') === policy::OFF || !in_array($function, self::SERVICES, true)) {
            return;
        }
        // The second parameter of the grade report is a single person.
        $single = $function === 'gradereport_user_get_grade_items' && !empty($params[1]);
        $people = $single ? 0 : self::count_course((int) ($params[0] ?? 0));
        if ($function === 'core_enrol_get_enrolled_users') {
            // The Moodle App asks for the participants in small parts.
            $size = (int) (array_column((array) ($params[1] ?? []), 'value', 'name')['limitnumber'] ?? 0);
            $people = $size > 0 ? min($people, $size) : $people;
        }
        if ($people) {
            self::add($people, (int) $USER->id);
        }
    }

    /**
     * Adds an export.
     *
     * @param int $people
     * @param int $userid
     */
    public static function add(int $people, int $userid): void {
        $mode = policy::mode('exports');
        [$sum, $wait] = counter::add("export/$userid", self::WINDOW, $people);
        recorder::write('people_exported', severity::INFO, ['people' => $people], $userid);
        $limit = (int) get_config('local_activeguard', 'exportlimit') ?: self::LIMIT;
        if ($sum <= $limit || self::is_exempt($userid)) {
            return;
        }
        recorder::write_once((string) $userid, self::WINDOW, 'export_limit', severity::CRITICAL, [
            'mode' => $mode, 'people' => $sum,
        ], $userid);
        if ($mode === policy::ENFORCE) {
            stop::request(get_string('stop_export', 'local_activeguard', (int) ceil($wait / MINSECS)), 429, $wait);
        }
    }

    /**
     * Whether a person has a role for the whole site that exports large lists as a duty.
     *
     * @param int $userid
     * @return bool
     */
    private static function is_exempt(int $userid): bool {
        global $DB;
        $roles = array_filter(explode(',', (string) get_config('local_activeguard', 'exportexempt')));
        if (!$roles) {
            return false;
        }
        [$insql, $params] = $DB->get_in_or_equal($roles);
        return $DB->record_exists_select(
            'role_assignments',
            "roleid $insql AND userid = ? AND contextid = ?",
            [...$params, $userid, \context_system::instance()->id]
        );
    }

    /**
     * How many people the present request takes out.
     *
     * @param string $script
     * @return int 0 if it is no export
     */
    private static function count_people(string $script): int {
        global $SESSION;
        $isdownload = static fn(string $name): bool => optional_param($name, '', PARAM_ALPHANUMEXT) !== '';
        if (preg_match('#^/grade/export/\w+/export\.php$#', $script)) {
            return self::count_course(optional_param('id', 0, PARAM_INT));
        }
        return match ($script) {
            '/admin/user/user_bulk_download.php' => $isdownload('dataformat') ? count($SESSION->bulk_users ?? []) : 0,
            '/user/action_redir.php' => self::count_participants(),
            '/report/completion/index.php', '/report/progress/index.php' => $isdownload('format') || $isdownload('dataformat')
                ? self::count_course(optional_param('course', 0, PARAM_INT)) : 0,
            '/mod/quiz/report.php' => $isdownload('download') ? self::count_quiz() : 0,
            '/mod/assign/view.php' => optional_param('action', '', PARAM_ALPHA) === 'downloadall'
                ? self::count_module(optional_param('id', 0, PARAM_INT)) : 0,
            '/reportbuilder/view.php', '/report/log/index.php' => $isdownload('download') ? self::UNKNOWN : 0,
            default => 0,
        };
    }

    /**
     * People chosen in the list of participants, if they are downloaded.
     *
     * @return int
     */
    private static function count_participants(): int {
        $action = optional_param('formaction', '', PARAM_LOCALURL);
        if (!str_contains(urldecode($action), 'download_participants')) {
            return 0;
        }
        return count(preg_grep('/^user\d+$/', array_keys($_POST)))
            ?: count(optional_param_array('userid', [], PARAM_INT));
    }

    /**
     * People in the course of a quiz. Its report can be opened with the number of the quiz or of the activity.
     *
     * @return int
     */
    private static function count_quiz(): int {
        global $DB;
        $quizid = optional_param('q', 0, PARAM_INT);
        return $quizid ? self::count_course((int) $DB->get_field('quiz', 'course', ['id' => $quizid]))
            : self::count_module(optional_param('id', 0, PARAM_INT));
    }

    /**
     * People in the course of an activity.
     *
     * @param int $cmid
     * @return int
     */
    private static function count_module(int $cmid): int {
        global $DB;
        return self::count_course((int) $DB->get_field('course_modules', 'course', ['id' => $cmid]));
    }

    /**
     * People in a course.
     *
     * @param int $courseid
     * @return int
     */
    private static function count_course(int $courseid): int {
        $context = $courseid ? \context_course::instance($courseid, IGNORE_MISSING) : null;
        return $context ? count_enrolled_users($context) : 0;
    }
}
