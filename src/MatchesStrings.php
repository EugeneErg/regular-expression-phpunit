<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use Override;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * The pattern matches every string of a list, or none of them; a failure lists all that are wrong.
 */
final class MatchesStrings extends Constraint
{
    /**
     * @var list<string>
     */
    private array $wrong = [];

    /**
     * @param list<string> $strings
     */
    public function __construct(private readonly array $strings, private readonly bool $all = true)
    {
    }

    #[Override]
    public function toString(): string
    {
        return $this->all ? 'matches every string' : 'matches none of the strings';
    }

    #[Override]
    protected function matches(mixed $other): bool
    {
        $pattern = Pattern::of($other);
        $this->wrong = [];

        foreach ($this->strings as $string) {
            $match = Pattern::match($pattern, $string, false);

            // null, PCRE gave up: neither a match nor its absence
            if ($match === null || ($match !== []) !== $this->all) {
                $this->wrong[] = '- ' . Subjects::show($string) . ': ' . Pattern::describe($pattern, $string, false);
            }
        }

        return $this->wrong === [];
    }

    #[Override]
    protected function failureDescription(mixed $other): string
    {
        return Pattern::of($other) . ' ' . $this->toString();
    }

    #[Override]
    protected function additionalFailureDescription(mixed $other): string
    {
        return implode("\n", $this->wrong);
    }
}
