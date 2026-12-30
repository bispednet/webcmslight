<?php
declare(strict_types=1);

namespace App\Services\Marketing;

use InvalidArgumentException;
use PDO;

final class Profiles
{
    public const LABELS = [
        'facebook'=>'Facebook', 'instagram'=>'Instagram', 'linkedin'=>'LinkedIn',
        'youtube'=>'YouTube', 'tiktok'=>'TikTok', 'google'=>'Profilo Google',
        'maps'=>'Scheda Google Maps', 'review'=>'Link diretto per scrivere una recensione Google',
    ];
    private const DEFAULTS = ['linkedin'=>'https://www.linkedin.com/company/bisped/'];

    public static function valid(string $key, string $url): bool
    {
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
            default=>false
        };
    }

    public static function read(array $settings): array
    {
        $values=[];
        foreach (self::LABELS as $key=>$label) {
            $url=(string)($settings['marketing_'.$key] ?? self::DEFAULTS[$key] ?? '');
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
