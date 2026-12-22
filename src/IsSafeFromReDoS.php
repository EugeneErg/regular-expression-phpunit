<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use EugeneErg\RegularExpression\ReDoS\Detector;
use EugeneErg\RegularExpression\ReDoS\Vulnerability;
use Override;
use PHPUnit\Framework\Constraint\Constraint;

use function strlen;

/**
 * No input was found that makes PCRE give up on the pattern. What fails is proven by PCRE itself; what
 * passes is not proven safe.
 */
final class IsSafeFromReDoS extends Constraint
{
    /**
     * @var list<Vulnerability>
     */
    private array $found = [];

    /**
     * @param float $seconds the search stops after this time
     */
    public function __construct(private readonly float $seconds = 5.0)
    {
    }

    #[Override]
    public function toString(): string
    {
        return 'is safe from ReDoS';
    }

    #[Override]
    protected function matches(mixed $other): bool
    {
        $this->found = (new Detector())->find(Pattern::of($other), $this->seconds);

        return $this->found === [];
    }

    #[Override]
    protected function failureDescription(mixed $other): string
    {
        return Pattern::of($other) . ' ' . $this->toString();
    }

    #[Override]
    protected function additionalFailureDescription(mixed $other): string
    {
        return implode("\n", array_map(static function (Vulnerability $found): string {
            $length = strlen($found->attack);
            $attack = $length > 60 ? Subjects::show(substr($found->attack, 0, 40)) . '… (' . $length . ' bytes)' : Subjects::show($found->attack);

            return '- ' . $found->part . ' (' . $found->kind . '): ' . $found->reason . "\n  PCRE gives up on " . $attack . "\n  instead: " . $found->fix;
        }, $this->found));
    }
}
