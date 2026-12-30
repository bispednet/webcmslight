<?php
declare(strict_types=1);

namespace App\Services\Telephony;

use InvalidArgumentException;
use PDO;
use PDOException;

/** In-store order. URLs and host names are for internal source validation only. */
final class Operators
{
    public const FIELDS = ['services'=>'Servizi', 'question'=>'Domanda', 'advice'=>'Consiglio', 'bring'=>'Cosa portare'];
    public const LIMITS = ['services'=>160,'question'=>200,'advice'=>900,'bring'=>500];
    public const STATES = ['draft'=>'Bozza','active'=>'Pubblicato','suspended'=>'Sospeso'];
    private static ?array $cache = null;
    private static ?PDO $cachedFor = null;

    private const BRANDS = [
        'tim'=>['TIM','https://www.tim.it/',['tim.it']],
        'fastweb'=>['Fastweb','https://www.fastweb.it/',['fastweb.it','vodafone.it']],
        'sky'=>['Sky','https://www.sky.it/',['sky.it']],
        'windtre'=>['WINDTRE','https://www.windtre.it/',['windtre.it']],
        'iliad'=>['iliad','https://www.iliad.it/',['iliad.it']],
        'kena'=>['Kena Mobile','https://www.kenamobile.it/',['kenamobile.it']],
        'very-mobile'=>['Very Mobile','https://verymobile.it/',['verymobile.it']],
    ];

    public static function all(): array
    {
        $items=[];
        foreach (self::BRANDS as $slug=>[$name,$url,$domains]) {
            $items[$slug]=compact('name','url','domains');
        }
        foreach (self::active() as $slug=>$row) {
            $items[$slug]=['name'=>$row['name'],'url'=>$row['url'],'domains'=>[$row['base_host']]];
        }
        return $items;
    }

    public static function guide(string $slug,string $locale): array
    {
        $row = self::active()[$slug] ?? null;
        if (!$row) return [];
        $result = ['needs'=>explode(',',$row['needs'])];
        foreach (self::FIELDS as $key=>$_) $result[$key]=$row[$key.($locale==='en'?'_en':'_it')];
        return $result;
    }

