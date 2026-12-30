<?php
declare(strict_types=1);

namespace App\Services\Cms;

/** Conservative preflight checks. Human review still covers attribution and meaning. */
final class EditorialEvidence
{
    public static function relevant(string $text, array $keywords): bool
    {
        if (!$keywords) {
            return true;
        }
        foreach ($keywords as $keyword) {
            $keyword = trim((string)$keyword);
            if ($keyword === '') {
                continue;
            }
            // ROG, TIM, SIM and other short labels must not match fragments of unrelated words.
            $term = preg_quote($keyword, '~');
            if (preg_match('~(?<!\pL)' . $term . (mb_strlen($keyword, 'UTF-8') <= 3 ? '(?!\pL)' : '') . '~iu', $text)) {
                return true;
            }
        }
        return false;
    }

    public static function measurableOffer(string $text): bool
    {
        return self::amounts($text) !== []
            || preg_match('/\d+(?:[,.]\d+)?\s*(?:gb|giga|[gm]bps|[gm]bit\/s|kwh|smc)\b/iu', $text) === 1;
    }

    /** Do not let the translation introduce prices or percentages either. */
    public static function supported(string $source, string $italian, string $english): bool
    {
        $claims = static function (string $html): array {
            $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            preg_match_all('~\b(ios|ipados|macos|watchos|visionos|tvos|android|windows)\s+(\d+(?:\.\d+)*)\b~iu',
                $text, $matches, PREG_SET_ORDER);
            $versions = array_map(static fn(array $m) => strtolower($m[1]) . '-' . $m[2], $matches);
            return array_merge(self::amounts($html), $versions);
        };
        $it = $claims($italian);
        $en = $claims($english);
        return !array_diff($it, $claims($source)) && !array_diff($en, $it) && !array_diff($it, $en);
    }

    private static function amounts(string $html): array
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $currency = '(?:[€$£]|(?<!\pL)(?:eur(?:os?)?|usd|gbp)(?!\pL))';
        $number = '\d+(?:[.,]\d+)*';
        preg_match_all('~(' . $currency . ')\s*(' . $number . ')|(' . $number . ')\s*(' . $currency . '|%|\bper\s+cento\b|\bpercent\b)~iu',
            $text, $matches, PREG_SET_ORDER);
        $amounts = [];
        foreach ($matches as $match) {
            $unit = match (strtolower($match[1] ?: $match[4])) {
                '€', 'eur', 'euro', 'euros' => 'EUR',
                '£', 'gbp' => 'GBP',
                '$', 'usd' => 'USD',
                default => '%',
            };
            $value = $match[1] !== '' ? $match[2] : $match[3];
            // Normalize decimal commas and grouping marks without floating-point rounding.
            if (preg_match('/^(\d{1,3})(?:[,.]\d{3})+[,.]\d{1,2}$/', $value)) {
                $value = preg_replace('/[,.](?=\d{3}[.,])/', '', $value);
            }
            $value = str_replace(',', '.', $value);
            if (preg_match('/^\d+\.\d{1,2}$/', $value)) {
                $value = rtrim(rtrim($value, '0'), '.');
            }
            $amounts[] = $unit . $value;
        }
        return array_unique($amounts);
    }
}
