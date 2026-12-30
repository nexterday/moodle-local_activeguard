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

use local_activeguard\local\ledger\archive;
use local_activeguard\local\ledger\keyring;
use local_activeguard\local\ledger\ledger;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Writes a part of the log into a file, with a second file that proves that nobody has changed it.
 *
 * The proof needs the key of this site. Somebody without it can compare the plain checksum only.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signed_file {
    /**
     * Writes the entries of a period.
     *
     * @param string $file full path outside of the web folder
     * @param int $from
     * @param int $to
     * @return int number of entries
     */
    public static function write(string $file, int $from, int $to): int {
        archive::check_path($file);
        archive::check_path("$file.sig");
        $count = archive::write($file, 'seq IS NOT NULL AND timecreated >= ? AND timecreated < ?', [$from, $to]);
        $key = keyring::current();
        $proof = ['file' => basename($file), 'entries' => $count];
        $proof += ['sha256' => hash_file('sha256', $file), 'key' => keyring::id($key)];
        $proof['signature'] = self::sign($proof, $key);
        $umask = umask(0077);
        $written = file_put_contents("$file.sig", json_encode($proof, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        umask($umask);
        if (!$written) {
            throw new \moodle_exception('error_write', 'local_activeguard');
        }
        recorder::write('log_exported', severity::INFO, ['count' => $count, 'file' => $proof['sha256']]);
        return $count;
    }

    /**
     * Compares a file with its proof.
     *
     * @param string $file
     * @return bool
     */
    public static function is_genuine(string $file): bool {
        if (!is_readable($file) || !is_readable("$file.sig")) {
            return false;
        }
        $proof = json_decode((string) file_get_contents("$file.sig", false, null, 0, 10000), true);
        $key = is_array($proof) ? keyring::all()[$proof['key'] ?? ''] ?? null : null;
        if ($key === null || !is_string($proof['signature'] ?? null) || !is_string($proof['sha256'] ?? null)) {
            return false;
        }
        return hash_equals(self::sign($proof, $key), $proof['signature'])
            && hash_equals($proof['sha256'], hash_file('sha256', $file));
    }

    /**
     * Signs the proof.
     *
     * @param array $proof
     * @param string $key
     * @return string
     */
    private static function sign(array $proof, string $key): string {
        // The name of the file may change, its content may not.
        return hash_hmac('sha256', json_encode(['export', $proof['entries'] ?? 0, $proof['sha256']]), $key);
    }
}
