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

namespace local_activeguard\local\server;

use local_activeguard\local\control\policy;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Records commands that somebody runs on the server.
 *
 * Only commands that load Moodle are seen. The values of the options are left out, because they can be passwords.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class commands {
    /** @var string[] Commands that run all the time. */
    private const ROUTINE = ['cron.php', 'adhoc_task.php', 'scheduled_task.php', 'antivirus.php', 'isinstalled.php', 'checks.php'];

    /** @var string[] Commands that change who can get in, or what runs. */
    private const RISKY = ['reset_password.php', 'cfg.php', 'uninstall_plugins.php', 'reset_guard.php', 'restart_ledger.php'];

    /**
     * Records the command of this process.
     */
    public static function run(): void {
        $istest = PHPUNIT_TEST || defined('BEHAT_UTIL') || defined('BEHAT_TEST');
        if (!CLI_SCRIPT || $istest || policy::mode('commands') === policy::OFF) {
            return;
        }
        $arguments = $_SERVER['argv'] ?? [];
        // Moodle has changed the folder by now, so a relative path no longer leads to the script.
        $first = get_included_files()[0] ?? '';
        if ($arguments && basename($first) === basename((string) $arguments[0])) {
            $arguments[0] = $first;
        }
        self::record($arguments);
    }

    /**
     * Records a command.
     *
     * @param string[] $arguments the first one is the script
     * @return bool whether it was recorded
     */
    public static function record(array $arguments): bool {
        global $CFG;
        $script = (string) array_shift($arguments);
        $name = basename($script);
        if ($name === '' || in_array($name, self::ROUTINE, true)) {
            return false;
        }
        $path = realpath($script) ?: $script;
        $root = realpath($CFG->root ?? $CFG->dirroot) . DIRECTORY_SEPARATOR;
        $path = str_starts_with($path, $root) ? substr($path, strlen($root)) : $name;
        $options = [];
        foreach ($arguments as $argument) {
            if (str_starts_with((string) $argument, '-')) {
                $options[] = clean_param(explode('=', $argument, 2)[0], PARAM_ALPHANUMEXT);
            }
        }
        $account = function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? '') : get_current_user();
        return recorder::write_once("$path/$account", MINSECS, 'command', self::severity($name), [
            'place' => \core_text::substr($path, 0, 200),
            'options' => \core_text::substr(implode(' ', $options), 0, 200),
            'account' => $account,
        ]);
    }

    /**
     * How urgent a command is.
     *
     * @param string $name
     * @return int
     */
    private static function severity(string $name): int {
        return in_array($name, self::RISKY, true) ? severity::WARNING : severity::INFO;
    }
}
