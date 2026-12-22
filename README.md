# regular-expression-phpunit

PHPUnit assertions for regular expressions, on top of
[eugene-erg/regular-expression](https://github.com/EugeneErg/RegularExpression). You do not have to think up the
strings: two patterns are proven the same, or tried on strings generated from them — matching, almost matching, with
look-alike characters — and a failure shows a short one:

```
Failed asserting that /^[0-9]+$/u agrees with /^\d+$/u.
"٠"
  /^\d+$/u: matches "٠" at 0
  /^[0-9]+$/u: does not match
```

```bash
composer require --dev eugene-erg/regular-expression-phpunit
```

PHP 8.3+, PHPUnit 11.5 or 12.

## Assertions

```php
use EugeneErg\RegularExpressionPhpUnit\AssertsPatterns;

final class SlugTest extends TestCase
{
    use AssertsPatterns;

    public function testTheRewrittenPatternMatchesTheSame(): void
    {
        self::assertPatternsAgree('/^(?:[a-z]|[0-9])+$/D', '/^[a-z0-9]+$/D');
    }

    public function testTheValidatorDoesWhatThePatternSays(): void
    {
        self::assertAcceptsWhatPatternDoes('/^\d+$/D', ctype_digit(...));
    }

    public function testThePattern(): void
    {
        self::assertPatternMatchesAll(Slug::PATTERN, ['a', 'a-b', 'post-12']);
        self::assertPatternMatchesNone(Slug::PATTERN, ['', '-a', 'a b']);
        self::assertPatternIsSafe(Slug::PATTERN);
    }
}
```

Without the trait, in Pest for one: `Assertions::assertPatternsAgree($old, $new)`. A pattern is a string with
delimiters or a `RegularExpression`.

| | Passes when |
|---|---|
| `assertPatternsAgree($expected, $actual)` | both find the same match with the same groups; `groups: false` compares the match only |
| `assertAcceptsWhatPatternDoes($pattern, $check)` | `$check(string): bool` says yes to what the pattern matches and no to the rest |
| `assertPatternMatchesAll($pattern, $strings)` | every string is matched; a failure lists all that are not |
| `assertPatternMatchesNone($pattern, $strings)` | no string is matched; a failure lists all that are |
| `assertPatternIsSafe($pattern)` | no input is found that makes PCRE give up (ReDoS); a failure shows it and a safer way to write the part |

## What a pass means

A failure is a fact: PCRE itself ran on the string shown.

`assertPatternsAgree()` is a proof for most patterns: both are followed over every string there is, groups, lookarounds
and order of branches included. Backreferences, recursion and
[a few more](https://github.com/EugeneErg/RegularExpression#comparing-patterns) are beyond it; those patterns, and the
other assertions, are tried on generated strings, and a pass says only that no difference was found on them.
`strings: 1000` tries more (100 of each kind from each pattern by default). The same `seed` gives the same strings, so a
test does not pass today and fail tomorrow; change it to try others.

Strings on which PCRE gives up, or that are not UTF-8 for a pattern with `u`, are left out of the comparison.

## Development

`composer check` runs the code style, PHPStan (max, strict) and the tests.
