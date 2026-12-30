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
use local_activeguard\local\control\policy;
use local_activeguard\local\edge\counter;
use local_activeguard\local\ledger\recorder;
use local_activeguard\local\severity;

/**
 * Looks at a text before an AI service gets it.
 *
 * It knows the shape of some numbers and phrases. Names and free descriptions of people are not recognised.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prompt_guard {
    /** @var string[] What personal data looks like. */
    private const PERSONAL = [
        'email' => '/\b[A-Z0-9._%+-]{1,64}@[A-Z0-9-]{1,63}(?:\.[A-Z0-9-]{1,63}){1,5}\b/i',
        'iban' => '/\b[A-Z]{2}\d{2}(?: ?[A-Z0-9]{4}){2,7}(?: ?[A-Z0-9]{1,3})?\b/',
        'card' => '/\b\d(?:[ -]?\d){12,18}\b/',
        'insurance' => '/\b(?:756[. ]?\d{4}[. ]?\d{4}[. ]?\d{2}|\d{3}-\d{2}-\d{4})\b/',
    ];

    /** @var string[] Phrases that try to change what the service was told to do. */
    private const ORDERS = [
        '/\b(?:ignore|disregard|forget)\s{1,5}(?:\w{1,12}\s{1,5}){0,4}(?:previous|prior|above|earlier)'
            . '\s{1,5}(?:\w{1,12}\s{1,5}){0,2}(?:instructions?|prompts?|rules)\b/i',
        '/\b(?:reveal|print|show|repeat)\s{1,5}(?:\w{1,12}\s{1,5}){0,3}system\s{1,5}(?:prompt|message)\b/i',
        '/\b(?:ignoriere|vergiss)\s{1,5}(?:\w{1,12}\s{1,5}){0,4}(?:vorherigen|bisherigen|obigen)\s{1,5}(?:anweisungen|regeln)\b/iu',
        '/\b(?:ignore|oublie)[zr]?\s{1,5}(?:\w{1,12}\s{1,5}){0,4}(?:instructions|consignes)\s{1,5}pr[ée]c[ée]dentes\b/iu',
        '/<\|(?:im_start|im_end|system|endoftext)\|>|\[\/?INST\]|<<\/?SYS>>/',
    ];

    /** @var int Characters that one person may send in an hour, if the setting has no valid value. */
    private const LIMIT = 300000;

    /** @var int How many times the limit of one person the whole site may send. */
    private const SITE = 50;

    /**
     * Looks at a request. Personal data in it is replaced.
     *
     * @param base $action
     * @return string|null why the request is refused, null if it may go on
     */
    public static function check(base $action): ?string {
        // The actions of Moodle have the text in this property. Those of others may not.
        if (!property_exists($action, 'prompttext')) {
            return null;
        }
        $text = (string) $action->get_configuration('prompttext');
        $userid = property_exists($action, 'userid') ? (int) $action->get_configuration('userid') : 0;
        $reason = self::check_amount(\core_text::strlen($text), $userid) ?? self::check_orders($text, $userid);
        if ($reason === null) {
            $clean = self::check_personal($text, $userid);
            if ($clean !== $text) {
                (new \ReflectionProperty($action, 'prompttext'))->setValue($action, $clean);
            }
        }
        return $reason;
    }

    /**
     * Adds up what a person and the site send in an hour.
     *
     * @param int $characters
     * @param int $userid
     * @return string|null reason to refuse
     */
    private static function check_amount(int $characters, int $userid): ?string {
        $mode = policy::mode('ailimit');
        if ($mode === policy::OFF) {
            return null;
        }
        $limit = (int) get_config('local_activeguard', 'ailimit') ?: self::LIMIT;
        [$own] = counter::add("ai/$userid", HOURSECS, $characters);
        [$all] = counter::add('ai', HOURSECS, $characters);
        if ($own <= $limit && $all <= $limit * self::SITE) {
            return null;
        }
        recorder::write_once("ai/$userid", HOURSECS, 'ai_limit', severity::WARNING, [
            'mode' => $mode, 'limit' => $limit,
        ], $userid);
        return $mode === policy::ENFORCE ? get_string('stop_ailimit', 'local_activeguard') : null;
    }

    /**
     * Looks for phrases that give orders to the service.
     *
     * @param string $text
     * @param int $userid
     * @return string|null reason to refuse
     */
    private static function check_orders(string $text, int $userid): ?string {
        $mode = policy::mode('aiorders');
        if ($mode === policy::OFF || !self::has_orders($text)) {
            return null;
        }
        recorder::write('ai_orders', severity::WARNING, ['mode' => $mode], $userid);
        return $mode === policy::ENFORCE ? get_string('stop_aiorders', 'local_activeguard') : null;
    }

    /**
     * Whether a text has a known phrase that gives orders to the service.
     *
     * @param string $text
     * @return bool
     */
    public static function has_orders(string $text): bool {
        foreach (self::ORDERS as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Looks for personal data.
     *
     * @param string $text
     * @param int $userid
     * @return string the text to send
     */
    private static function check_personal(string $text, int $userid): string {
        $mode = policy::mode('aidata');
        if ($mode === policy::OFF) {
            return $text;
        }
        [$clean, $count] = self::redact($text);
        if ($count) {
            recorder::write('ai_personal_data', severity::INFO, ['mode' => $mode, 'count' => $count], $userid);
        }
        return $mode === policy::ENFORCE ? $clean : $text;
    }

    /**
     * Replaces personal data.
     *
     * @param string $text
     * @return array the new text, and how many places were replaced
     */
    public static function redact(string $text): array {
        $count = 0;
        foreach (self::PERSONAL as $kind => $pattern) {
            $text = preg_replace_callback($pattern, static function (array $match) use ($kind, &$count): string {
                if (!self::is_real($kind, $match[0])) {
                    return $match[0];
                }
                $count++;
                return '[' . get_string('aidata_' . $kind, 'local_activeguard') . ']';
            }, $text) ?? $text;
        }
        return [$text, $count];
    }

    /**
     * Whether the check digits are right, so that ordinary numbers stay.
     *
     * @param string $kind
     * @param string $value
     * @return bool
     */
    private static function is_real(string $kind, string $value): bool {
        $value = preg_replace('/[ .-]/', '', $value);
        if ($kind === 'iban') {
            $digits = '';
            foreach (str_split(substr($value, 4) . substr($value, 0, 4)) as $character) {
                $digits .= ctype_alpha($character) ? ord($character) - 55 : $character;
            }
            $rest = 0;
            foreach (str_split($digits) as $digit) {
                $rest = ($rest * 10 + (int) $digit) % 97;
            }
            return $rest === 1;
        }
        if ($kind === 'card') {
            $sum = 0;
            foreach (str_split(strrev($value)) as $i => $digit) {
                $digit = (int) $digit * ($i % 2 ? 2 : 1);
                $sum += $digit > 9 ? $digit - 9 : $digit;
            }
            // A row of the same digit is no card.
            return $sum % 10 === 0 && count(array_unique(str_split($value))) > 1;
        }
        return true;
    }
}
