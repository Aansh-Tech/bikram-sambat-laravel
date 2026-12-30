<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\InvalidFormatException;

/**
 * Parses date strings using a small, explicit subset of PHP date tokens.
 *
 * @internal
 */
final class DateParser
{
    /**
     * @var array<string, string>
     */
    private static array $compiled = [];

    /**
     * @return array{int, int, int} [year, month, day]
     */
    public static function parse(string $value, string $format): array
    {
        $regex = self::$compiled[$format] ??= self::compile($format);

        if (preg_match($regex, $value, $matches) !== 1) {
            throw new InvalidDateException(
                sprintf('Input [%s] does not match format [%s].', $value, $format),
                ['input' => $value, 'format' => $format],
            );
        }

        $year = $matches['year'] ?? null;
        $month = $matches['month'] ?? null;
        $day = $matches['day'] ?? null;

        if (! is_string($year) || ! is_string($month) || ! is_string($day)) {
            throw new InvalidFormatException(
                'Input format must contain a year (Y), month (m or n) and day (d or j) token.',
                ['format' => $format],
            );
        }

        return [(int) $year, (int) $month, (int) $day];
    }

    private static function compile(string $format): string
    {
        if ($format === '') {
            throw new InvalidFormatException('Input format cannot be empty.', ['format' => $format]);
        }

        $pattern = '';
        $fields = [];
        $escaped = false;
        $length = strlen($format);

        for ($index = 0; $index < $length; $index++) {
            $character = $format[$index];

            if ($escaped) {
                $pattern .= preg_quote($character, '~');
                $escaped = false;

                continue;
            }

            if ($character === '\\') {
                $escaped = true;

                continue;
            }

            $field = match ($character) {
                'Y' => 'year',
                'm', 'n' => 'month',
                'd', 'j' => 'day',
                default => null,
            };

            if ($field !== null) {
                if (isset($fields[$field])) {
                    throw new InvalidFormatException(
                        "Input format repeats the [{$field}] field.",
                        ['format' => $format, 'field' => $field],
                    );
                }

                $fields[$field] = true;

                $tokenPattern = match ($character) {
                    'Y' => '[0-9]{4}',
                    'm' => '[0-9]{2}',
                    'n' => '[0-9]{1,2}',
                    'd' => '[0-9]{2}',
                    'j' => '[0-9]{1,2}',
                };

                $pattern .= '(?P<'.$field.'>'.$tokenPattern.')';

                continue;
            }

            if (ctype_alpha($character)) {
                throw new InvalidFormatException(
                    "Unsupported input format token [{$character}].",
                    ['format' => $format, 'token' => $character],
                );
            }

            $pattern .= preg_quote($character, '~');
        }

        if ($escaped) {
            throw new InvalidFormatException(
                'Input format ends with an incomplete escape sequence.',
                ['format' => $format],
            );
        }

        if (count($fields) !== 3) {
            throw new InvalidFormatException(
                'Input format must contain a year (Y), month (m or n) and day (d or j) token.',
                ['format' => $format],
            );
        }

        return '~\A'.$pattern.'\z~';
    }
}
