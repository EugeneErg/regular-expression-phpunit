<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit\Tests;

use EugeneErg\RegularExpression\InvalidPatternException;
use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpressionPhpUnit\Assertions;
use EugeneErg\RegularExpressionPhpUnit\AssertsPatterns;
use InvalidArgumentException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function ctype_digit;
use function preg_match;
use function strlen;

/**
 * @internal
 */
final class AssertsPatternsTest extends TestCase
{
    use AssertsPatterns;

    /**
     * @param callable(): void $assertion
     */
    private static function failure(callable $assertion): string
    {
        try {
            $assertion();
        } catch (ExpectationFailedException $exception) {
            return $exception->getMessage();
        }

        self::fail('The assertion passed.');
    }

    #[Test]
    #[DataProvider('providePatternsThatAgreeCases')]
    public function patternsThatAgree(string $expected, string $actual): void
    {
        self::assertPatternsAgree($expected, $actual);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function providePatternsThatAgreeCases(): iterable
    {
        yield 'digits of bytes' => ['/^[0-9]+$/', '/^\\d+$/'];

        yield 'branches as a class' => ['/^(?:a|b)$/', '/^[ab]$/'];

        yield 'nothing is not matched' => ['/.*/s', '/[\\s\\S]*/'];

        yield 'nothing is matched' => ['/a(?!a)a/', '/(*FAIL)/'];

        yield 'beyond proof' => ['/(a)\\1/', '/(a)(?:\\1)/'];

        yield 'one of them reads only UTF-8' => ['/^a+$/', '/^a+$/u'];
    }

    #[Test]
    #[DataProvider('providePatternsThatDifferCases')]
    public function patternsThatDiffer(string $expected, string $actual, string $counterexample): void
    {
        $this->assertStringContainsString(
            'Failed asserting that ' . $actual . ' agrees with ' . $expected . ".\n" . $counterexample . "\n",
            self::failure(static fn () => self::assertPatternsAgree($expected, $actual)),
        );
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function providePatternsThatDifferCases(): iterable
    {
        yield 'digits of Unicode' => ['/^\\d$/u', '/^[0-9]$/u', "\"\u{660}\""];

        yield 'an underscore' => ['/^\\w$/D', '/^[a-zA-Z0-9]$/D', '"_"'];

        yield 'the Kelvin sign' => ['/^k$/iu', '/^[kK]$/u', '"\\u{212A}"'];

        yield 'white space' => ['/^a\\sb$/', '/^a b$/', '"a\\tb"'];

        yield 'a dot and a newline' => ['/^.$/D', '/^.$/Ds', '"\\n"'];
    }

    #[Test]
    public function aDifferenceNoStringOfTheSampleShows(): void
    {
        $this->assertStringContainsString(
            '"aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa"',
            self::failure(static fn () => self::assertPatternsAgree('/^a{0,40}$/D', '/^a{0,39}$/D')),
        );
    }

    #[Test]
    public function aDifferenceFromAnOffsetOrAfterTheFirstMatch(): void
    {
        $this->assertStringContainsString(
            "\"ba\" from offset 1\n  /^a/: does not match\n  /\\Ga/: matches \"a\" at 1",
            self::failure(static fn () => self::assertPatternsAgree('/^a/', '/\\Ga/')),
        );
        $this->assertStringContainsString(
            "\"a\"\n  /a*?/: matches \"\" at 0; \"a\" at 0; \"\" at 1\n  //: matches \"\" at 0; \"\" at 1",
            self::failure(static fn () => self::assertPatternsAgree('/a*?/', '//')),
        );
    }

    #[Test]
    public function beyondProofStringsAreTried(): void
    {
        $this->assertStringContainsString(
            'does not match',
            self::failure(static fn () => self::assertPatternsAgree('/^([a-z])\\1$/D', '/^([a-y])\\1$/D')),
        );
    }

    #[Test]
    public function aFailureShowsWhatBothMatch(): void
    {
        $this->assertSame(
            "Failed asserting that /^x$/D agrees with /^x$/.\n\"x\\n\"\n  /^x$/: matches \"x\" at 0\n  /^x$/D: does not match",
            self::failure(static fn () => self::assertPatternsAgree('/^x$/', '/^x$/D')),
        );
    }

    #[Test]
    public function groupsAreComparedUnlessToldNotTo(): void
    {
        self::assertPatternsAgree('/(?<year>a)(b)?/', '/ab?/', groups: false);

        $this->assertStringContainsString(
            '/(?<year>a)(b)?/: matches "a" at 0, year: "a" at 0, 1: "a" at 0, 2: not set',
            self::failure(static fn () => self::assertPatternsAgree('/(?<year>a)(b)?/', '/(a)(b)?/')),
        );
    }

    #[Test]
    public function aCheckThatAcceptsWhatThePatternDoes(): void
    {
        self::assertAcceptsWhatPatternDoes('/^\\d+$/D', ctype_digit(...));

        $this->assertSame(
            "Failed asserting that the callable accepts what /^\\d+$/ matches, and nothing else.\n\"0\\n\" is refused, and the pattern matches it",
            preg_replace('/"\\d/', '"0', self::failure(static fn () => self::assertAcceptsWhatPatternDoes('/^\\d+$/', ctype_digit(...)))),
        );
        $this->assertStringContainsString(
            '"" is accepted, and the pattern does not match it',
            self::failure(static fn () => self::assertAcceptsWhatPatternDoes('/^\\d{3}$/D', static fn (string $value): bool => strlen($value) !== 2)),
        );
    }

    #[Test]
    public function aCheckMustReturnBool(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('it returned int');

        // @phpstan-ignore argument.type (wrong on purpose)
        self::assertAcceptsWhatPatternDoes('/a/', static fn (string $value): int => (int) preg_match('/a/', $value));
    }

    #[Test]
    public function everyWrongStringIsListed(): void
    {
        self::assertPatternMatchesAll('/^\\w+$/', ['a', 'b1']);
        self::assertPatternMatchesNone('/^\\w+$/', ['', 'b c']);

        $this->assertSame(
            "Failed asserting that /^\\w+$/D matches every string.\n- \"b c\": does not match\n- \"d\\n\": does not match",
            self::failure(static fn () => self::assertPatternMatchesAll('/^\\w+$/D', ['a', 'b c', "d\n"])),
        );
        $this->assertSame(
            "Failed asserting that /^\\w+$/ matches none of the strings.\n- \"a\": matches \"a\" at 0\n- \"d\\n\": matches \"d\" at 0",
            self::failure(static fn () => self::assertPatternMatchesNone('/^\\w+$/', ['a', 'b c', "d\n"])),
        );
    }

    #[Test]
    public function whatPcreCannotTellIsNeitherAMatchNorItsAbsence(): void
    {
        $failure = '- "\\xFF": PCRE gave up: Malformed UTF-8 characters, possibly incorrectly encoded';

        $this->assertStringContainsString($failure, self::failure(static fn () => self::assertPatternMatchesAll('/a/u', ["\xFF"])));
        $this->assertStringContainsString($failure, self::failure(static fn () => self::assertPatternMatchesNone('/a/u', ["\xFF"])));
    }

    #[Test]
    public function aPatternOpenToReDoSFailsWithTheInput(): void
    {
        self::assertPatternIsSafe('/^\\w+$/');

        $failure = self::failure(static fn () => self::assertPatternIsSafe('/^(\\w+\\s?)*$/'));
        $this->assertStringContainsString('- (\\w+\\s?)* (exponential): ', $failure);
        $this->assertStringContainsString('PCRE gives up on "', $failure);
        $this->assertStringContainsString('instead: (\\w+\\s?)*+', $failure);
    }

    #[Test]
    public function theSameSeedGivesTheSameFailure(): void
    {
        $fail = static fn (): string => self::failure(static fn () => self::assertPatternsAgree('/^[a-z]+@[a-z]+\\.com$/', '/^[a-z]+@[a-z]+.com$/', seed: 7));

        $this->assertSame($fail(), $fail());
    }

    #[Test]
    public function withoutTheTraitAndWithAPatternAsAnObject(): void
    {
        Assertions::assertPatternsAgree(RegularExpression::fromPattern('/a|b/'), RegularExpression::fromPattern('/[ab]/'));
        Assert::assertStringStartsWith('mine', self::failure(static fn () => Assertions::assertPatternsAgree('/a/', '/b/', message: 'mine')));
    }

    #[Test]
    public function aPatternThatDoesNotCompileThrows(): void
    {
        $this->expectException(InvalidPatternException::class);

        self::assertPatternsAgree('/a/', '/(/');
    }
}
