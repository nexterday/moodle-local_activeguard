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
use local_activeguard\local\edge\stop;
use local_activeguard\local\findings;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Looks at the code of plugins: in a package before Moodle installs it, and once a day in those that are installed.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plugin_scanner {
    /** @var int The most code of a package that is looked at. */
    private const MAX_ALL = 300000000;

    /**
     * On the page that installs an uploaded package, looks at the package first.
     */
    public static function run(): void {
        global $SCRIPT;
        $mode = policy::mode('uploads');
        if ($mode === policy::OFF || $SCRIPT !== '/admin/tool/installaddon/index.php' || !is_siteadmin()) {
            return;
        }
        $folder = optional_param('installzipstorage', '', PARAM_FILE);
        $path = $folder === '' ? '' : make_temp_directory('tool_installaddon') . "/$folder/plugin.zip";
        if ($path === '' || !is_file($path)) {
            return;
        }
        $found = self::scan_package($path);
        if (!$found) {
            return;
        }
        $component = optional_param('installzipcomponent', '', PARAM_COMPONENT);
        [$file, $rule] = $found[0];
        recorder::write('plugin_refused', severity::CRITICAL, [
            'mode' => $mode, 'component' => $component, 'place' => \core_text::substr($file, 0, 200), 'rule' => $rule,
        ]);
        if ($mode === policy::ENFORCE) {
            stop::request(get_string('stop_uploads', 'local_activeguard', [
                'file' => $file, 'rule' => get_string('rule_' . $rule, 'local_activeguard'),
            ]));
        }
    }

    /**
     * Looks at all files of a package.
     *
     * @param string $path
     * @return string[][] each with file and rule
     */
    public static function scan_package(string $path): array {
        $archive = new \ZipArchive();
        if ($archive->open($path, \ZipArchive::RDONLY) !== true) {
            return [];
        }
        $found = [];
        $all = 0;
        for ($i = 0; $i < $archive->numFiles && $all < self::MAX_ALL; $i++) {
            $entry = $archive->statIndex($i);
            if (!$entry || !code_patterns::is_relevant($entry['name'])) {
                continue;
            }
            if ($entry['size'] > code_patterns::MAX_FILE) {
                $found[] = [$entry['name'], 'largefile'];
                continue;
            }
            $all += $entry['size'];
            foreach (code_patterns::find($entry['name'], (string) $archive->getFromIndex($i)) as $rule) {
                $found[] = [$entry['name'], $rule];
            }
        }
        if ($i < $archive->numFiles) {
            $found[] = [basename($path), 'largefile'];
        }
        $archive->close();
        return $found;
    }

    /**
     * Looks at the code of all plugins that do not belong to Moodle.
     *
     * @return int number of places
     */
    public static function scan_installed(): int {
        $start = \core\di::get(\core\clock::class)->time();
        $count = 0;
        foreach (\core_plugin_manager::instance()->get_plugins() as $plugins) {
            foreach ($plugins as $plugin) {
                if (!$plugin->is_standard() && $plugin->rootdir && is_dir($plugin->rootdir)) {
                    $count += self::scan_folder($plugin->rootdir, $plugin->component);
                }
            }
        }
        findings::sweep('plugins', $start);
        return $count;
    }

    /**
     * Looks at the code in a folder.
     *
     * @param string $folder
     * @param string $component
     * @return int number of places
     */
    public static function scan_folder(string $folder, string $component): int {
        $count = 0;
        $filter = static fn(\SplFileInfo $file): bool => !$file->isLink()
            && !in_array($file->getFilename(), ['.git', 'node_modules'], true);
        $files = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS),
                $filter
            ),
            \RecursiveIteratorIterator::LEAVES_ONLY,
            \RecursiveIteratorIterator::CATCH_GET_CHILD
        );
        foreach ($files as $file) {
            if (!$file->isReadable() || $file->getSize() > code_patterns::MAX_FILE) {
                continue;
            }
            $name = $file->getPathname();
            if (!code_patterns::is_relevant($name)) {
                continue;
            }
            foreach (code_patterns::find($name, (string) file_get_contents($name)) as $rule) {
                $place = "$component/" . ltrim(substr($name, strlen($folder)), '/\\');
                findings::add('plugins', $rule, $place, 0, '', severity::CRITICAL);
                $count++;
            }
        }
        return $count;
    }
}
