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

namespace local_activeguard\local\content;

/**
 * Recognises keys and passwords in texts.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secret_patterns {
    /** @var string[] Expressions by rule. The first group, or else the whole match, is the secret. */
    private const RULES = [
        'aws' => '/\b((?:AKIA|ASIA)[0-9A-Z]{16})\b/',
        'privatekey' => '/-----BEGIN (?:[A-Z]{2,10} ){0,2}PRIVATE KEY(?: BLOCK)?-----/',
        'slack' => '/\b(xox[abeoprs]-[0-9A-Za-z-]{10,200})/',
        'github' => '/\b(gh[oprsu]_[0-9A-Za-z]{36,255}|github_pat_[0-9A-Za-z_]{60,255})\b/',
        'gitlab' => '/\b(glpat-[0-9A-Za-z_-]{20,100})/',
        'google' => '/\b(AIza[0-9A-Za-z_-]{35})/',
        'stripe' => '/\b((?:sk|rk)_live_[0-9A-Za-z]{20,200})/',
        'assigned' => '/\b(?:password|passwd|secret|token|api[_-]?key)["\']?\s{0,5}[:=]\s{0,5}["\']?([0-9A-Za-z_+\/=.-]{20,200})/i',
    ];

    /** @var float Bits for each character. Words and file names are below, random keys above. */
    private const RANDOM = 3.9;

    /**
     * Finds secrets.
     *
     * @param string $text
     * @return string[][] each with rule and secret
     */
    public static function find(string $text): array {
        $found = [];
        foreach (self::RULES as $rule => $pattern) {
            preg_match_all($pattern, $text, $matches);
            foreach (array_unique($matches[1] ?? $matches[0] ?? []) as $secret) {
                if ($rule !== 'assigned' || self::is_random($secret, $found)) {
                    $found[] = [$rule, $secret];
                }
            }
        }
        return $found;
    }

    /**
     * Replaces all secrets.
     *
     * @param string $text
     * @param string $replacement
     * @return string
     */
    public static function redact(string $text, string $replacement): string {
        while (preg_match(self::RULES['privatekey'], $text, $match, PREG_OFFSET_CAPTURE)) {
            [$header, $start] = $match[0];
            $text = substr($text, 0, $start) . $replacement . substr($text, self::end_of_key($text, $start + strlen($header)));
        }
        foreach (self::find($text) as [, $secret]) {
            $text = str_replace($secret, $replacement, $text);
        }
        return $text;
    }

    /**
     * Where a private key ends.
     *
     * @param string $text
     * @param int $start place behind the first line
     * @return int
     */
    private static function end_of_key(string $text, int $start): int {
        if (preg_match('/-----END [A-Z ]{0,40}-----/', $text, $match, PREG_OFFSET_CAPTURE, $start)) {
            return $match[0][1] + strlen($match[0][0]);
        }
        // The last line is missing: only what looks like the key goes away, not the text behind it.
        while (preg_match('/\G(?:\s|<[^>]{0,60}>){0,20}[A-Za-z0-9+\/=]{40,1000}/', $text, $match, 0, $start)) {
            $start += strlen($match[0]);
        }
        return $start;
    }

    /**
     * Shows enough of a secret to recognise it, but not enough to use it.
     *
     * @param string $secret
     * @return string
     */
    public static function mask(string $secret): string {
        return substr($secret, 0, 4) . '…' . (strlen($secret) > 12 ? substr($secret, -2) : '');
    }

    /**
     * Whether a text looks like a random key that no other rule has found.
     *
     * @param string $text
     * @param string[][] $found
     * @return bool
     */
    private static function is_random(string $text, array $found): bool {
        if (in_array($text, array_column($found, 1), true) || !preg_match('/\d/', $text) || !preg_match('/[A-Za-z]/', $text)) {
            return false;
        }
        $bits = 0.0;
        foreach (count_chars($text, 1) as $count) {
            $share = $count / strlen($text);
            $bits -= $share * log($share, 2);
        }
        return $bits >= self::RANDOM;
    }
}
