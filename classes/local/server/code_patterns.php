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

/**
 * Recognises code that is typical for back doors.
 *
 * The rules are narrow on purpose: they look for hidden code and for requests that are run as code, not for bad style. Code
 * that is hidden in another way stays unseen.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class code_patterns {
    /** @var string Functions that turn an unreadable text into code. */
    private const DECODERS = '(?:base64_decode|gzinflate|gzuncompress|gzdecode|str_rot13|strrev|hex2bin|convert_uudecode)';

    /** @var string Values that somebody sends with a request. */
    private const REQUEST = '\$_(?:GET|POST|REQUEST|COOKIE|FILES)\b';

    /** @var string Functions that run code or commands. */
    private const RUNNERS = '(?:eval|assert|create_function|system|exec|shell_exec|passthru|popen|proc_open|pcntl_exec)';

    /** @var string Files that are pictures. */
    private const PICTURE = '/\.(?:png|jpe?g|gif|ico|webp|bmp)$/i';

    /** @var string Files that a web server may run as PHP. */
    public const EXECUTABLE = '/\.(?:php\d?|phtml|phar|pht|phps)$/i';

    /** @var int The largest file that is looked at. */
    public const MAX_FILE = 5000000;

    /**
     * Whether a file is worth a look.
     *
     * @param string $name
     * @return bool
     */
    public static function is_relevant(string $name): bool {
        return preg_match(self::EXECUTABLE, $name) || preg_match(self::PICTURE, $name) || str_ends_with($name, '.inc');
    }

    /**
     * Finds the rules that a file breaks.
     *
     * @param string $name
     * @param string $content
     * @return string[]
     */
    public static function find(string $name, string $content): array {
        if (preg_match(self::PICTURE, $name)) {
            return preg_match('/<\?php\s/i', $content) ? ['codepicture'] : [];
        }
        if (!self::matches($content)) {
            return [];
        }
        // Only now the slow way, without comments and texts.
        return self::matches(self::strip($content));
    }

    /**
     * Compares code with the rules.
     *
     * @param string $code
     * @return string[]
     */
    private static function matches(string $code): array {
        $rules = [
            'codehidden' => '/\b(?:eval|assert|create_function)\s{0,9}\([^;]{0,200}?\b' . self::DECODERS . '\s{0,9}\(/i',
            'coderequest' => '/\b' . self::RUNNERS . '\s{0,9}\([^;]{0,200}?' . self::REQUEST . '/i',
            'codecall' => '/' . self::REQUEST . '\s{0,9}\[[^\];]{0,100}\]\s{0,9}\(/',
            'codeinclude' => '/\b(?:include|require)(?:_once)?\s{0,9}\(?\s{0,9}' . self::REQUEST . '/i',
            'codeobject' => '/\bunserialize\s{0,9}\(\s{0,9}(?:' . self::DECODERS . '\s{0,9}\(\s{0,9})?'
                . self::REQUEST . '[^;,]{0,200}\)\s{0,9};/i',
            'codeshell' => '/\x60[^\x60;]{0,200}' . self::REQUEST . '[^\x60;]{0,200}\x60/',
        ];
        return array_keys(array_filter($rules, static fn(string $pattern): bool => (bool) preg_match($pattern, $code)));
    }

    /**
     * Takes comments and the contents of texts out of code.
     *
     * @param string $code
     * @return string
     */
    private static function strip(string $code): string {
        $result = '';
        foreach (@token_get_all($code) as $token) {
            [$type, $text] = is_array($token) ? $token : [0, $token];
            $result .= match ($type) {
                T_COMMENT, T_DOC_COMMENT, T_INLINE_HTML => ' ',
                T_CONSTANT_ENCAPSED_STRING => "''",
                default => $text,
            };
        }
        return $result;
    }
}
