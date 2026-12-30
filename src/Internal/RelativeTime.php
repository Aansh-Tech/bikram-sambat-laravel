<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

/**
 * Translates simple English relative-time phrases to Nepali.
 *
 * Examples: "2 days ago", "1 month from now", "in 3 hours", "just now".
 *
 * @internal
 */
final class RelativeTime
{
    /**
     * @var array<string, string>
     */
    private const UNITS = [
        'second' => 'सेकेन्ड',
        'minute' => 'मिनेट',
        'hour' => 'घण्टा',
        'day' => 'दिन',
        'week' => 'हप्ता',
        'month' => 'महिना',
        'year' => 'वर्ष',
    ];

    /**
     * Format a signed day difference: negative means the date is in the past
     * relative to the comparison date, positive means it is in the future.
     */
    public static function days(int $days, string $locale): string
    {
        if ($days === 0) {
            return $locale === 'ne' ? 'भर्खरै' : 'just now';
        }

        $count = abs($days);

        if ($locale === 'ne') {
            return Numerals::toNepali($count).' दिन '.($days < 0 ? 'अघि' : 'पछि');
        }

        return $count.' '.($count === 1 ? 'day' : 'days').' '.($days < 0 ? 'ago' : 'from now');
    }

    public static function toNepali(string $phrase): string
    {
        $trimmed = trim($phrase);

        if ($trimmed === '') {
            return '';
        }

        if (strcasecmp($trimmed, 'just now') === 0) {
            return 'भर्खरै';
        }

        if (preg_match('/^(\d+)\s+(second|minute|hour|day|week|month|year)s?\s+(ago|from now)$/i', $trimmed, $matches) === 1) {
            $direction = strtolower($matches[3]) === 'ago' ? 'अघि' : 'पछि';

            return Numerals::toNepali($matches[1]).' '.self::UNITS[strtolower($matches[2])].' '.$direction;
        }

        if (preg_match('/^in\s+(\d+)\s+(second|minute|hour|day|week|month|year)s?$/i', $trimmed, $matches) === 1) {
            return Numerals::toNepali($matches[1]).' '.self::UNITS[strtolower($matches[2])].' पछि';
        }

        return $trimmed;
    }
}
