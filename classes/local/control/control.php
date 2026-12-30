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

/**
 * One thing that Active Guard can watch or stop.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class control {
    /**
     * Describes a control. Its texts are control_<id> and control_<id>_desc.
     *
     * @param string $id
     * @param string $area
     * @param int[] $profiles mode in the profiles balanced, strict and lockdown
     * @param \Closure|null $obstacle returns why the control cannot stop anything now, or null
     * @param bool $canact whether it can act at all
     */
    public function __construct(
        /** @var string Short name. */
        public readonly string $id,
        /** @var string Part of the page where it stands. */
        public readonly string $area,
        /** @var int[] Mode in each profile. */
        private readonly array $profiles,
        /** @var \Closure|null Returns why the control cannot stop anything now. */
        private readonly ?\Closure $obstacle = null,
        /** @var bool Whether it can act at all. Scanners only report. */
        public readonly bool $canact = true
    ) {
    }

    /**
     * Mode in a profile.
     *
     * @param string $profile
     * @return int
     */
    public function mode_in(string $profile): int {
        $place = array_search($profile, ['balanced', 'strict', 'lockdown'], true);
        return $place === false ? policy::OBSERVE : $this->profiles[$place];
    }

    /**
     * Why the control cannot be switched to "enforce" now, for example because a line in config.php is missing.
     *
     * @return string|null
     */
    public function obstacle(): ?string {
        return $this->obstacle ? ($this->obstacle)() : null;
    }

    /**
     * Name of the control.
     *
     * @return string
     */
    public function name(): string {
        return get_string('control_' . $this->id, 'local_activeguard');
    }

    /**
     * What the control does.
     *
     * @return string
     */
    public function description(): string {
        return get_string('control_' . $this->id . '_desc', 'local_activeguard');
    }
}
