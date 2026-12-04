<?php

namespace App\Services\Generation;

/**
 * Last line of defence against invented facts in generated copy.
 *
 * Numbers, emails and URLs are the claims that hurt most when made up (prices, years, phones, customer counts).
 * Any such token in the generated text that does not appear in the verified facts is "unsupported".
 */
final class Guard
{
    /**
     * @return string[] unsupported tokens (empty = clean)
     */
    public static function unsupported(string $generated, string $allowed): array
    {
        $allowedTokens = self::tokens($allowed);
        $allowedNums = [];
        foreach ($allowedTokens as $t) {
            if (self::isNumber($t)) {
                $allowedNums[self::digits($t)] = true;
            }
        }
        $allowedDigits = self::digits($allowed);
        $allowedCompact = self::compact($allowed);

        $bad = [];
        foreach (self::tokens($generated) as $t) {
            if (self::isNumber($t)) {
                $n = self::digits($t);
                $ok = isset($allowedNums[$n]) || (strlen($n) >= 6 && str_contains($allowedDigits, $n));
            } else {
                $ok = str_contains($allowedCompact, self::compact($t));
            }
            if (! $ok) {
                $bad[$t] = true;
            }
        }

        return array_keys($bad);
    }

    /**
     * Removes every sentence that contains an unsupported token. Keys named fact_id(s) are left alone.
     */
    public static function scrub(mixed $value, array $bad): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $out[$k] = in_array($k, ['fact_ids', 'fact_id'], true) ? $v : self::scrub($v, $bad);
            }

            return $out;
        }
        if (! is_string($value)) {
            return $value;
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $value) ?: [$value];
        $keep = array_filter($sentences, fn (string $s) => ! self::containsAny($s, $bad));

        return trim(implode(' ', $keep));
    }

    private static function containsAny(string $text, array $bad): bool
    {
        foreach ($bad as $t) {
            $pattern = self::isNumber($t)
                ? '/(?<!\d)'.preg_quote($t, '/').'(?!\d)/u'
                : '/'.preg_quote($t, '/').'/iu';
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }

    /** @return string[] */
    private static function tokens(string $s): array
    {
        preg_match_all('/[\w.+-]+@[\w-]+(?:\.[\w-]+)+|https?:\/\/\S+|\d+(?:[.,]\d+)*/u', $s, $m);

        return array_values(array_unique($m[0]));
    }

    private static function isNumber(string $t): bool
    {
        return (bool) preg_match('/^\d+(?:[.,]\d+)*$/', $t);
    }

    private static function digits(string $s): string
    {
        return preg_replace('/\D+/', '', $s) ?? '';
    }

    private static function compact(string $s): string
    {
        return preg_replace('/[\s,\-().+]/u', '', mb_strtolower($s)) ?? '';
    }
}
