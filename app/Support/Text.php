<?php

namespace App\Support;

/** Small text helpers used to compare facts and verify evidence. */
final class Text
{
    public static function digits(string $s): string
    {
        return preg_replace('/\D+/', '', $s) ?? '';
    }

    /** Lowercase, letters/digits only, single spaces. */
    public static function squash(string $s): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($s)) ?? '');
    }

    /** Canonical form of a value so "+91 98765 43210" and "098765-43210" count as the same phone. */
    public static function norm(string $field, string $value): string
    {
        $v = trim($value);

        return match ($field) {
            'phone', 'whatsapp' => (substr(self::digits($v), -10) ?: self::squash($v)),
            'email' => mb_strtolower($v),
            default => self::squash($v),
        };
    }

    /** Is $needle (an evidence quote) really present in $haystack? Punctuation/case/spacing insensitive. */
    public static function contains(string $haystack, string $needle): bool
    {
        $n = self::squash($needle);
        if ($n === '') {
            return false;
        }
        $h = self::squash($haystack);
        if (str_contains($h, $n)) {
            return true;
        }

        // Long quotes: tolerate a slightly altered tail.
        return mb_strlen($n) > 50 && str_contains($h, mb_substr($n, 0, 50));
    }

    /** 0-100 similarity between two business names, ignoring "Pvt Ltd" style noise. */
    public static function nameScore(string $a, string $b): float
    {
        $strip = function (string $s): string {
            $s = self::squash($s);
            $s = preg_replace('/\b(the|pvt|private|ltd|limited|llp|co|company|inc)\b/u', ' ', $s) ?? $s;

            return trim(preg_replace('/\s+/', ' ', $s) ?? $s);
        };
        similar_text($strip($a), $strip($b), $pct);

        return (float) $pct;
    }
}
