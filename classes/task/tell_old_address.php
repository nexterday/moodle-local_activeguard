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

namespace local_activeguard\task;

/**
 * Tells the former address of an account that the address was changed.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tell_old_address extends \core\task\adhoc_task {
    /**
     * Runs the task.
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        $user = \core_user::get_user($data->userid);
        if (!$user || $user->deleted) {
            return;
        }
        $user->email = $data->email;
        $site = format_string(get_site()->fullname, true, ['escape' => false, 'context' => \context_system::instance()]);
        $old = force_current_language($user->lang);
        email_to_user(
            $user,
            \core_user::get_noreply_user(),
            get_string('mail_address_subject', 'local_activeguard', $site),
            get_string('mail_address_body', 'local_activeguard', ['site' => $site, 'url' => (new \moodle_url('/'))->out(false)])
        );
        force_current_language($old);
    }
}
