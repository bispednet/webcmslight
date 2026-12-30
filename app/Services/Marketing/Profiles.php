<?php
declare(strict_types=1);

namespace App\Services\Marketing;

use InvalidArgumentException;
use PDO;

final class Profiles
{
    public const LABELS = [
        'facebook'=>'Facebook · Bisp&d', 'instagram'=>'Instagram · Sara Bisped', 'linkedin'=>'LinkedIn · Bisped',
        'tiktok'=>'TikTok · Sara Bisped', 'youtube'=>'YouTube', 'google'=>'Profilo Google',
        'facebook_sara'=>'Sara Bisped', 'facebook_wind'=>'WINDTRE Piombino',
        'facebook_vodafone'=>'Vodafone Piazza Costituzione Piombino', 'facebook_tim'=>'Centro TIM Piombino',
        'facebook_fastweb'=>'Fastweb Piombino', 'facebook_secondary'=>'SaraBisped · secondaria',
        'linkedin_sara'=>'LinkedIn · Sara Calvello',
        'maps'=>'Maps · Bisp&d', 'review'=>'Recensione · Bisp&d',
        'maps_fastweb'=>'Maps · Fastweb', 'review_fastweb'=>'Recensione · Fastweb',
        'maps_wind'=>'Maps · WINDTRE', 'review_wind'=>'Recensione · WINDTRE',
        'maps_tim'=>'Maps · TIM', 'review_tim'=>'Recensione · TIM',
        'maps_energia'=>'Maps · Energia', 'review_energia'=>'Recensione · Energia',
    ];
    public const FOOTER = ['facebook','instagram','tiktok','linkedin','google','youtube'];
    public const OTHER = ['facebook_sara','facebook_wind','facebook_vodafone','facebook_tim','facebook_fastweb','facebook_secondary','linkedin_sara'];
    private const DEFAULTS = [
        'linkedin'=>'https://www.linkedin.com/company/bisped/',
        'linkedin_sara'=>'https://www.linkedin.com/in/sara-calvello-69379960/',
        'facebook'=>'https://www.facebook.com/bisped/',
        'facebook_sara'=>'https://www.facebook.com/bisped.piombino/',
        'facebook_wind'=>'https://www.facebook.com/Wind3Piombino/',
        'facebook_vodafone'=>'https://www.facebook.com/vodafonepiombino/',
        'facebook_tim'=>'https://www.facebook.com/timpiombino/',
        'facebook_fastweb'=>'https://www.facebook.com/fastweb.piombino/',
        'facebook_secondary'=>'https://www.facebook.com/sarabisped/',
        'instagram'=>'https://www.instagram.com/sarabisped_piombino/',
        'tiktok'=>'https://www.tiktok.com/@sarabisped',
    ];
    private const PLACES = [
        ''=>['Bisp&d Informatica','Piazza Costituzione 68','Bisped Piombino','ChIJE6k5eR0j1hIRlOedy0yg3b4'],
        '_fastweb'=>['Fastweb Piombino','Piazza Costituzione 68','Fastweb Piombino','ChIJKVsrnfkj1hIRZ8HyKzPwHR4'],
        '_wind'=>['WINDTRE Piombino','Piazza Costituzione 67','WINDTRE Piombino','ChIJXSqC7GMj1hIR1TVG38Vtugw'],
        '_tim'=>['Centro TIM Piombino','Piazza Costituzione 69','Centro Tim Piombino','ChIJlfdiH1Yh1hIRwa7SAp2N0oY'],
        '_energia'=>['Energia Gas & Luce','Via Pascoli 2','Energia Gas Luce Piombino','ChIJ73Hu9Usj1hIRX5qdq-YY6Rs'],
    ];

    public static function locations(array $profiles): array
    {
        $rows=[];
        foreach (self::PLACES as $suffix=>[$name,$address]) {
            $rows[$suffix]=compact('name','address')+[
                'maps'=>$profiles['maps'.$suffix]??'', 'review'=>$profiles['review'.$suffix]??'',
            ];
        }
        return $rows;
    }

