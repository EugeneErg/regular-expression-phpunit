<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use InvalidArgumentException;

use function array_slice;
use function is_string;

use const PREG_OFFSET_CAPTURE;
use const PREG_SET_ORDER;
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
    public static function match(RegularExpression $pattern, string $subject, bool $groups, int $offset = 0): array|null
    {
        $result = @preg_match((string) $pattern, $subject, $match, PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL, $offset);

        if ($result === false) {
            return null;
        }

        return $groups ? $match : array_slice($match, 0, 1);
    }

    /**
     * @param bool $all every match, as preg_match_all() finds them
     */
    public static function describe(RegularExpression $pattern, string $subject, bool $groups, int $offset = 0, bool $all = false): string
    {
        $match = self::match($pattern, $subject, $groups, $offset);

        if ($match === null) {
            return 'PCRE gave up: ' . preg_last_error_msg();
        }

        if ($match === []) {
            return 'does not match';
        }

        if (!$all) {
            return 'matches ' . self::show($match);
        }

        preg_match_all((string) $pattern, $subject, $matches, PREG_SET_ORDER|PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL, $offset);

        return 'matches ' . implode('; ', array_map(static fn (array $found): string => self::show($groups ? $found : array_slice($found, 0, 1)), $matches));
    }

    /**
     * @param array<int|string, array{string|null, int}> $match
     */
    private static function show(array $match): string
    {
        $shown = [];

        foreach ($match as $group => [$text, $offset]) {
            $value = $text === null ? 'not set' : Subjects::show($text) . ' at ' . $offset;
            $shown[] = $group === 0 ? $value : $group . ': ' . $value;
        }

        return implode(', ', $shown);
    }
}
