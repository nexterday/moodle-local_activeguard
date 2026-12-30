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

/**
 * Sends entries to an address on the web.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class web_target implements target {
    /**
     * Prepares the sending.
     *
     * @param string $url
     * @param string $format json, cef or chat
     * @param string $secret signs the message, empty for none
     * @param \curl|null $curl for tests
     */
    public function __construct(
        /** @var string Address. */
        private readonly string $url,
        /** @var string Format. */
        private readonly string $format,
        /** @var string Secret for the signature. */
        private readonly string $secret = '',
        /** @var \curl|null Sender, for tests. */
        private ?\curl $curl = null
    ) {
    }

    /**
     * Sends some entries in one request.
     *
     * @param \stdClass[] $rows
     */
    public function send(array $rows): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        if (!str_starts_with($this->url, 'https://')) {
            throw new \moodle_exception('outside_nohttps', 'local_activeguard');
        }
        $body = match ($this->format) {
            'chat' => formatter::chat($rows),
            'cef' => implode("\n", array_map([formatter::class, 'cef'], $rows)) . "\n",
            default => implode("\n", array_map([formatter::class, 'json'], $rows)) . "\n",
        };
        $type = ['chat' => 'application/json', 'cef' => 'text/plain'][$this->format] ?? 'application/x-ndjson';
        // The sender of Moodle refuses addresses in the own network, unless the administrators have allowed them.
        $curl = $this->curl ?? new \curl();
        $curl->setHeader(["Content-Type: $type; charset=utf-8"]);
        if ($this->secret !== '') {
            $curl->setHeader(['X-Active-Guard-Signature: sha256=' . hash_hmac('sha256', $body, $this->secret)]);
        }
        $curl->post($this->url, $body, [
            'CURLOPT_TIMEOUT' => 15, 'CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_FOLLOWLOCATION' => 0,
        ]);
        $status = (int) ($curl->get_info()['http_code'] ?? 0);
        if ($curl->get_errno() || $status < 200 || $status > 299) {
            throw new \moodle_exception('outside_failed', 'local_activeguard', '', $curl->get_errno() ? $curl->error : $status);
        }
    }
}
