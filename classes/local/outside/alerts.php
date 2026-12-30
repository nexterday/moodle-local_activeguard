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

namespace local_activeguard\local\outside;

use local_activeguard\local\severity;

/**
 * Tells the people who may read the log about critical entries.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class alerts {
    /** @var int Seconds between two messages, so that an attack does not fill the mailboxes. */
    private const PAUSE = 600;

    /** @var int The most people who get a message. */
    private const PEOPLE = 20;

    /** @var int Critical entries that are counted for one message. */
    private const LIMIT = 500;

    /**
     * Sends a message, if there is something new.
     *
     * @return int number of people
     */
    public static function run(): int {
        if (!get_config('local_activeguard', 'alerts')) {
            forwarder::remember('alertseq', null);
            return 0;
        }
        $now = \core\di::get(\core\clock::class)->time();
        $isfirst = get_config('local_activeguard', 'alertseq') === false;
        if (!$isfirst && (int) get_config('local_activeguard', 'alerttime') > $now - self::PAUSE) {
            return 0;
        }
        [$rows, $last] = forwarder::next('alertseq', severity::CRITICAL, self::LIMIT);
        if ($rows || $isfirst) {
            forwarder::remember('alertseq', (string) $last);
        }
        if (!$rows) {
            return 0;
        }
        set_config('alerttime', $now, 'local_activeguard');
        $types = array_count_values(array_column($rows, 'eventtype'));
        arsort($types);
        $people = self::people();
        foreach ($people as $user) {
            self::send($user, array_slice($types, 0, 10, true), count($rows));
        }
        return count($people);
    }

    /**
     * Who gets the messages: administrators, and everybody else who may read the log.
     *
     * @return \stdClass[]
     */
    private static function people(): array {
        $people = get_admins() + get_users_by_capability(\context_system::instance(), 'local/activeguard:viewledger');
        $people = array_filter($people, static fn(\stdClass $user): bool => !$user->suspended && !$user->deleted);
        return array_slice($people, 0, self::PEOPLE, true);
    }

    /**
     * Sends one message in the language of the person.
     *
     * @param \stdClass $user
     * @param int[] $types how often, by type
     * @param int $count
     */
    private static function send(\stdClass $user, array $types, int $count): void {
        global $SITE;
        $language = force_current_language($user->lang);
        try {
            $url = new \moodle_url('/local/activeguard/ledger.php', ['level' => severity::CRITICAL]);
            $lines = [];
            foreach ($types as $type => $number) {
                $lines[] = formatter::name($type) . ": $number";
            }
            $site = format_string($SITE->shortname, true, ['context' => \context_system::instance(), 'escape' => false]);
            $text = get_string('alert_text', 'local_activeguard', $count) . "\n\n" . implode("\n", $lines);
            $message = new \core\message\message();
            $message->component = 'local_activeguard';
            $message->name = 'alert';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = get_string('alert_subject', 'local_activeguard', ['site' => $site, 'count' => $count]);
            $message->fullmessage = $text . "\n\n" . $url->out(false);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html(s($text), false, false, true) . \html_writer::link($url, s($url->out(false)));
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('ledgerpage', 'local_activeguard');
            message_send($message);
        } finally {
            force_current_language($language);
        }
    }
}