    /** Bootstrap supplies the existing connection. Never initiate I/O in standalone CLI helpers. */
    private static function active(): array
    {
        $db = $GLOBALS['pdo'] ?? null;
        if (!$db instanceof PDO) return [];
        if (self::$cachedFor === $db && self::$cache !== null) return self::$cache;
        $active=[];
        try {
            $rows=$db->query("SELECT * FROM telephony_operators WHERE state='active' ORDER BY name");
            foreach ($rows as $record) {
                try {
                    $record['needs']=explode(',',$record['needs']);
                    $entry=self::normalize($record);
                    $active[$entry['slug']]=$entry;
                } catch (InvalidArgumentException) {
                    // A stale or incomplete guide must not produce an empty page or an untrusted link.
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
        }
        self::$cachedFor=$db;
        return self::$cache=$active;
    }

    public static function custom(PDO $db): array
    {
        // Keep the slug inside each record as well as in the lookup key for the edit form.
        $rows = $db->query('SELECT * FROM telephony_operators ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        return array_column($rows,null,'slug');
    }

    private static function conflict(array $entry,string $slug,string $name,string $host): bool
    {
        $fold = static fn(string $s): string => preg_replace('/[^\p{L}\d]/u','',mb_strtolower($s));
        $domain=$entry['base_host'];
        return (bool)array_intersect([$fold($entry['slug']),$fold($entry['name'])],[$fold($slug),$fold($name)])
            || $domain===$host || str_ends_with($domain,'.'.$host) || str_ends_with($host,'.'.$domain);
    }

    /** Keep website references in the CMS and Vodafone on the Fastweb page only. */
    public static function allowsCopy(string $slug,string $text): bool
    {
        return !preg_match('~(?:https?://|www\.)~i',$text)
            && ($slug==='fastweb' || !str_contains(preg_replace('/[^a-z]/','',strtolower($text)),'vodafone'));
    }

    public static function normalize(array $input): array
    {
        $text = static function(string $key,int $max) use ($input): string {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            if ($value==='' || !mb_check_encoding($value,'UTF-8') || mb_strlen($value)>$max
                || !preg_match('/[\p{L}\p{N}]/u',$value) || preg_match('/[\x00-\x08\x0b-\x1f\x7f<>]/',$value)) {
                throw new InvalidArgumentException('Completa i testi in entrambe le lingue, senza HTML e nei limiti indicati.');
            }
            return $value;
        };
        $slug=$text('slug',40);
        $name=$text('name',70);
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$slug) || !preg_match('/[a-z]/',$slug)
            || in_array($slug,['admin','api','en','it','telefonia','mobile-services'],true)) {
            throw new InvalidArgumentException('Usa un percorso univoco con lettere minuscole, numeri e trattini.');
        }
        $url=$text('url',255);
        if (!preg_match('~\Ahttps://([a-z0-9.-]+\.[a-z]{2,63})/?\z~i',$url,$parts)
            || !filter_var($parts[1],FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)) {
            throw new InvalidArgumentException('Inserisci la pagina iniziale HTTPS dell’operatore, senza percorsi, porte o parametri.');
        }
        $host=strtolower($parts[1]);
        $base=preg_replace('/^www\./','',$host);
        if (!str_contains($base,'.') || preg_match('/\.(?:test|invalid|example|internal|local|localhost|home|lan|arpa|onion)$/',$base)
            || preg_match('/^(?:com|org|net|edu|gov|co|ac)\.[a-z]{2}$/',$base)) {
            throw new InvalidArgumentException('Scegli un dominio ufficiale pubblico e specifico dell’operatore.');
        }
        $row=['slug'=>$slug,'name'=>$name,'url'=>'https://'.$host.'/','base_host'=>$base];
        foreach ([$slug,$name,$base] as $value) {
            if (!self::allowsCopy($slug,$value)) {
                throw new InvalidArgumentException('Usa un marchio distinto e senza link nel nome. Le offerte Vodafone si gestiscono con Fastweb.');
            }
        }
        foreach (self::BRANDS as $key=>[$brand,,$domains]) {
            foreach ($domains as $domain) {
                if (self::conflict($row,$key,$brand,$domain)) throw new InvalidArgumentException('Nome, percorso o dominio già usato da un marchio incluso.');
            }
        }
        foreach (['it','en'] as $lang) {
            foreach (self::LIMITS as $field=>$limit) {
                $value=$text($field.'_'.$lang,$limit);
                if (!self::allowsCopy($slug,$value)) throw new InvalidArgumentException('Rimuovi i link dai testi. Vodafone è citata solo nella guida Fastweb.');
                $row[$field.'_'.$lang]=$value;
            }
        }
        $needs=$input['needs'] ?? [];
        if (!is_array($needs) || !$needs || array_filter($needs,'is_string')!==$needs || array_diff($needs,array_keys(Advisor::labels('it')))) {
            throw new InvalidArgumentException('Seleziona almeno una delle esigenze indicate.');
        }
        $row['needs']=implode(',',array_unique($needs));
        return $row;
    }

    /** Only custom brands are editable. A suspended page must not resurrect old approvals on reopening. */
    public static function save(PDO $db,array $data,int $actor): string
    {
        $action=$data['operator_action'] ?? '';
        $slug=is_string($data['slug'] ?? null)?trim($data['slug']):'';
        $revision=(int)($data['operator_revision'] ?? 0);
        if ($actor<1 || !isset(self::STATES[$action])) throw new InvalidArgumentException('Operazione non valida.');
        $db->beginTransaction();
        try {
            $records=$db->query('SELECT * FROM telephony_operators FOR UPDATE')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
            $existing=$records[$slug] ?? null;
            if (($existing && $revision!==(int)$existing['revision']) || (!$existing && ($revision || $action==='suspended'))) {
                throw new InvalidArgumentException('Percorso già usato o scheda modificata. Riapri la scheda corretta.');
            }
            if ($action==='suspended') {
                $row=[];
            } else {
                $row=self::normalize($data);
                foreach ($records as $key=>$entry) {
                    if ($key!==$slug && self::conflict($row,$key,$entry['name'],$entry['base_host'])) {
                        throw new InvalidArgumentException('Nome, percorso o dominio già usato da un altro operatore.');
                    }
                }
            }
            $row+=['state'=>$action,'updated_by'=>$actor];
            if ($existing) {
                $set=implode('=?,',array_keys($row)).'=?';
                $stmt=$db->prepare("UPDATE telephony_operators SET $set,revision=revision+1 WHERE slug=? AND revision=?");
                $stmt->execute([...array_values($row),$slug,$revision]);
                if ($action!=='active' || $existing['url']!==$row['url']) {
                    $db->prepare("UPDATE telephony_offers SET state='draft',revision=revision+1,approved_by=NULL,
                        checked_at=NULL,document_verified_at=NULL,updated_by=? WHERE operator_slug=? AND state IN ('draft','approved')")
                        ->execute([$actor,$slug]);
                }
            } else {
                $db->prepare('INSERT INTO telephony_operators ('.implode(',',array_keys($row)).') VALUES ('
                    .implode(',',array_fill(0,count($row),'?')).')')->execute(array_values($row));
            }
            $db->commit();
            self::$cache=null;
            return $slug;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e instanceof PDOException && ($e->errorInfo[1] ?? null)===1062) throw new InvalidArgumentException('Nome o dominio già utilizzato.');
            throw $e;
        }
    }

    public static function path(string $locale, ?string $slug=null): string
    {
        if ($slug!==null && !isset(self::all()[$slug])) $slug=null;
        return ($locale==='en'?'/en/mobile-services':'/telefonia').($slug===null?'':'/'.$slug);
    }
}
