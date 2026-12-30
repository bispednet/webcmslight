<?php
declare(strict_types=1);

namespace App\Services\Telephony;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use PDOException;

final class Offers
{
    public const KINDS = ['offer'=>'Offerta', 'installment'=>'Acquisto a rate'];
    public const FILTERS = [''=>'Tutti gli stati','draft'=>'Bozze','published'=>'Pubblicate',
        'scheduled'=>'Programmate','expiring'=>'In scadenza entro 7 giorni','expired'=>'Scadute','withdrawn'=>'Ritirate'];
    public const TEXTS = ['title'=>'Titolo', 'description'=>'Cosa comprende', 'requirements'=>'Requisiti, condizioni e costi'];
    private const MODIFIED = 'La scheda è cambiata. Riaprila e verifica la versione aggiornata.';
    public function __construct(private PDO $db) {}

    private static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
    }

    public static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    public static function label(array $row): string
    {
        $today = self::today();
        if ($row['state'] === 'withdrawn') return 'Ritirata';
        if ($row['valid_until'] < $today) return 'Scaduta';
        if ($row['state'] === 'draft') return 'Bozza';
        return $row['valid_from'] > $today ? 'Programmata' : 'Pubblicata';
    }

    public static function official(string $operator, string $url, bool $home = false): bool
    {
        if ($home) {
            $site = Operators::all()[$operator]['url'] ?? '';
            return $site !== '' && rtrim($site,'/') === rtrim($url,'/');
        }
        if (strlen($url)>1000 || !filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[\x00-\x20\\\\]/', $url)) return false;
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])
            || trim($parts['path'] ?? '', '/') === '') return false;
        $host = strtolower($parts['host'] ?? '');
        if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) return false;
        foreach (Operators::all()[$operator]['domains'] ?? [] as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) return true;
        }
        return false;
    }

    public static function total(array $row): int
    {
        return (int)$row['monthly_cents'] * (int)$row['months'] + (int)$row['upfront_cents'];
    }

    /** Public projection only. Validity is evaluated at read time, without a scheduled job. */
    public function current(string $locale, ?string $operator = null): array
    {
        $brands=Operators::all();
        if (!in_array($locale, ['it','en'], true) || ($operator !== null && !isset($brands[$operator]))) return [];
        try {
            $stmt = $this->db->prepare("SELECT * FROM telephony_offers WHERE state='approved'
                AND approved_by IS NOT NULL AND checked_at IS NOT NULL AND ? BETWEEN valid_from AND valid_until"
                . ($operator !== null ? ' AND operator_slug=?' : '') . ' ORDER BY valid_until, id');
            $stmt->execute($operator === null ? [self::today()] : [self::today(),$operator]);
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') return []; // The public landing page also works before migration 007.
            throw $e;
        }
        // Keep the shop's operator order, then the earliest deadline for each operator.
        $byOperator = array_fill_keys(array_keys($brands), []);
        foreach ($stmt as $row) {
            $slug=$row['operator_slug'];
            $private = ($row['internal_ref'] ?? '') !== '';
            if (!isset($brands[$slug]) || $row['title_'.$locale] === '' || ($private && empty($row['document_verified_at']))
                || !self::official($slug, $row['source_url'], $private)) continue;
            foreach (self::TEXTS as $field=>$_) {
                if (!Operators::allowsCopy($slug,$row[$field.'_'.$locale])) continue 2;
            }
            $byOperator[$slug][] = [
                'reference'=>substr(hash('sha256',$row['operator_slug'].'/'.$row['code'].'/'.$row['revision']),0,16),
                'operator'=>$row['operator_slug'], 'kind'=>$row['kind'], 'title'=>$row['title_'.$locale],
                'description'=>$row['description_'.$locale], 'requirements'=>$row['requirements_'.$locale],
                'monthly_cents'=>(int)$row['monthly_cents'], 'upfront_cents'=>(int)$row['upfront_cents'],
                'months'=>(int)$row['months'], 'total_cents'=>self::total($row),
                'source_kind'=>$private?'in_store':'website',
                'valid_from'=>$row['valid_from'], 'valid_until'=>$row['valid_until'], 'checked_at'=>$row['checked_at'],
            ];
        }
        return array_merge(...array_values($byOperator));
    }

    public function listing(array $params): array
    {
        $brands=array_map(static fn(array $entry): string=>$entry['name'],Operators::all());
        foreach ($this->db->query("SELECT slug,name FROM telephony_operators WHERE state<>'active' ORDER BY name") as $entry) {
            $brands[$entry['slug']]=$entry['name'].' · non attivo';
        }
        $operator=is_string($params['operator'] ?? null) && isset($brands[$params['operator']]) ? $params['operator'] : '';
        $state=is_string($params['state'] ?? null) && isset(self::FILTERS[$params['state']]) ? $params['state'] : '';
        $predicates=[
            ''=>'1', 'draft'=>"state='draft' AND valid_until>=today",
            'published'=>"state='approved' AND today BETWEEN valid_from AND valid_until",
            'scheduled'=>"state='approved' AND valid_from>today",
            'expiring'=>"state='approved' AND valid_until BETWEEN today AND DATE_ADD(today,INTERVAL 7 DAY)",
            'expired'=>"state<>'withdrawn' AND valid_until<today", 'withdrawn'=>"state='withdrawn'",
        ];
        $from=' FROM telephony_offers CROSS JOIN (SELECT CAST(? AS DATE) AS today) d WHERE '
            .($operator!==''?'operator_slug=?':'1');
        $values=$operator!=='' ? [self::today(),$operator] : [self::today()];
        $stmt=$this->db->prepare("SELECT SUM({$predicates[$state]}),SUM({$predicates['draft']}),SUM({$predicates['expiring']})".$from);
        $stmt->execute($values);
        [$total,$drafts,$expiring]=array_map('intval',$stmt->fetch(PDO::FETCH_NUM));
        $last=max(1,(int)ceil($total/20));
        $page=min($last,max(1,(int)($params['page'] ?? 1)));
        $offset=($page-1)*20;
        $stmt=$this->db->prepare('SELECT id,operator_slug,code,title_it,kind,months,monthly_cents,upfront_cents,state,valid_from,valid_until'
            .$from." AND ({$predicates[$state]}) ORDER BY (state='withdrawn' OR valid_until<today), state, valid_until, id DESC LIMIT 20 OFFSET $offset");
        $stmt->execute($values);
        $items=$stmt->fetchAll();
        return compact('items','page','offset','last','total','drafts','expiring','operator','state','brands');
    }

    public function find(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM telephony_offers WHERE id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: throw new InvalidArgumentException('Offerta non trovata.');
    }

    /** Fixed ordered column list for both manual entry and imports. Monetary fields are integer euro cents. */
    public static function normalize(array $data): array
    {
        $string = static fn(string $key): string => is_string($data[$key] ?? null) ? trim($data[$key]) : '';
        $operator = $string('operator_slug');
        $code = $string('code');
        $kind = $string('kind');
        if (!isset(Operators::all()[$operator], self::KINDS[$kind])) throw new InvalidArgumentException('Verifica operatore e tipo di offerta.');
        if (!preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $code)) throw new InvalidArgumentException('Usa un codice breve con lettere minuscole, numeri, trattini o trattini bassi.');
        $row = ['operator_slug'=>$operator,'code'=>$code,'kind'=>$kind];
        foreach (['it','en'] as $lang) {
            $filled = 0;
            foreach (self::TEXTS as $field=>$label) {
                $key = $field.'_'.$lang;
                $value = str_replace(["\r\n","\r"], "\n", $string($key));
                if (!is_string($data[$key] ?? '') || !mb_check_encoding($value,'UTF-8')
                    || mb_strlen($value) > ($field === 'title' ? 140 : 1600)
                    || preg_match('/[\x00-\x08\x0b-\x1f\x7f]|<[^>]+>/', $value)) {
                    throw new InvalidArgumentException($label.' ('.$lang.'): inserisci solo testo semplice entro il limite.');
                }
                if (!Operators::allowsCopy($operator,$value)) {
                    throw new InvalidArgumentException('Lascia i link nel campo fonte. Le offerte Vodafone si gestiscono con Fastweb.');
                }
                $row[$key] = $value;
                if ($value !== '') $filled++;
            }
            if ($filled !== 3 && ($lang === 'it' || $filled !== 0)) throw new InvalidArgumentException('Completa tutti i testi in '.($lang === 'it' ? 'italiano.' : 'inglese oppure lasciali tutti vuoti.'));
        }
        foreach (['monthly_cents'=>99999999, 'upfront_cents'=>99999999, 'months'=>120] as $key=>$max) {
            $amount = $data[$key] ?? null;
            if (!is_int($amount) || $amount < 0 || $amount > $max) throw new InvalidArgumentException('Verifica importi e durata in mesi.');
            $row[$key] = $amount;
        }
        if ($row['months'] < 1 || self::total($row) < 1 || ($kind==='installment' && ($row['months']<2 || !$row['monthly_cents']))) {
            throw new InvalidArgumentException('Indica un totale positivo e una durata valida. Per le rate servono almeno due mensilità positive.');
        }
        if (!is_string($data['source_url'] ?? '') || !is_string($data['internal_ref'] ?? '')) {
            throw new InvalidArgumentException('Specificare un collegamento o un riferimento testuale al listino.');
        }
        $row['source_url'] = $string('source_url');
        $ref = $string('internal_ref');
        if ($ref !== '') {
            if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{3,79}\z/', $ref)) {
                throw new InvalidArgumentException('Usa un riferimento interno da 4 a 80 caratteri, senza nome file, spazi o URL.');
            }
            $home = Operators::all()[$operator]['url'];
            if ($row['source_url'] !== '' && !self::official($operator,$row['source_url'],true)) {
                throw new InvalidArgumentException('Con un listino interno lascia il link vuoto o usa la sola pagina iniziale ufficiale.');
            }
            foreach (['it','en'] as $lang) foreach (self::TEXTS as $field=>$_) {
                $text = $row[$field.'_'.$lang];
                if (stripos($text,$ref)!==false || preg_match('~\.(?:pdf|xlsx?|csv|docx?)\b~i',$text)) {
                    throw new InvalidArgumentException('Rimuovi riferimenti interni, file e collegamenti dai testi pubblici del listino.');
                }
            }
            $row['source_url'] = $home;
            $row['internal_ref'] = $ref;
        } elseif (!self::official($operator, $row['source_url'])) {
            throw new InvalidArgumentException('Usa il link HTTPS alla scheda ufficiale dell’operatore o identifica un listino interno.');
        }
        foreach (['valid_from','valid_until'] as $key) {
            $date = $string($key);
            if (!preg_match('/\A[1-9]\d{3}-\d\d-\d\d\z/', $date)
                || !checkdate((int)substr($date,5,2), (int)substr($date,8,2), (int)substr($date,0,4))) {
                throw new InvalidArgumentException('Verifica le date di validità.');
            }
            $row[$key] = $date;
        }
        if ($row['valid_from'] > $row['valid_until']) throw new InvalidArgumentException('La scadenza precede l’inizio della validità.');
        return $row;
    }

    public function draft(array $data, int $actor, int $id = 0, int $revision = 0): int
    {
        if ($actor < 1) throw new InvalidArgumentException('Operatore CMS non valido.');
        $row = self::normalize($data);
        $existing = $id ? $this->find($id) : null;
        if ($existing && ((int)$existing['revision'] !== $revision || $existing['operator_slug'] !== $row['operator_slug']
            || $existing['code'] !== $row['code'])) throw new InvalidArgumentException(self::MODIFIED);
        return $this->write($row, $existing, $actor);
    }

    private function write(array $row, ?array $existing, ?int $actor): int
    {
        // Only columns returned by normalize() and feed metadata generated below enter this statement.
        $row['internal_ref'] ??= '';
        $row['updated_by'] = $actor;
        if (!$existing) {
            $sql = 'INSERT INTO telephony_offers ('.implode(',',array_keys($row)).') VALUES ('.implode(',',array_fill(0,count($row),'?')).')';
            try {
                $this->db->prepare($sql)->execute(array_values($row));
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1062) throw new InvalidArgumentException('Codice già presente per questo operatore. Apri la scheda esistente.');
                throw $e;
            }
            return (int)$this->db->lastInsertId();
        }
        $set = implode('=?,', array_keys($row)).'=?';
        $stmt = $this->db->prepare("UPDATE telephony_offers SET $set, state='draft', checked_at=NULL, document_verified_at=NULL,
            approved_by=NULL, revision=revision+1 WHERE id=? AND revision=?");
        $stmt->execute([...array_values($row),$existing['id'],$existing['revision']]);
        if ($stmt->rowCount()!==1) throw new InvalidArgumentException(self::MODIFIED);
        return (int)$existing['id'];
    }

    public function decide(int $id, int $revision, int $actor, string $action, array $checks): void
    {
        $row = $this->find($id);
        if ($actor < 1 || (int)$row['revision'] !== $revision || $row['state'] === 'withdrawn') throw new InvalidArgumentException(self::MODIFIED);
        if ($action === 'approve') {
            if ($row['state'] !== 'draft' || $row['valid_until'] < self::today()) throw new InvalidArgumentException('Controlla lo stato e la scadenza della bozza.');
            self::normalize($row);
            if ($row['internal_ref'] !== '' && ($checks['document_verified'] ?? '') !== '1') {
                throw new InvalidArgumentException('Verifica il documento interno prima di approvare il listino.');
            }
            if (($checks['in_store'] ?? '') !== '1' || ($checks['verified'] ?? '') !== '1'
                || ($row['kind'] === 'installment' && ($checks['terms'] ?? '') !== '1')) {
                throw new InvalidArgumentException('Conferma vendibilità in negozio, condizioni e costi prima di approvare.');
            }
            $state = 'approved';
        } elseif ($action === 'withdraw') {
            $state = 'withdrawn';
        } else {
            throw new InvalidArgumentException('Azione non riconosciuta.');
        }
        $checked = $state==='approved' ? self::now()->format('Y-m-d H:i:s') : $row['checked_at'];
        $stmt = $this->db->prepare('UPDATE telephony_offers SET state=?,revision=revision+1,checked_at=?,document_verified_at=?,approved_by=?,
            updated_by=? WHERE id=? AND revision=?');
        $stmt->execute([$state,$checked,$row['internal_ref']!=='' ? $checked : null,
            $state==='approved'?$actor:$row['approved_by'],$actor,$id,$revision]);
        if ($stmt->rowCount()!==1) throw new InvalidArgumentException(self::MODIFIED);
    }

    /** One transaction per authorized local batch. No import may set approval or in-store checks. */
    public function import(array $items, bool $apply = false): array
    {
        if (!array_is_list($items) || !$items || count($items)>500) throw new InvalidArgumentException('Atteso un elenco da 1 a 500 offerte.');
        $counts = ['created'=>0,'changed'=>0,'unchanged'=>0,'older'=>0];
        $seen = [];
        $select = $this->db->prepare('SELECT * FROM telephony_offers WHERE operator_slug=? AND code=?'.($apply?' FOR UPDATE':''));
        $this->db->beginTransaction();
        try {
            foreach ($items as $index=>$item) {
                if (!is_array($item) || !is_int($item['version'] ?? null) || $item['version']<1 || $item['version']>4294967295) {
                    throw new InvalidArgumentException('Versione numerica positiva obbligatoria.');
                }
                $version = $item['version'];
                $row = self::normalize($item);
                if (array_diff_key($item,$row,['version'=>true,'internal_ref'=>true])) throw new InvalidArgumentException('Campo non previsto.');
                $hash = hash('sha256',json_encode($row,JSON_THROW_ON_ERROR));
                $key = $row['operator_slug'].'/'.$row['code'];
                if (isset($seen[$key])) {
                    if ($seen[$key] !== [$hash,$version]) throw new InvalidArgumentException('Più versioni dello stesso codice nel file.');
                    $counts['unchanged']++;
                    continue;
                }
                $seen[$key] = [$hash,$version];
                $select->execute([$row['operator_slug'],$row['code']]);
                $old = $select->fetch() ?: null;
                if ($old) {
                    if ($old['feed_version'] === null) throw new InvalidArgumentException('Codice già gestito manualmente.');
                    if ($version < $old['feed_version']) { $counts['older']++; continue; }
                    if ($hash === $old['feed_hash']) {
                        if ($apply && $version > $old['feed_version']) {
                            $this->db->prepare('UPDATE telephony_offers SET feed_version=? WHERE id=?')->execute([$version,$old['id']]);
                        }
                        $counts['unchanged']++;
                        continue;
                    }
                    if ($version === (int)$old['feed_version']) throw new InvalidArgumentException('Versione già ricevuta con dati diversi.');
                }
                if ($apply) $this->write($row + ['feed_version'=>$version,'feed_hash'=>$hash], $old, null);
                $counts[$old?'changed':'created']++;
            }
            if ($apply) $this->db->commit();
            else $this->db->rollBack();
            return $counts;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($e instanceof InvalidArgumentException) throw new InvalidArgumentException('Offerta '.($index+1).'. '.$e->getMessage());
            throw $e;
        }
    }
}
