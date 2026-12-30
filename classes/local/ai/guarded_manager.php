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

namespace local_activeguard\local\ai;

use core_ai\aiactions\base;
use core_ai\aiactions\responses\response_base;

/**
 * The AI manager of Moodle with a look at each text before it leaves the site.
 *
 * Moodle has no hook at this place, so this class takes the place of the manager in the container. Code that creates the
 * manager itself, or talks to a provider directly, is not seen.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class guarded_manager extends \core_ai\manager {
    /**
     * Looks at the text, then lets Moodle do the rest.
     *
     * @param base $action
     * @return response_base
     */
    public function process_action(base $action): response_base {
        $reason = prompt_guard::check($action);
        if ($reason === null) {
            return parent::process_action($action);
        }
        $class = 'core_ai\\aiactions\\responses\\response_' . $action::get_basename();
        $details = ['success' => false, 'errorcode' => 403, 'errormessage' => $reason];
        // Since Moodle 5.0 an error has a name too.
        $names = array_column((new \ReflectionMethod($class, '__construct'))->getParameters(), 'name');
        if (in_array('error', $names, true)) {
            $details['error'] = get_string('stop_ai', 'local_activeguard');
        }
        return new $class(...$details);
    }
}
