<?php
declare(strict_types=1);

namespace App\Services\Telephony;

use App\Support\I18n;

/** Apply the shop's link policy to a public copy of the article. The editorial source stays intact. */
final class ProviderLinks
{
    private const ENERGY = [
        'irenlucegas.it'=>'Iren', 'irenenergia.it'=>'Iren', 'gruppoiren.it'=>'Iren', 'irenmercato.it'=>'Iren',
        'enel.it'=>'Enel', 'enel.com'=>'Enel', 'enelenergia.it'=>'Enel',
        'eniplenitude.com'=>'Plenitude', 'eniplenitude.it'=>'Plenitude', 'plenitude.it'=>'Plenitude',
        'enigaseluce.com'=>'Eni gas e luce', 'edisonenergia.it'=>'Edison Energia', 'edison.it'=>'Edison',
        'heracomm.it'=>'Hera Comm', 'gruppohera.it'=>'Gruppo Hera', 'acea.it'=>'Acea', 'aceaenergia.it'=>'Acea Energia',
        'gruppoacea.it'=>'Gruppo Acea', 'magisenergia.it'=>'Magis Energia',
        'dufercoenergia.com'=>'Duferco Energia', 'dufercoenergia.it'=>'Duferco Energia',
        'optimaitalia.com'=>'Optima Italia', 'optimaitalia.it'=>'Optima Italia',
        'octopusenergy.it'=>'Octopus Energy', 'a2aenergia.eu'=>'A2A Energia', 'a2a.eu'=>'A2A', 'a2a.it'=>'A2A',
        'gruppoa2a.it'=>'A2A', 'sorgenia.it'=>'Sorgenia', 'ilportaleofferte.it'=>'Il Portale Offerte',
        'mira.bisped.net'=>'MIRA',
    ];
    private const ENERGY_TERMS = '~\b(?:energia elettrica|luce e gas|bollett[ae]|(?:offert[ae]|fornitur[ae]|tariff[ae]) (?:luce|gas|energia)|(?:electricity|energy|gas) (?:bills?|plans?|prices?|tariffs?))\b~iu';

    private array $phone = [];
    private array $topics = [];

    public function __construct(private string $headline)
    {
        foreach (Operators::all() as $brand) {
            foreach ($brand['domains'] as $domain) $this->phone[$domain]=$brand['name'];
        }
        // Attribute a legacy source to its actual publisher, not the current provider in the shop.
        $this->phone['vodafone.it']='Vodafone';
        if (preg_match(self::ENERGY_TERMS,$headline)) $this->topics['/energia']=true;
        if (preg_match('~\b(?:telefonia|portabilità|offert[ae] (?:mobile|fibra|sim)|mobile plans?|sim cards?|number portability)\b~iu',$headline)) {
            $this->topics['/telefonia']=true;
        }
    }

    /** Return the publisher for a provider URL and remember the corresponding local advice page. */
    public function publisher(string $url): ?string
    {
        $parts=parse_url(trim($url));
        $host=strtolower(rtrim($parts['host'] ?? '','.'));
        if (!$host) return null;
        while (str_contains($host,'.')) {
            if (in_array($host,['tg24.sky.it','sport.sky.it'],true)) return null;
            if (isset(self::ENERGY[$host])) {
                $this->topics['/energia']=true;
                return self::ENERGY[$host];
            }
            if (isset($this->phone[$host])) {
                $context=$this->headline.' '.$parts['host'].' '.str_replace('_',' ',rawurldecode($parts['path'] ?? ''));
                $energy=in_array($host,['tim.it','fastweb.it','windtre.it'],true)
                    && preg_match('~\b(?:energia|luce|gas|lucegas|bollett[ae]|electricity|energy)\b~iu',$context);
                $this->topics[$energy?'/energia':'/telefonia']=true;
                return $this->phone[$host];
            }
            $host=substr($host,strpos($host,'.')+1);
        }
        return null;
    }

    /** Input has already passed through HtmlSanitizer. Keep the wording, never retarget a source citation. */
    public function content(string $html): string
    {
        if (!preg_match('~\.[a-z]{2}~i',$html)) return $html;
        $text=function(string $value): string {
            return preg_replace_callback('~(?<![\w.@-])(?:(?:https?:)?//)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?::\d+)?(?:[/?#][^\s<>"\']*)?~iu',
                function(array $m): string {
                    $url=$m[0];
                    $trimmed=rtrim($url,'.,;:!?)');
                    $name=$this->publisher(str_contains($trimmed,'//')?$trimmed:'//'.$trimmed);
                    return $name===null?$url:$name.substr($url,strlen($trimmed));
                },$value) ?? $value;
        };
        if (!class_exists(\DOMDocument::class)) {
            // Sanitizer fallback on hosts without ext-dom. Remove only provider href attributes.
            $html=preg_replace_callback('~\shref\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i',function(array $m): string {
                return $this->publisher(html_entity_decode(trim($m[1],'"\' '),ENT_QUOTES|ENT_HTML5,'UTF-8'))!==null?'':$m[0];
            },$html) ?? $html;
            return preg_replace_callback('~<[^>]*>(*SKIP)(*F)|[^<]+~',static function(array $m) use ($text): string {
                return htmlspecialchars($text($m[0]),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8',false);
            },$html) ?? $html;
        }
        $doc=new \DOMDocument('1.0','UTF-8');
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $body=$doc->getElementsByTagName('body')->item(0);
        if (!$body) return '';
        $changed=false;
        foreach (iterator_to_array($body->getElementsByTagName('a')) as $link) {
            if ($this->publisher($link->getAttribute('href'))===null) continue;
            while ($link->firstChild) $link->parentNode->insertBefore($link->firstChild,$link);
            $link->parentNode->removeChild($link);
            $changed=true;
        }
        foreach ((new \DOMXPath($doc))->query('.//text()',$body) as $node) {
            $value=$text($node->nodeValue);
            if ($value===$node->nodeValue) continue;
            $node->nodeValue=$value;
            $changed=true;
        }
        if (!$changed) return $html;
        $result='';
        foreach ($body->childNodes as $node) $result.=$doc->saveHTML($node);
        return $result;
    }

    public function actions(string $locale): array
    {
        $links=[];
        foreach ($this->topics as $topic=>$_) {
            $links[I18n::localizedUrl($topic,$locale)]=$topic==='/energia'
                ? ($locale==='en'?'Energy advice in Piombino':'Consulenza energia a Piombino')
                : ($locale==='en'?'Mobile advice in Piombino':'Consulenza telefonia a Piombino');
        }
        return $links;
    }
}
