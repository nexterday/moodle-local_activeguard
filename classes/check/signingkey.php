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

namespace local_activeguard\check;

use core\check\check;
use core\check\result;
use local_activeguard\local\ledger\keyring;
use local_activeguard\local\server_config;

/**
 * Where is the key that signs the security log?
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signingkey extends check {
    /**
     * Runs the check.
     *
     * @return result
     */
    public function get_result(): result {
        if (server_config::has_unusable_key()) {
            return new result(result::ERROR, get_string('signingkey_short', 'local_activeguard', server_config::MIN_KEY_LENGTH));
        }
        if (server_config::key() === null) {
            try {
                keyring::current();
            } catch (\moodle_exception $e) {
                return new result(result::CRITICAL, get_string('signingkey_unreadable', 'local_activeguard'));
            }
            return new result(result::INFO, get_string('signingkey_stored', 'local_activeguard'));
        }
        return new result(result::OK, get_string('signingkey_ok', 'local_activeguard'));
    }
}
