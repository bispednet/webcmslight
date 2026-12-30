<?php
declare(strict_types=1);

namespace App\Services\Ai;

use App\Services\Telephony\Operators;

/** Detect brand names as words, keeping the customer's network distinct from the requested one. */
final class TelephonyIntent
{
    private const NETWORKS_ONLY = ['eolo'=>'EOLO', 'linkem'=>'Linkem', 'opnet'=>'OpNet'];

    public static function brands(): array
    {
        return array_values(array_filter(array_column(Operators::all(), 'name'),
            static fn(string $brand): bool => $brand !== '' && !self::mentionsOtherNetwork($brand)));
    }

    public static function mentionsOtherNetwork(string $text): bool
    {
        return preg_match('/\b(?:eolo|linkem|opnet)\b/iu', $text) === 1;
    }

    public static function detect(string $text): array
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $found = [];
        $networks = self::brands();
        foreach (array_merge($networks, ['Vodafone'], array_values(self::NETWORKS_ONLY)) as $label) {
            $pattern = match (mb_strtolower($label, 'UTF-8')) {
                'windtre' => '(?:wind[\s-]*(?:tre|3)|w3)',
                'kena mobile' => 'kena(?:[\s-]*mobile)?',
                'very mobile' => 'very[\s-]*mobile|very(?=$|[?!.,]|\s+(?:sim|offert[ae]|tariff[ae])\b)|(?<=\bcon )very|(?<=\bda )very|(?<=\bpassare a )very|(?<=\bpasso a )very|(?<=\bho )very',
                'sky' => 'sky(?:[\s-]*(?:mobile|wifi|wi-fi))?',
                default => preg_quote($label, '~'),
            };
            if (preg_match('~(?<!\w)(?:' . $pattern . ')(?!\w)~iu', $text, $match, PREG_OFFSET_CAPTURE)) {
                $found[$match[0][1]] = $label;
            }
        }
        ksort($found);
        $current = $target = null;
        $networkOnly = false;
        foreach ($found as $offset => $brand) {
            $prefix = substr($text, 0, $offset);
            $external = in_array($brand, self::NETWORKS_ONLY, true);
            $networkOnly = $networkOnly || $external;
            $destination = preg_match('/\b(?:pass(?:o|are|aggio)\s+(?:a|ad)|switch to|towards?|verso|offert[ae](?: di)?|tariff[ae](?: di)?|(?:a|ad|to))\s*$/u', $prefix);
            // Vodafone remains a valid origin. Commercial enquiries are handled at the Fastweb desk.
            if ($brand === 'Vodafone' && !preg_match('/\b(?:ho|sono con|sono|da|uso|rete|linea|fibra|fwa|from|with|operatore)\s*$/u', $prefix)) {
                $destination = $destination || preg_match('/\b(?:vorrei|attivare|cerco|interessa|want|join)\s*$/u', $prefix)
                    || preg_match('/^\s+(?:offert[ae]|tariff[ae]|plans?|offers?)\b/u', substr($text, $offset + strlen('vodafone')));
            }
            if ($destination) {
                if (!$external) $target ??= $brand === 'Vodafone' ? 'Fastweb' : $brand;
            } elseif (!$external || preg_match('/\b(?:ho|sono con|sono|da|uso|rete|linea|fibra|fwa|from|with|operatore)\s*$/u', $prefix)) {
                $current ??= $brand;
            }
        }

