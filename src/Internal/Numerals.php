<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

/**
 * @internal
 */
final class Numerals
{
    /**
     * @var list<string>
     */
    private const ASCII_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * @var list<string>
     */
    private const NEPALI_DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    public static function toNepali(int|string $value): string
    {
        return str_replace(self::ASCII_DIGITS, self::NEPALI_DIGITS, (string) $value);
    }

    public static function localize(int|string $value, string $locale): string
    {
        return $locale === 'ne' ? self::toNepali($value) : (string) $value;
    }
}
