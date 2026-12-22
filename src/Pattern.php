<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use InvalidArgumentException;

use function array_slice;
use function is_string;

use const PREG_OFFSET_CAPTURE;
use const PREG_UNMATCHED_AS_NULL;

/**
 * @internal
 */
final class Pattern
{
    /**
     * @throws RegularExpressionException the pattern does not compile
     */
    public static function of(mixed $pattern): RegularExpression
    {
        return match (true) {
            $pattern instanceof RegularExpression => $pattern,
            is_string($pattern) => RegularExpression::fromPattern($pattern),
            default => throw new InvalidArgumentException('A pattern is expected, ' . get_debug_type($pattern) . ' given.'),
        };
    }

    /**
     * The first match with its offsets, [] for none, null when PCRE could not tell: a limit, a
     * subject that is not UTF-8.
     *
     * @return array<int|string, array{string|null, int}>|null
     */
    public static function match(RegularExpression $pattern, string $subject, bool $groups): array|null
    {
        $result = @preg_match((string) $pattern, $subject, $match, PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL);

        if ($result === false) {
            return null;
        }

        return $groups ? $match : array_slice($match, 0, 1);
    }

    public static function describe(RegularExpression $pattern, string $subject, bool $groups): string
    {
        $match = self::match($pattern, $subject, $groups);

        if ($match === null) {
            return 'PCRE gave up: ' . preg_last_error_msg();
        }

        if ($match === []) {
            return 'does not match';
        }

        $shown = [];

        foreach ($match as $group => [$text, $offset]) {
            $value = $text === null ? 'not set' : Subjects::show($text) . ' at ' . $offset;
            $shown[] = $group === 0 ? 'matches ' . $value : $group . ': ' . $value;
        }

        return implode(', ', $shown);
    }
}
