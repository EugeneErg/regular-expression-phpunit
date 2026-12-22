<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use EugeneErg\RegularExpression\Automata\Comparer;
use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use Override;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * The pattern matches what another does. Proven for every string where that can be done, tried on strings
 * made from both patterns where it cannot:
 *
 *     Failed asserting that /^\d+$/D agrees with /^\d+$/.
 *     "0\n"
 *       /^\d+$/: matches "0" at 0
 *       /^\d+$/D: does not match
 *
 * Beyond proof are backreferences, recursion and a few more: such patterns pass when they differ on no
 * string tried.
 */
final class AgreesWithPattern extends Constraint
{
    private string $counterexample = '';

    private readonly RegularExpression $expected;

    /**
     * @param bool $groups compare the groups too, by number and name; false: only the match itself
     * @param int $strings to try where there is no proof: made of each kind (matching, almost, with a match inside) from each pattern
     *
     * @throws RegularExpressionException the pattern does not compile
     */
    public function __construct(
        RegularExpression|string $expected,
        private readonly bool $groups = true,
        private readonly int $strings = 100,
        private readonly int $seed = 1,
    ) {
        $this->expected = Pattern::of($expected);
    }

    #[Override]
    public function toString(): string
    {
        return 'agrees with ' . $this->expected;
    }

    #[Override]
    protected function matches(mixed $other): bool
    {
        $actual = Pattern::of($other);
        $answer = (new Comparer())->same($this->expected, $actual, $this->groups);

        if ($answer->holds !== null) {
            $subject = (string) $answer->subject;
            // the first match may be the same, and what preg_match_all() finds after it not
            $all = Pattern::match($this->expected, $subject, $this->groups, $answer->offset) === Pattern::match($actual, $subject, $this->groups, $answer->offset);
            $this->counterexample = $answer->holds ? '' : Subjects::show($subject)
                . ($answer->offset === 0 ? '' : ' from offset ' . $answer->offset)
                . "\n  " . $this->expected . ': ' . Pattern::describe($this->expected, $subject, $this->groups, $answer->offset, $all)
                . "\n  " . $actual . ': ' . Pattern::describe($actual, $subject, $this->groups, $answer->offset, $all);

            return $answer->holds;
        }

        $differ = function (string $subject) use ($actual): bool {
            $first = Pattern::match($this->expected, $subject, $this->groups);
            $second = Pattern::match($actual, $subject, $this->groups);

            // PCRE gave up, or the subject is not UTF-8 for one of them: nothing to compare
            return $first !== null && $second !== null && $first !== $second;
        };

        foreach (Subjects::from($this->strings, $this->seed, $this->expected, $actual) as $subject) {
            if ($differ($subject)) {
                $subject = Subjects::shrink($subject, $differ);
                $this->counterexample = Subjects::show($subject)
                    . "\n  " . $this->expected . ': ' . Pattern::describe($this->expected, $subject, $this->groups)
                    . "\n  " . $actual . ': ' . Pattern::describe($actual, $subject, $this->groups);

                return false;
            }
        }

        return true;
    }

    #[Override]
    protected function failureDescription(mixed $other): string
    {
        return Pattern::of($other) . ' ' . $this->toString();
    }

    #[Override]
    protected function additionalFailureDescription(mixed $other): string
    {
        return $this->counterexample;
    }
}
