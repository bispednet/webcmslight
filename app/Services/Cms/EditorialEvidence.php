<?php
declare(strict_types=1);

namespace App\Services\Cms;

/** Conservative preflight checks. Human review still covers attribution and meaning. */
final class EditorialEvidence
{
    /** Prefer a complete sentence, then a word boundary. Input is decoded plain text. */
    public static function excerpt(string $text, int $limit = 260): string
    {
        $text = trim((string)preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text, 'UTF-8') <= $limit) {
            return $text;
        }
        $prefix = mb_substr($text, 0, $limit + 1, 'UTF-8');
        if (preg_match('/^(.+[.!?][»”"]?)(?= )/u', $prefix, $match)) {
            return $match[1];
        }
        $words = rtrim((string)preg_replace('/\S+$/u', '', mb_substr($text, 0, $limit, 'UTF-8')), " ,;:-");
        return $words === '' ? '' : $words . '…';
    }

    /** Repair previous 260-character auto-cuts at render time, preserving edited copy. */
    public static function lead(array $post, bool $english): string
    {
        $suffix = $english && trim((string)($post['snippet_en'] ?? '')) !== '' ? '_en' : '';
        $stored = (string)($post['snippet' . $suffix] ?? '');
        if (!empty($post['auto_generated']) && mb_strlen($stored, 'UTF-8') === 260
            && preg_match('~<p\b[^>]*>(.*?)</p>~isu', (string)($post['content_html' . $suffix] ?? ''), $p)) {
            $intro = html_entity_decode(strip_tags($p[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $intro = trim((string)preg_replace('/\s+/u', ' ', $intro));
            if (str_starts_with($intro, $stored)) {
                return self::excerpt($intro);
            }
        }
        return $stored;
    }

    /** Thirty daily cycles allow for infrequent feeds without reviving old launches. */
    public static function currentNews(?string $date, string $today): bool
    {
        $cutoff = (new \DateTimeImmutable($today))->modify('-30 days')->format('Y-m-d');
        return $date !== null && $date >= $cutoff && $date <= $today;
    }

    /** Narrow, bilingual rejection rules. They supplement human review. */
    public static function safeDraft(string $html, ?string $sourceDate, string $today): bool
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = mb_strtolower((string)preg_replace('/\s+/u', ' ', $text), 'UTF-8');
        $testimony = '~\b(?:abbiamo (?:provato|testato|riscontrato)|(?:vediamo|osserviamo) (?:spesso|ogni giorno|che)|'
            . 'i nostri clienti (?:ci )?(?:dicono|riferiscono)|we (?:often see|observe|tested|have tested)|our customers (?:tell us|report))\b~u';
        if (preg_match($testimony, $text)
            || preg_match('~\b(?:sospendete|iniziate|modificate|interrompete|change|start|stop) (?:la |il |your |a )?(?:terapia|cura|farmaco|treatment|medication)\b~u', $text)) {
            return false;
        }
        if (preg_match('~\b(?:apne[ae]|diagnos\w*|clin[iy]\w*|salute|health|cpap)\b~u', $text)
            && preg_match('~\b(?:terapi\w*|trattament[io]|treatments?|prescri\w*|post[- ](?:infortunio|injury)|'
                . 'fragilit[àa]|frailty|cpap|notti consecutive|consecutive nights|monitoraggio continuo|continuous (?:wrist )?monitoring)\b~u', $text)) {
            return false;
        }
        // Old/undated announcements are not evidence of live preorders or future launches.
        if ($sourceDate === null || $sourceDate < $today) {
            return !preg_match('~\b(?:pre[- ]?ordin[ei]|pre[- ]?orders?|arriver[àa]|arriveranno|sar[àa] disponibile|'
                . 'saranno disponibili|will (?:arrive|be available|hit shelves)|(?:on shelves|in uscita) (?:il )?\d)\b~u', $text);
        }
        return true;
    }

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
