<?php
declare(strict_types=1);

namespace App\Services\Ai;

use App\Core\Container;
use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Marketing\StoreCopy;
use InvalidArgumentException;
use PDO;

final class VerifiedKnowledge
{
    public const SECTORS = ['tlc'=>'Telefonia e fibra','energia'=>'Energia','it'=>'Informatica','ai'=>'AI','assistenza'=>'Assistenza','altro'=>'Altro'];
    public function __construct(private PDO $db) {}

    /** Import never approves a source. Identical reimports preserve review history. */
    public function draft(array $data): int
    {
        $v = [];
        foreach (['url'=>500,'title'=>180,'keywords'=>500,'content'=>1000,'origin'=>10,'locale'=>2,'sector'=>50] as $name=>$max) {
            $value = is_string($data[$name] ?? null) ? trim($data[$name]) : '';
            if ($value === '' || mb_strlen($value) > $max) throw new InvalidArgumentException("Campo mancante o troppo lungo ($name).");
            $v[$name] = $value;
        }
        if (!isset(self::SECTORS[$v['sector']]) || !in_array($v['origin'],['manual','social','offer'],true)
            || !in_array($v['locale'],['it','en'],true) || !str_starts_with($v['url'],'https://')
            || !filter_var($v['url'],FILTER_VALIDATE_URL) || parse_url($v['url'],PHP_URL_USER) !== null) {
            throw new InvalidArgumentException('Controlla settore, lingua, origine e URL pubblico HTTPS.');
        }
        if (!array_filter(explode(',',$v['keywords']),fn($k)=>mb_strlen(trim($k))>=3)) throw new InvalidArgumentException('Usa almeno una frase chiave di tre caratteri.');
        foreach (['valid_from','valid_until'] as $date) {
            $raw = $data[$date] ?? '';
            if (!$raw) { $v[$date] = null; continue; }
            $at = is_string($raw) ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw) : false;
            if (!$at || $at->format('Y-m-d\TH:i') !== $raw) throw new InvalidArgumentException('Data non valida.');
            $v[$date] = $at->format('Y-m-d H:i:s');
        }
        if (($v['origin']==='offer' || preg_match('/€|\beuro\b|promozion|offert[ae]|\bdiscount\b/ui',$v['content']))
                && (!$v['valid_until'] || !$v['valid_from'])) throw new InvalidArgumentException('Indica entrambe le date per le offerte.');
        if ($v['valid_until'] && $v['valid_from'] && $v['valid_until'] <= $v['valid_from']) throw new InvalidArgumentException('Controlla la scadenza.');
        $ref = hash('sha256',$v['sector']."\n".$v['url']."\n".$v['title']);
        $hash = hash('sha256',json_encode($v,JSON_THROW_ON_ERROR));
        $q = $this->db->prepare("SELECT id,content_hash FROM ai_knowledge_sources WHERE source_type='manual' AND source_ref=? AND locale=? FOR UPDATE");
        $q->execute([$ref,$v['locale']]);
        $row = $q->fetch();
        if ($row && hash_equals($row['content_hash'],$hash)) return (int)$row['id'];
        $this->db->prepare("INSERT INTO ai_knowledge_sources(source_type,source_ref,title,content_hash,locale,is_active)
            VALUES('manual',?,?,?,?,0) ON DUPLICATE KEY UPDATE content_hash=VALUES(content_hash),is_active=0")
            ->execute([$ref,$v['title'],$hash,$v['locale']]);
        $id = $row ? (int)$row['id'] : (int)$this->db->lastInsertId();
        $this->db->prepare('DELETE FROM ai_knowledge_chunks WHERE source_id=?')->execute([$id]);
        $this->db->prepare('INSERT INTO ai_knowledge_chunks(source_id,content,keywords) VALUES(?,?,?)')
            ->execute([$id,$v['content'],$v['keywords']]);
        $this->db->prepare("INSERT INTO knowledge_reviews(source_id,origin,sector,url,valid_from,valid_until)
            VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE state='draft',origin=VALUES(origin),
            valid_from=VALUES(valid_from),valid_until=VALUES(valid_until),reviewed_by=NULL,reviewed_at=NULL")
            ->execute([$id,$v['origin'],$v['sector'],$v['url'],$v['valid_from'],$v['valid_until']]);
        return $id;
    }

    public function review(int $id, string $hash, int $admin, bool $approve): void
    {
        $sql = "UPDATE knowledge_reviews r JOIN ai_knowledge_sources s ON s.id=r.source_id
            SET r.state=?,r.reviewed_by=?,r.reviewed_at=NOW(),s.is_active=? WHERE s.id=? AND s.content_hash=?";
        if ($approve) $sql .= ' AND (r.valid_until IS NULL OR r.valid_until>NOW())';
        $q=$this->db->prepare($sql);
        $q->execute([$approve?'approved':'withdrawn',$admin,(int)$approve,$id,$hash]);
        if (!$q->rowCount()) throw new InvalidArgumentException('Fonte cambiata, scaduta o già aggiornata. Ricarica la pagina.');
    }

    public function answer(string $text, string $locale): ?string
    {
        $en = $locale==='en';
        $unknown = $en ? 'I can’t confirm these terms. Would you like to check them with Bisped on WhatsApp?' :
            'Non posso confermare queste condizioni. Vuoi verificarle con Bisped su WhatsApp?';
        if (preg_match('/\b(?:sku|codice prodotto|product code)\s*[:#-]?\s*([\w.-]{2,120})/iu',$text,$m)) {
            $config = CatalogPricing::configuration($this->db,(array)(Container::get('config',[])['catalog'] ?? []));
            $visible = CatalogSaleGuard::visibilitySql($this->db,$config);
            $q = $this->db->prepare("SELECT * FROM products WHERE sku=? AND $visible LIMIT 2");
            $q->execute([rtrim($m[1],'.')]);
            $rows = $q->fetchAll();
            if (count($rows)!==1 || CatalogSaleGuard::reason($rows[0],$config)!==null) return $unknown;
            $p = $rows[0];
            return $p['name'].' · '.number_format(CatalogPricing::effectivePrice($p),2,$en?'.':',','').' € · '.
                ($en?'In stock':'Disponibile').' https://bisped.net'.($en?'/en':'').'/products/'.rawurlencode($p['slug']);
        }
        $q = $this->db->prepare("SELECT s.title,k.keywords,k.content,r.sector,r.url,r.valid_until,
            (s.is_active=1 AND r.state='approved' AND (r.valid_from IS NULL OR r.valid_from<=NOW())
                AND (r.valid_until IS NULL OR r.valid_until>NOW())) AS current_offer
            FROM knowledge_reviews r JOIN ai_knowledge_sources s ON s.id=r.source_id
            JOIN ai_knowledge_chunks k ON k.source_id=s.id WHERE s.locale=? AND r.state<>'draft'");
        $q->execute([$locale]);
        $matches = [];
        $request = preg_match('/prezz|offert|promozion|tariff|disponibil|quant[oae] costa|price|deal\b|stock\b|discount|offer|how much/iu',$text);
        foreach ($q as $row) {
            foreach (explode(',',$row['keywords']) as $phrase) {
                $phrase = trim($phrase);
                if (mb_strlen($phrase)<3 || !preg_match('/(?<!\w)'.preg_quote($phrase,'/').'(?!\w)/iu',$text)) continue;
                $request = true;
                if ($row['current_offer'] && !TelephonyIntent::mentionsOtherNetwork($row['title'].' '.$row['content'])) $matches[]=$row;
                break;
            }
        }
        $mobile = TelephonyIntent::detect($text);
        if ($mobile['network_only'] && $request) return TelephonyIntent::guidance('current_network', $locale);
        if (count($matches)!==1) {
            if (!$request) return null;
            if ($mobile['request_type'] !== null) {
                return TelephonyIntent::guidance($mobile['request_type'], $locale, 1, $mobile);
            }
            $lead = (new LeadExtractor(new NeedClassifier()))->extract($text);
            return ResponseComposer::consultation($lead, $locale) ?? $unknown;
        }
        $row = $matches[0];
        $end = $row['valid_until'] ? ($en ? ' Until ' : ' Fino al ').substr($row['valid_until'],0,16).'.' : '';
        $answer = $row['content'].$end.($en?' Source · ':' Fonte · ').$row['title'];
        if (StoreCopy::redirectsAway($answer) || preg_match('/\bvodafone\b/iu', $answer)) {
            return $row['sector'] === 'tlc' ? TelephonyIntent::guidance($mobile['request_type'] ?? 'mobile_info', $locale, 1, $mobile) : $unknown;
        }

        // Reviewed URLs stay available to staff. Only genuine Bisped pages are customer destinations.
        if (in_array(strtolower((string)parse_url($row['url'], PHP_URL_HOST)), ['bisped.net','www.bisped.net'], true)
            && !StoreCopy::redirectsAway($row['url'])) {
            return $answer.' '.$row['url'];
        }
        return $answer.($en ? ' · Check the details in store at Bisped.' : ' · Verifica i dettagli al banco Bisped.');
    }
}
