<?php
declare(strict_types=1);

namespace App\Services\Marketing;

use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Cms\EditorialCover;
use App\Services\Commercial\Campaigns;
use InvalidArgumentException;
use PDO;

final class Content
{
    public const ORIGIN = 'https://bisped.net';
    public static function channels(): array
    {
        return array_map(static fn(array $pair)=>$pair[0], Campaigns::OUTLETS);
    }

    public static function outlet(string $code): string
    {
        $key=substr($code,3);
        return str_ends_with($key,'01')?substr($key,0,2):$key;
    }
    public function __construct(private PDO $db) {}

    public static function topics(): array
    {
        static $topics;
        return $topics ??= json_decode(file_get_contents(__DIR__.'/topics.json'),true,8,JSON_THROW_ON_ERROR);
    }

    public static function code(string $theme, string $channel): string
    {
        $code=$theme.'-'.$channel.(strlen($channel)===2?'01':'');
        if (!isset(self::topics()[$theme], Campaigns::OUTLETS[$channel], Campaigns::all()[$code])) {
            throw new InvalidArgumentException('Seleziona un tema e un canale.');
        }
        return $code;
    }

    public static function link(array $post): string
    {
        return self::ORIGIN.Campaigns::url($post['landing_path'], $post['campaign_code']);
    }

    public static function copy(array $post): string
    {
        $code=$post['campaign_code'];
        $link=match(substr($code,3,2)) {
            'IG','TT'=>'#Piombino #ValDiCornia',
            'GO'=>'', // URL goes on the separate action button.
            'VT'=>'Inquadra il QR o chiedi al banco.',
            default=>self::link($post),
        };
        return $post['body']."\n\nRif. ".$code.($link===''?'':"\n".$link);
    }

    public function source(string $type, int $id, string $theme): array
    {
        $topic=self::topics()[$theme] ?? throw new InvalidArgumentException('Tema non valido.');
        $title=$topic['title'];
        $path=$topic['path'];
        $text=$title."\n\n".$topic['body']."\n\n".$topic['cta'].'.';
        $photo='';
        $price=null;
        if ($type==='post' && $id>0) {
            $stmt=$this->db->prepare('SELECT slug,title,snippet,image_url FROM blog_posts WHERE id=? AND is_published=1 AND published_at<=NOW()');
            $stmt->execute([$id]);
            $article=$stmt->fetch();
            if (!$article) throw new InvalidArgumentException('L’articolo non è pubblico.');
            $path='/blog/'.rawurlencode($article['slug']);
            $title=$article['title'];
            $photo=(string)$article['image_url'];
            $snippet=trim(strip_tags((string)$article['snippet']));
            if (StoreCopy::redirectsAway($title.' '.$snippet) || preg_match('/\bvodafone\b/iu', $title.' '.$snippet)) {
                // Use the approved store campaign rather than republishing stale external directions.
                $title=$topic['title'];
                $path=$topic['path'];
                $photo='';
            } else {
                $text=$title."\n\n".mb_strimwidth($snippet,0,400,'…')."\n\nLeggi la guida e parlane con noi a Piombino.";
            }
        } elseif ($type==='product' && $id>0) {
            $cfg=CatalogPricing::configuration($this->db, (array)config('catalog',[]));
            $visible=CatalogSaleGuard::visibilitySql($this->db,$cfg);
            $stmt=$this->db->prepare("SELECT * FROM products WHERE id=? AND $visible");
            $stmt->execute([$id]);
            $product=$stmt->fetch();
            if (!$product || CatalogSaleGuard::reason($product,$cfg)!==null) {
                throw new InvalidArgumentException('Prodotto non disponibile o dati di vendita da aggiornare.');
            }
            $path='/products/'.rawurlencode($product['slug']);
            $title=$product['name'];
            $photo=(string)$product['image_url'];
            $price=CatalogPricing::effectivePrice($product);
            $text=$title."\n\nTi aiutiamo a capire se è adatto al tuo utilizzo. Verifica prezzo e disponibilità sulla scheda e richiedi una consulenza a Piombino.";
        } elseif ($type!=='service' || $id!==0) {
            throw new InvalidArgumentException('Contenuto non riconosciuto.');
        }
        $hash=hash('sha256',json_encode([$title,$text,$price,$path,$photo], JSON_THROW_ON_ERROR));
        if (!(new EditorialCover(BASE_PATH.'/public'))->available($photo)) $photo='';
        return compact('title','text','path','photo','hash','price');
    }

    public static function imageHash(string $path): string
    {
        if ($path==='') return '';
        $file=BASE_PATH.'/public'.$path;
        if (strlen($path)>500 || !(new EditorialCover(BASE_PATH.'/public'))->available($path)
            || filesize($file)>5242880 || !in_array(@getimagesize($file)[2]??0,[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) {
            throw new InvalidArgumentException('Usa un’immagine locale JPEG, PNG o WebP valida fino a 5 MB dalla mediateca.');
        }
        return hash_file('sha256',$file);
    }

    public function validate(array $row): void
    {
        if ($row['expires_at']<=date('Y-m-d H:i:s')) throw new InvalidArgumentException('Contenuto scaduto. Prepara una nuova bozza.');
        $src=$this->source($row['source_type'],(int)$row['source_id'],substr($row['campaign_code'],0,2));
        if (!hash_equals($src['hash'],$row['source_hash']) || $src['path']!==$row['landing_path']
            || self::imageHash($row['image_path'])!==$row['image_hash']) {
            throw new InvalidArgumentException('Sono cambiati il contenuto, l’immagine o il prezzo. Rivedi e salva una nuova bozza.');
        }
    }
}
