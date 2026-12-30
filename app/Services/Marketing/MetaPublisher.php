<?php
declare(strict_types=1);

namespace App\Services\Marketing;

use Closure;
use InvalidArgumentException;
use RuntimeException;

/** Server credentials are kept outside the CMS. No direct messages or personal accounts. */
final class MetaPublisher
{
    private const API = 'https://graph.facebook.com/v27.0/';

    public function __construct(private array $settings, private ?Closure $transport = null) {}

    public function enabled(string $channel): bool
    {
        $profile=$this->settings[$channel]??[];
        return ($this->settings['enabled']??false)===true
            && in_array($channel,['FB','IG'],true)
            && preg_match('/^\d{4,24}$/D',(string)($profile['id']??''))
            && is_string($profile['token']??null) && preg_match('/^[!-~]{20,1024}$/D',$profile['token'])
            && ($this->transport || (function_exists('curl_exec') && config('app.env')==='production'));
    }

    public function target(array $post): string
    {
        return (string)($this->settings[Content::outlet($post['campaign_code'])]['id']??'');
    }

    public function check(array $post): void
    {
        $channel=Content::outlet($post['campaign_code']);
        if (!$this->enabled($channel)) throw new InvalidArgumentException('Pubblicazione API non attiva per questo canale.');
        if ($channel==='IG') {
            $info=$post['image_path']!=='' ? @getimagesize(BASE_PATH.'/public'.$post['image_path']) : false;
            if (!$info || $info[2]!==IMAGETYPE_JPEG || $info[1]<=0 || $info[0]/$info[1]<0.8 || $info[0]/$info[1]>1.91) {
                throw new InvalidArgumentException('Instagram richiede una foto JPEG con proporzioni da 4:5 a 1,91:1.');
            }
        }
    }

    public function publish(array $post): string
    {
        $this->check($post);
        $channel=Content::outlet($post['campaign_code']);
        $profile=$this->settings[$channel];
        $id=$profile['id'];
        $text=Content::copy($post);
        if ($channel==='FB') {
            if ($post['image_path']!=='') {
                return $this->request($profile,$id.'/photos',['message'=>$text,'url'=>Content::ORIGIN.$post['image_path']]);
            }
            return $this->request($profile,$id.'/feed',['message'=>$text,'link'=>Content::link($post)]);
        }
        $container=$this->request($profile,$id.'/media',['caption'=>$text,'image_url'=>Content::ORIGIN.$post['image_path']]);
        return $this->request($profile,$id.'/media_publish',['creation_id'=>$container]);
    }

    private function request(array $profile, string $endpoint, array $fields): string
    {
        if ($this->transport) {
            $reply=($this->transport)($endpoint,$fields);
        } else {
            $ch=curl_init(self::API.$endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($fields,'','&',PHP_QUERY_RFC3986),
                CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$profile['token'],'Accept: application/json'],
                CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>15,
            ]);
            $body=curl_exec($ch);
            $status=curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            $reply=is_string($body) && strlen($body)<65536 && $status>=200 && $status<300 ? json_decode($body,true) : null;
        }
        $value=$reply['post_id']??$reply['id']??null;
        if (!is_string($value) || !preg_match('/^\d+(?:_\d+)?$/D',$value) || strlen($value)>100) {
            throw new RuntimeException('Controllare l’esito sul profilo prima di qualsiasi altra azione.');
        }
        return $value;
    }
}
