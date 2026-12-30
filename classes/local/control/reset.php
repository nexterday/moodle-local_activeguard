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

namespace local_activeguard\local\control;

use local_activeguard\local\dashboard;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * The way back when a control has locked people out. Only the command line uses it.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reset {
    /**
     * Takes away the power of all controls.
     *
     * @param bool $off switch them off instead of letting them observe
     */
    public static function run(bool $off): void {
        foreach (array_keys(registry::all()) as $id) {
            set_config('mode_' . $id, $off ? policy::OFF : policy::OBSERVE, 'local_activeguard');
        }
        set_config('profile', $off ? 'custom' : 'observe', 'local_activeguard');
        unset_config('beforelockdown', 'local_activeguard');
        dashboard::refresh();
        recorder::write('controls_reset', severity::CRITICAL, ['mode' => $off ? policy::OFF : policy::OBSERVE]);
    }
}
