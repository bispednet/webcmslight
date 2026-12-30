<?php
declare(strict_types=1);

namespace App\Services\Marketing;

/** Keep source URLs in the editorial record, not in generated customer copy. */
final class StoreCopy
{
    public static function redirectsAway(string $text): bool
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Keep first-party navigation, including the verified catalogue item link.
        $text = preg_replace('~(?<![\w.@-])(?:https://)?(?:www\.)?bisped\.net(?=/|\s|$)~iu', '', $text) ?? $text;
        if (preg_match('~(?:https?:)?//|\bwww\.|\b[\pL\d-]+\.(?:it|com|net|org|io|eu|co|me|app|info|energy|shop)\b~iu', $text)) {
            return true;
        }

        // Include plain-text referrals, even when the link itself was stripped from HTML.
        return (bool)preg_match('~\b(?:mira|comparator[ei]|portale\s+offerte|comparison\s+(?:site|tool|website))\b'
            . '|\b(?:sito|portale|app|website)\s+(?!(?:di |del |ufficiale di )?bisped\b)(?:ufficiale|dell|del|di|tim|fastweb|sky|windtre|iliad|kena|very|vodafone)\b'
            . '|\b(?:contact|call|visit|check|go to|contatta\w*|chiama\w*|rivolg\w*|visita\w*|consulta\w*|vai su|scrivi a)\b'
            . '[^.!?\n]{0,40}\b(?:operatore|gestore|fornitore|provider|carrier|supplier|tim|fastweb|sky|windtre|iliad|kena|very mobile|vodafone|enel|eni|plenitude|edison|iren|a2a|sorgenia|hera|acea|duferco|octopus)\b'
            . '|/(?:mobile-services|telefonia)/vodafone\b~iu', $text);
    }
}
