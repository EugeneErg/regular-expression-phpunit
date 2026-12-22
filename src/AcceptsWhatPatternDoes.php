<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use Closure;
use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\Constraint\Constraint;

use function is_bool;
use function is_callable;

/**
 * A check written in PHP, callable(string): bool, says yes to what the pattern matches and no to
 * the rest, on strings made from the pattern.
 */
final class AcceptsWhatPatternDoes extends Constraint
{
    private string $counterexample = '';

    private readonly RegularExpression $pattern;

    /**
     * @param int $strings made of each kind (matching, almost, with a match inside)
     *
     * @throws RegularExpressionException the pattern does not compile
     */
    public function __construct(RegularExpression|string $pattern, private readonly int $strings = 100, private readonly int $seed = 1)
    {
        $this->pattern = Pattern::of($pattern);
    }

    /**
     * @param Closure(string): mixed $check
     */
    private static function ask(Closure $check, string $subject): bool
    {
        $answer = $check($subject);

        if (!is_bool($answer)) {
            throw new InvalidArgumentException('The callable must return bool, it returned ' . get_debug_type($answer) . ' for ' . Subjects::show($subject) . '.');
        }

        return $answer;
    }

    #[Override]
    public function toString(): string
    {
        return 'accepts what ' . $this->pattern . ' matches, and nothing else';
    }

    #[Override]
    protected function matches(mixed $other): bool
    {
        if (!is_callable($other)) {
            throw new InvalidArgumentException('A callable(string): bool is expected, ' . get_debug_type($other) . ' given.');
        }

        $check = Closure::fromCallable($other);
        $differ = function (string $subject) use ($check): bool {
            $match = Pattern::match($this->pattern, $subject, false);

            return $match !== null && ($match !== []) !== self::ask($check, $subject);
        };

        foreach (Subjects::from($this->strings, $this->seed, $this->pattern) as $subject) {
            if ($differ($subject)) {
                $subject = Subjects::shrink($subject, $differ);
                $this->counterexample = Subjects::show($subject) . (self::ask($check, $subject)
                    ? ' is accepted, and the pattern does not match it'
                    : ' is refused, and the pattern matches it');

                return false;
            }
        }

        return true;
    }

    #[Override]
    protected function failureDescription(mixed $other): string
    {
        return 'the callable ' . $this->toString();
    }

    #[Override]
    protected function additionalFailureDescription(mixed $other): string
    {
        return $this->counterexample;
    }
}
