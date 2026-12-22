<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\ExpectationFailedException;

/**
 * Assertions on regular expressions, for a test case that uses the trait.
 */
trait AssertsPatterns
{
    /**
     * A rewritten pattern still matches what the old one did, groups included: proven for every
     * string, or, for backreferences, recursion and what else is beyond proof, tried on strings made from
     * both. A failure shows a short string that tells them apart.
     *
     * @param bool $groups false: only the match itself must be the same
     * @param int $strings to try where there is no proof: made of each kind (matching, almost, with a match inside) from each pattern
     *
     * @throws ExpectationFailedException
     * @throws RegularExpressionException a pattern does not compile
     */
    public static function assertPatternsAgree(
        RegularExpression|string $expected,
        RegularExpression|string $actual,
        bool $groups = true,
        int $strings = 100,
        int $seed = 1,
        string $message = '',
    ): void {
        Assert::assertThat($actual, new AgreesWithPattern($expected, $groups, $strings, $seed), $message);
    }

    /**
     * A check written in PHP says yes to what the pattern matches and no to the rest.
     *
     * @param callable(string): bool $check
     * @param int $strings made of each kind (matching, almost, with a match inside)
     *
     * @throws ExpectationFailedException
     * @throws RegularExpressionException the pattern does not compile
     */
    public static function assertAcceptsWhatPatternDoes(
        RegularExpression|string $pattern,
        callable $check,
        int $strings = 100,
        int $seed = 1,
        string $message = '',
    ): void {
        Assert::assertThat($check, new AcceptsWhatPatternDoes($pattern, $strings, $seed), $message);
    }

    /**
     * @param list<string> $strings
     *
     * @throws ExpectationFailedException with every string that is not matched
     */
    public static function assertPatternMatchesAll(RegularExpression|string $pattern, array $strings, string $message = ''): void
    {
        Assert::assertThat($pattern, new MatchesStrings($strings), $message);
    }

    /**
     * @param list<string> $strings
     *
     * @throws ExpectationFailedException with every string that is matched
     */
    public static function assertPatternMatchesNone(RegularExpression|string $pattern, array $strings, string $message = ''): void
    {
        Assert::assertThat($pattern, new MatchesStrings($strings, false), $message);
    }

    /**
     * No input was found that makes PCRE give up; one that is found is shown.
     *
     * @throws ExpectationFailedException
     */
    public static function assertPatternIsSafe(RegularExpression|string $pattern, float $seconds = 5.0, string $message = ''): void
    {
        Assert::assertThat($pattern, new IsSafeFromReDoS($seconds), $message);
    }
}
