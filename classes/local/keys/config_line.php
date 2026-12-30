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

namespace local_activeguard\local\keys;

/**
 * The key stands in config.php.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config_line implements key_source {
    /**
     * Takes the value of the line.
     *
     * @param mixed $value
     */
    public function __construct(
        /** @var mixed Value of the line, null without it. */
        private readonly mixed $value
    ) {
    }

    /**
     * Whether config.php has the line.
     *
     * @return bool
     */
    public function is_set(): bool {
        return $this->value !== null;
    }

    /**
     * Reads the key.
     *
     * @return string|null
     */
    public function read(): ?string {
        return is_string($this->value) ? $this->value : null;
    }
}
