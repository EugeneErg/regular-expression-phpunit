<?php

declare(strict_types=1);

namespace EugeneErg\RegularExpressionPhpUnit;

use EugeneErg\RegularExpression\Generation\StringGenerator;
use EugeneErg\RegularExpression\RegularExpression;
use EugeneErg\RegularExpression\RegularExpressionException;
use Random\Engine\Mt19937;
use Random\Randomizer;

use function array_keys;
use function array_map;
use function count;
use function ord;
use function sprintf;
use function strval;

use const PREG_SPLIT_NO_EMPTY;

/**
 * Strings to try patterns on: matching, almost matching, and with a match inside. The same patterns,
 * number and seed give the same strings, so a test that failed fails again.
 *
 * @internal
 */
final class Subjects
{
    /**
     * strings worth trying on any pattern: an empty one, a newline at the end, that $ lets through.
     */
    private const PLAIN = ['', ' ', "\n", 'a', 'A', '0', '-', 'é', "a\n", "a\nb", 'The quick brown fox', '0123456789'];

    /**
     * what one pattern takes for a character of the kind and another does not.
     */
    private const LOOKALIKES = [
        '{^[0-9]$}' => ["\u{663}", 'a', '_'],
        '{^[a-z]$}' => ['Q', 'é', 'ж', "\u{17F}", '5', '_', '-'],
        '{^[A-Z]$}' => ['q', 'É', 'Ж', "\u{212A}", '5', '_', '-'],
        '{^\\s$}' => [' ', "\t", "\n", "\r", "\v", "\u{A0}", "\u{2028}"],
        '{^[^0-9A-Za-z\\s]$}u' => ['x', '.', "\n", "\u{2028}"],
    ];

    /**
     * matching strings to put look-alikes into.
     */
    private const VARIED = 10;

    /**
     * @param int $strings of each kind from each pattern
     *
     * @return list<string>
     */
    public static function from(int $strings, int $seed, RegularExpression ...$patterns): array
    {
        $generator = new StringGenerator(attempts: 50, randomizer: new Randomizer(new Mt19937($seed)));
        $subjects = [];

        foreach (self::PLAIN as $plain) {
            $subjects[$plain] = true;
        }

        foreach ($patterns as $pattern) {
            $varied = false;

            foreach ([$generator->generate(...), $generator->generateNonMatching(...), $generator->generateContaining(...)] as $make) {
                for ($i = 0; $i < $strings; ++$i) {
                    try {
                        $subject = $make($pattern);
                    } catch (RegularExpressionException) {
                        // no such strings: /.*/s has none that do not match
                        break;
                    }

                    $subjects[$subject] = true;
                    // what a pattern without D lets through and its author rarely expects
                    $subjects[$subject . "\n"] = true;

                    if ($i < self::VARIED && !$varied) {
                        foreach (self::vary($subject) as $other) {
                            $subjects[$other] = true;
                        }
                    }
                }

                $varied = true;
            }
        }

        // a key such as "12" is an int by now
        return array_map(strval(...), array_keys($subjects));
    }

    /**
     * The subject with characters taken out for as long as the failure stays: the shortest found.
     *
     * @param callable(string): bool $fails
     */
    public static function shrink(string $subject, callable $fails): string
    {
        $characters = self::characters($subject);

        for ($size = intdiv(count($characters) + 1, 2); $size > 0; $size = $again ? $size : intdiv($size, 2)) {
            $again = false;

            for ($at = 0; $at < count($characters);) {
                $shorter = $characters;
                array_splice($shorter, $at, $size);

                if ($fails(implode('', $shorter))) {
                    $characters = $shorter;
                    $again = true;
                } else {
                    $at += $size;
                }
            }
        }

        return implode('', $characters);
    }

    /**
     * The subject as a PHP string in double quotes: what cannot be seen is escaped.
     */
    public static function show(string $subject): string
    {
        $shown = addcslashes($subject, "\\\"\$\n\r\t\v\f\e");

        if (preg_match('//u', $subject) === 1) {
            // also the long s and the Kelvin sign, which look like s and K
            return '"' . preg_replace_callback(
                '{\\p{C}|(?! )\\p{Z}|[\\x{17F}\\x{212A}]}u',
                static fn (array $match): string => sprintf('\\u{%X}', mb_ord($match[0], 'UTF-8')),
                $shown,
            ) . '"';
        }

        return '"' . preg_replace_callback('{[^ -~]}', static fn (array $match): string => sprintf('\\x%02X', ord($match[0])), $shown) . '"';
    }

    /**
     * The string with text around it, for a lost anchor; in the other case, for a lost or added i;
     * and with one character, and with every one of its kind, changed for a look-alike.
     *
     * @return list<string>
     */
    private static function vary(string $subject): array
    {
        $characters = self::characters($subject);
        $varied = [
            'x' . $subject,
            $subject . 'x',
            '-' . $subject,
            $subject . '-',
            "\n" . $subject,
            $subject . "\nx",
            strtolower($subject),
            strtoupper($subject),
            strtolower($subject) ^ strtoupper($subject) ^ $subject,
        ];

        foreach ($characters as $at => $character) {
            // one letter in the other case, wherever it stands
            if (ctype_alpha($character)) {
                $varied[] = implode('', array_replace($characters, [$at => $character ^ ' ']));
            }
        }

        foreach (self::LOOKALIKES as $kind => $others) {
            $places = array_keys(array_filter($characters, static fn (string $character): bool => preg_match($kind, $character) === 1));

            if ($places === []) {
                continue;
            }

            foreach ($others as $other) {
                foreach ([[$places[0]], [$places[count($places) - 1]], $places] as $changed) {
                    $varied[] = implode('', array_replace($characters, array_fill_keys($changed, $other)));
                }
            }
        }

        return $varied;
    }

    /**
     * @return list<string> code points, or bytes of what is not UTF-8
     */
    private static function characters(string $subject): array
    {
        $characters = preg_split('//u', $subject, -1, PREG_SPLIT_NO_EMPTY);

        return $characters === false ? str_split($subject) : $characters;
    }
}