    public static function valid(string $key, string $url): bool
    {
        if (!isset(self::LABELS[$key])) return false;
        if ($key!=='linkedin_sara') $key=explode('_',$key,2)[0];
        if (strlen($url)>500 || !filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[\x00-\x20\\\\]/', $url)) return false;
        $parts=parse_url($url);
        if (($parts['scheme']??'')!=='https' || isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])) return false;
        $host=preg_replace('/^www\./','',strtolower($parts['host']??''));
        $path=$parts['path']??'';
        $query=$parts['query']??'';
        if (isset($parts['fragment'])) return false;
        if ($key==='review') {
            return ($host==='g.page' && preg_match('~^/(?:r/)?[\w-]+/review/?$~D',$path) && $query==='')
                || ($host==='search.google.com' && $path==='/local/writereview' && preg_match('/^placeid=[\w-]+$/D',$query));
        }
        if ($key==='google' || $key==='maps') {
            return (in_array($host,['maps.app.goo.gl','g.page','share.google'],true) && preg_match('~^/(?:r/)?[\w-]+/?$~D',$path))
                || (in_array($host,['google.com','google.it','maps.google.com'],true) && str_starts_with($path,'/maps/'));
        }
        if ($query!=='') return $key==='facebook' && $host==='facebook.com' && $path==='/profile.php' && preg_match('/^id=\d+$/D',$query);
        return match($key) {
            'facebook','instagram'=>$host===$key.'.com' && preg_match('~^/[\w.-]+/?$~D',$path) && !in_array(trim($path,'/'),['login','share','sharer.php','l.php','redirect','profile.php','..','.'],true),
            'tiktok'=>$host==='tiktok.com' && preg_match('~^/@[\w.-]+/?$~D',$path),
            'youtube'=>$host==='youtube.com' && preg_match('~^/(?:@|channel/|c/|user/)[\w.-]+/?$~D',$path),
            'linkedin'=>$host==='linkedin.com' && preg_match('~^/company/[\w-]+/?$~D',$path),
            'linkedin_sara'=>$host==='linkedin.com' && preg_match('~^/in/[\w-]+/?$~D',$path),
            default=>false
        };
    }

    public static function read(array $settings): array
    {
        $values=[];
        $defaults=self::DEFAULTS;
        foreach(self::PLACES as $suffix=>[,,$query,$placeId]) {
            $defaults['maps'.$suffix]='https://www.google.com/maps/search/?api=1&query='.urlencode($query).'&query_place_id='.$placeId;
            $defaults['review'.$suffix]='https://search.google.com/local/writereview?placeid='.$placeId;
        }
        foreach (self::LABELS as $key=>$label) {
            $url=(string)($settings['marketing_'.$key] ?? $defaults[$key] ?? '');
            if (self::valid($key, $url)) $values[$key]=$url;
        }
        return $values;
    }

    public static function save(PDO $db, array $data): void
    {
        if (($data['verified']??'')!=='1') throw new InvalidArgumentException('Conferma i profili ufficiali prima di salvarli.');
        $fields=[];
        foreach (self::LABELS as $key=>$label) {
            if (!is_string($data[$key]??null)) throw new InvalidArgumentException('Dati incompleti.');
            $url=trim($data[$key]);
            if ($url!=='' && !self::valid($key,$url)) throw new InvalidArgumentException('Verifica il link HTTPS per '.$label.'. Usa il link ufficiale senza parametri di condivisione.');
            $fields['marketing_'.$key]=$url;
        }
        if ($fields['marketing_review']!=='' && $fields['marketing_review']===$fields['marketing_maps']) throw new InvalidArgumentException('Usa link distinti per la lettura e la scrittura.');
        foreach (['ga4'=>'/^G-[A-Z0-9]{6,16}$/D','pixel'=>'/^\d{6,22}$/D'] as $name=>$pattern) {
            $id=is_string($data[$name]??null)?trim($data[$name]):'';
            if ($id!=='' && !preg_match($pattern,$id)) throw new InvalidArgumentException('Identificatore di misurazione non valido.');
            $fields['marketing_'.$name]=$id;
        }
        $db->beginTransaction();
        try {
            $q=$db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?');
            foreach ($fields as $key=>$v) $q->execute([$key,$v,$v]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
