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

namespace local_activeguard\local\identity;

use local_activeguard\local\ledger\recorder;
use local_activeguard\local\outside\forwarder;
use local_activeguard\local\severity;

/**
 * Records new tokens for web services.
 *
 * Moodle has an event only for the tokens of its app, not for those that an administrator creates on the page with the tokens.
 * Reading the table also finds a token that somebody has written into the database.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class token_watch {
    /** @var string Setting with the number of the last token that was looked at. */
    private const LAST = 'lasttoken';

    /** @var int The most tokens of one run. At the start of a term, thousands of people get one for the Moodle App. */
    private const BATCH = 5000;

    /**
     * Looks at the tokens that are new since the last run.
     *
     * Tokens that people without many rights create for themselves are left out, such as those of the Moodle App.
     *
     * @return int number of entries
     */
    public static function run(): int {
        global $DB;
        $last = get_config('local_activeguard', self::LAST);
        if ($last === false) {
            forwarder::remember(self::LAST, (string) (int) $DB->get_field('external_tokens', 'MAX(id)', []));
            return 0;
        }
        $count = 0;
        $fields = 'id, userid, creatorid, externalserviceid';
        $tokens = $DB->get_records_select('external_tokens', 'id > ?', [(int) $last], 'id', $fields, 0, self::BATCH);
        $app = $tokens ? (int) $DB->get_field('external_services', 'id', ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE]) : 0;
        foreach ($tokens as $token) {
            $isown = (int) $token->creatorid === (int) $token->userid;
            if (!$isown || (int) $token->externalserviceid !== $app && privileged::is_one((int) $token->userid)) {
                $details = ['tokenid' => (int) $token->id];
                recorder::write('token_created', severity::WARNING, $details, (int) $token->creatorid, (int) $token->userid);
                $count++;
            }
            $last = $token->id;
        }
        forwarder::remember(self::LAST, (string) $last);
        return $count;
    }
}
