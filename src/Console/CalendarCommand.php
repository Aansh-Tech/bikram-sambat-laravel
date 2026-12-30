<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Console;

use Aansh\BikramSambat\Internal\Defaults;
use Aansh\BikramSambat\Internal\LocaleData;
use Illuminate\Console\Command;
use InvalidArgumentException;

abstract class CalendarCommand extends Command
{
    protected function stringArgument(mixed $value, string $name): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("The {$name} argument is required.");
        }

        return $value;
    }

    protected function integerArgument(mixed $value, string $name): int
    {
        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        if (! is_int($parsed)) {
            throw new InvalidArgumentException("The {$name} argument must be an integer.");
        }

        return $parsed;
    }

    protected function weekStartOption(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException(
                'The --week-start option must be an integer between 0 (Sunday) and 6 (Saturday).',
            );
        }

        if (trim($value) === '') {
            return null;
        }

        $parsed = filter_var(trim($value), FILTER_VALIDATE_INT);

        if (! is_int($parsed) || $parsed < 0 || $parsed > 6) {
            throw new InvalidArgumentException(
                'The --week-start option must be an integer between 0 (Sunday) and 6 (Saturday).',
            );
        }

        return $parsed;
    }

    protected function stringOption(mixed $value, string $name, string $default): string
    {
        if ($value === null) {
            return $default;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("The --{$name} option must be a string.");
        }

        return trim($value) === '' ? $default : $value;
    }

    protected function optionalStringOption(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException('Option values must be strings.');
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    protected function calendarOption(mixed $value, string $name): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("The --{$name} option is required. Use [ad] or [bs].");
        }

        $normalized = strtolower(trim($value));

        return match ($normalized) {
            'ad', 'gregorian', 'english' => 'ad',
            'bs', 'bikram-sambat', 'bikram_sambat', 'nepali' => 'bs',
            default => throw new InvalidArgumentException(
                "Invalid --{$name} value [{$normalized}]. Use [ad] or [bs].",
            ),
        };
    }

    protected function optionalCalendarOption(mixed $value, string $name): ?string
    {
        return $this->optionalStringOption($value) === null ? null : $this->calendarOption($value, $name);
    }

    protected function targetCalendar(string $inputCalendar, mixed $value, string $name): string
    {
        $target = $this->optionalCalendarOption($value, $name) ?? ($inputCalendar === 'ad' ? 'bs' : 'ad');

        if ($target === $inputCalendar) {
            throw new InvalidArgumentException('The input and output calendars must be different.');
        }

        return $target;
    }

    protected function resolveFormat(mixed $value): string
    {
        return $this->stringOption($value, 'format', Defaults::format());
    }

    protected function resolveLocale(mixed $value): string
    {
        return LocaleData::normalizeLocale($this->optionalStringOption($value));
    }

    protected function limitOption(mixed $value): int
    {
        $limit = filter_var($value, FILTER_VALIDATE_INT);

        if (! is_int($limit) || $limit < 1) {
            throw new InvalidArgumentException('The --limit option must be a positive integer.');
        }

        return $limit;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function writeJson(array $payload): void
    {
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->line($encoded === false ? '{}' : $encoded);
    }
}