        $networkOnly = $networkOnly && !$target && (!$current || in_array($current, self::NETWORKS_ONLY, true));
        $phone = preg_match('/\b(?:telefon[oi]|smartphone|cellular[ei]|iphone|galaxy|phone|handset)\b/u', $text);
        $mobile = preg_match('/\b(?:(?:e-?)?sim|telefonia|giga|mobile data|rete mobile|dati mobili|mobile phone)\b/u', $text);
        $fixed = preg_match('/\b(?:fwa|fibra|adsl|ftth|fttc|wi-?fi|banda larga|router|modem|internet casa)\b/u', $text);
        $other = preg_match('/\b(?:bollett[ae]|luce|gas|energia|kwh|elettric[ao]|elettricit[àa]|electricity)\b/u', $text);
        $type = null;
        if (($phone || ($found && !$other && !$fixed)) && preg_match('/\b(?:a rate|in \d+ rate|rateizz\w*|finanziamento|instal{1,2}ments?|monthly payments?)\b/u', $text)) {
            $type = 'phone_installments';
        } elseif (preg_match('/\b(?:portabilit[àa]|mnp|portability|(?:tenere|mantenere|conservare|trasferire|portare|tenendo|mantenendo|senza cambiare|senza perdere|keep|port)\s+(?:(?:il|lo|mio|stesso|my|same|phone) ){0,3}(?:numero|number))\b/u', $text)
            || (!$fixed && (($target && preg_match('/\b(?:passo|passare|passaggio|switch|da|from)\b/u', $text)) || preg_match('/\b(?:cambio|cambiare)\s+(?:gestore|operatore)\b/u', $text)))) {
            $type = 'portability';
        } elseif (!$fixed && (!$other || $mobile) && (preg_match('/\b(?:tariff[ae]|piano (?:mobile|telefonico)|phone plan|mobile plans?|sim only)\b/u', $text)
            || (($found || $mobile) && preg_match('/\b(?:offert[ae]|promozion[ei]|prezz[io]|costi?|quanto costa|plans?|offers?|price|attivare|nuova)\b/u', $text)))) {
            $type = 'mobile_plan';
        } elseif (!$other && preg_match('/\b(?:(?:quali|che)\s+(?:operatori|gestori)|(?:operatori|gestori)\s+(?:mobili|telefonici|disponibili|trattate|avete|seguite)|(?:which|what)\s+(?:mobile )?(?:networks|providers|carriers))\b/u', $text)) {
            $type = 'mobile_brands';
        } elseif ($networkOnly && !$fixed && !preg_match('/\b(?:lenta|lento|lag|ping|problema|guasto)\b/u', $text)) {
            $type = 'current_network';
        } elseif (($found || preg_match('/\b(?:(?:e-?)?sim|telefonia)\b/u', $text)) && !$fixed && !$other && !preg_match('/\b(?:lenta|lento|lag\w*|ping|problema|guasto|non va|gaming|gioco|internet|ripar\w*|rotto|rotta|giga)\b/u', $text)) {
            $type = 'mobile_info';
        }
        return ['operator'=>$current, 'requested_operator'=>$target, 'request_type'=>$type, 'network_only'=>$networkOnly,
            'signal'=>(bool)($found || $mobile || $type)];
    }

    public static function mobileRequest(?string $type): bool
    {
        return in_array($type, ['mobile_info','mobile_plan','portability','phone_installments','current_network','mobile_brands'], true);
    }

    public static function guidance(string $type, string $locale, int $turn = 1, array $facts = []): string
    {
        $en = $locale === 'en';
        if ($turn > 1) {
            return $en ? 'Would you like to check the details with the shop on WhatsApp?' : 'Vuoi verificare i dettagli con il negozio su WhatsApp?';
        }
        $path = Operators::path($locale);
        if ($type === 'mobile_brands') {
            $brands = implode(', ', self::brands());
            return $en ? "At Bisped we can advise you on {$brands}. Do you need a mobile plan or home internet? {$path}"
                : "Da Bisped ti consigliamo su {$brands}. Ti interessa una SIM o la linea di casa? {$path}";
        }
        if (($facts['requested_operator'] ?? null) === 'Fastweb' && $type !== 'phone_installments') {
            $path = Operators::path($locale, 'fastweb');
            return $en ? "We can check the terms at the Fastweb desk at Bisped. Would you like an in-store consultation? {$path}"
                : "Verifichiamo la tua richiesta al banco Fastweb di Bisped. Vuoi fissare un appuntamento in negozio? {$path}";
        }
        if ($type === 'portability' && !empty($facts['operator'])) {
            if (!empty($facts['requested_operator'])) {
                return $en ? "The shop can check number transfer terms. Do you have any remaining instalments? {$path}"
                    : "Il negozio può verificare le condizioni di portabilità. Hai ancora rate in corso? {$path}";
            }
            return $en ? "The shop can check number transfer terms. Do you have a new provider in mind? {$path}"
                : "In negozio possiamo verificare le condizioni di portabilità. Hai già in mente il nuovo gestore? {$path}";
        }
        return match ($type) {
            'phone_installments' => $en
                ? "The shop can check the deposit, instalments and total cost. Which model are you considering? {$path}#dispositivi"
                : "In negozio possiamo verificare anticipo, rate e costo totale. Che modello ti interessa? {$path}#dispositivi",
            'portability' => $en
                ? "We can check the conditions for keeping your number. Which network are you moving from? {$path}"
                : "Possiamo verificare le condizioni per mantenere il numero. Da quale operatore arrivi? {$path}",
            'current_network' => $en
                ? "At Bisped we can review alternatives to your current plan. What would you like to change? {$path}"
                : "Da Bisped possiamo valutare alternative al piano attuale. Cosa vuoi cambiare? {$path}",
            default => $en
                ? "At Bisped we can check current plans and activation costs. Do you need a new SIM or want to keep your number? {$path}"
                : "Al banco Bisped verifichiamo canone e costi di attivazione. Ti serve una nuova SIM o vuoi mantenere il numero? {$path}",
        };
    }
}
