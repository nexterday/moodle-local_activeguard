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

namespace local_activeguard\local\content;

use local_activeguard\local\findings;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\portions;
use local_activeguard\local\severity;

/**
 * Looks for keys and passwords in the texts of courses.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secret_scanner {
    /** @var int The most findings of one text. */
    private const MAX_ROW = 10;

    /** @var string[][] Columns with texts of people, by table. */
    public const TABLES = [
        'course' => ['summary'],
        'course_sections' => ['summary'],
        'assign' => ['intro', 'activity'],
        'book' => ['intro'],
        'book_chapters' => ['content'],
        'comments' => ['content'],
        'folder' => ['intro'],
        'forum' => ['intro'],
        'forum_posts' => ['message'],
        'glossary_entries' => ['definition'],
        'label' => ['intro'],
        'lesson_pages' => ['contents'],
        'page' => ['intro', 'content'],
        'question' => ['questiontext', 'generalfeedback'],
        'quiz' => ['intro'],
        'resource' => ['intro'],
        'url' => ['intro', 'externalurl'],
        'wiki_pages' => ['cachedcontent'],
        'workshop' => ['intro', 'instructauthors', 'instructreviewers'],
    ];

    /** @var string[][] Tables whose rows belong to a row of another table, with the column that names it. */
    private const PARENTS = [
        'book_chapters' => ['book', 'bookid'],
        'course_sections' => ['course', 'course'],
        'glossary_entries' => ['glossary', 'glossaryid'],
        'lesson_pages' => ['lesson', 'lessonid'],
    ];

    /**
     * Looks at some rows of a table.
     *
     * @param string $table
     * @param array $conditions
     * @return int number of secrets
     */
    public static function scan(string $table, array $conditions): int {
        global $DB;
        if (!isset(self::TABLES[$table]) || !$DB->get_manager()->table_exists($table)) {
            return 0;
        }
        $count = 0;
        $start = \core\di::get(\core\clock::class)->time();
        $where = implode(' AND ', array_map(static fn(string $column): string => "$column = ?", array_keys($conditions)));
        $fields = 'id, ' . implode(', ', self::TABLES[$table]);
        $rows = portions::read($table, $where, array_values($conditions), 200, 'id', $fields);
        foreach ($rows as $row) {
            $found = self::scan_row($table, $row);
            $count += $found;
            if (!$found && $conditions) {
                findings::sweep('secrets', $start + 1, "$table/$row->id/");
            }
        }
        return $count;
    }

    /**
     * Looks at one row.
     *
     * @param string $table
     * @param \stdClass $row
     * @return int number of secrets
     */
    private static function scan_row(string $table, \stdClass $row): int {
        $count = 0;
        foreach (self::TABLES[$table] as $column) {
            $all = secret_patterns::find((string) $row->$column);
            if (count($all) > self::MAX_ROW) {
                // Else a text full of invented keys would fill the list and the log.
                $all = array_slice($all, 0, self::MAX_ROW);
                $all[] = ['toomany', ''];
            }
            foreach ($all as [$rule, $secret]) {
                findings::add('secrets', $rule, "$table/$row->id/$column", self::find_context($table, (int) $row->id), $secret);
                $count++;
            }
        }
        return $count;
    }

    /**
     * Finds the page where a text is shown.
     *
     * @param string $table
     * @param int $id
     * @return int id of the context, 0 if it is not known
     */
    private static function find_context(string $table, int $id): int {
        global $DB;
        if ($table === 'forum_posts') {
            $id = (int) $DB->get_field_sql(
                'SELECT d.forum FROM {forum_discussions} d JOIN {forum_posts} p ON p.discussion = d.id WHERE p.id = ?',
                [$id]
            );
            $table = 'forum';
        } else if (isset(self::PARENTS[$table])) {
            [$parent, $column] = self::PARENTS[$table];
            $id = (int) $DB->get_field($table, $column, ['id' => $id]);
            $table = $parent;
        }
        if ($table === 'course') {
            return (int) (\context_course::instance($id, IGNORE_MISSING)->id ?? 0);
        }
        $isactivity = \core_component::get_component_directory('mod_' . $table) !== null;
        $module = $isactivity ? get_coursemodule_from_instance($table, $id) : null;
        return $module ? (int) (\context_module::instance($module->id, IGNORE_MISSING)->id ?? 0) : 0;
    }

    /**
     * Splits a place into its parts.
     *
     * @param string $place
     * @return array|null table, id and column, null if it is no place in a text
     */
    private static function parse(string $place): ?array {
        $parts = explode('/', $place);
        $isknown = count($parts) === 3 && in_array($parts[2], self::TABLES[$parts[0]] ?? [], true);
        return $isknown ? [$parts[0], (int) $parts[1], $parts[2]] : null;
    }

    /**
     * What is at a place now, with the secrets hidden.
     *
     * @param string $place
     * @return string[] masked secrets, empty if there are none any more
     */
    public static function preview(string $place): array {
        global $DB;
        $parts = self::parse($place);
        $text = $parts ? $DB->get_field($parts[0], $parts[2], ['id' => $parts[1]]) : '';
        return array_map(
            static fn(array $found): string => secret_patterns::mask($found[1]),
            secret_patterns::find((string) $text)
        );
    }

    /**
     * Takes all secrets out of the text at a place. The text around them stays.
     *
     * @param string $place
     */
    public static function redact(string $place): void {
        global $CFG, $DB, $USER;
        $parts = self::parse($place);
        if (!$parts) {
            throw new \moodle_exception('invalidformdata', 'error');
        }
        [$table, $id, $column] = $parts;
        $text = (string) $DB->get_field($table, $column, ['id' => $id], MUST_EXIST);
        $new = secret_patterns::redact($text, '[' . get_string('redacted', 'local_activeguard') . ']');
        if ($new !== $text) {
            $DB->set_field($table, $column, $new, ['id' => $id]);
            recorder::write('secret_removed', severity::WARNING, ['place' => $place], (int) $USER->id);
        }
        $DB->set_field(findings::TABLE, 'state', findings::GONE, ['scanner' => 'secrets', 'place' => $place]);
        // Texts of courses and questions are kept in caches.
        if ($table === 'question') {
            \question_bank::notify_question_edited($id);
        } else {
            require_once($CFG->dirroot . '/course/lib.php');
            $course = match (true) {
                $table === 'course' => $id,
                $DB->get_manager()->field_exists($table, 'course') => (int) $DB->get_field($table, 'course', ['id' => $id]),
                default => 0,
            };
            if ($course) {
                rebuild_course_cache($course, true);
            }
        }
    }
}
