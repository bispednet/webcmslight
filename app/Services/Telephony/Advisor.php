<?php
declare(strict_types=1);

namespace App\Services\Telephony;

use App\Services\Commercial\Campaigns;
use App\Support\I18n;

final class Advisor
{
    /** No private details are accepted in URLs. Names and notes are still editable in the final form. */
    private const NEEDS = [
        'sim'=>['SIM e cambio tariffa','SIM and plan change'],
        'telefono'=>['Smartphone e rate','Phones and instalments'],
        'smartwatch'=>['Smartwatch','Smartwatches'],
        'accessori'=>['Accessori','Accessories'],
        'fibra'=>['Fibra e internet casa','Home internet'],
        'tv'=>['Smart TV e streaming','Smart TV and streaming'],
        'energia'=>['Luce e gas','Electricity and gas'],
    ];

    public static function labels(string $locale): array
    {
        return array_map(static fn(array $v)=>$v[$locale==='en'?1:0],self::NEEDS);
    }

    /** @return array{topic:string,note:string,hint:string}|null */
    public static function request(array $query, string $locale): ?array
    {
        $energy=Energy::request($query,$locale);
        if ($energy) return $energy;
        $raw=$query['mobile']??null;
        $keys=is_array($raw)?$raw:[$raw];
        $chosen=array_intersect_key(self::labels($locale),array_flip(array_filter($keys,'is_string')));
        if (!$chosen && ($query['service']??null)==='MB') {
            $chosen=['all'=>$locale==='en'?'mobile and home plans':'telefonia e servizi per la casa'];
        }
        if (!$chosen) return null;
        $id=is_string($query['gestore']??null)?$query['gestore']:'';
        $providers=Operators::all();
        $name=$providers[$id]['name']??'';
        $en=$locale==='en';
        $topic=match(array_keys($chosen)) {
            ['energia']=>'Energia',
            ['fibra']=>'Connettività',
            default=>'Telefonia',
        };
        $note=($en?'I would like advice about ':'Vorrei un consiglio su ').implode(', ',$chosen).'.';
        $from=isset($chosen['sim']) && is_string($query['attuale']??null)?$query['attuale']:'';
        $current=$providers[$from]['name']??'';
        if ($current!=='') $note.=' '.($en?'Current network':'Gestore attuale').' · '.$current.'.';
        if ($from==='_new') $note.=$en?' I need a new number.':' Mi serve un nuovo numero.';
        if ($from==='_other') $note.=$en?' I use another network.':' Ho un altro gestore.';
        if ($name!=='') $note.=' '.($en?'Provider of interest':'Operatore di interesse').' · '.$name.'.';
        $ref=$query['piano']??null;
        if ($name!=='' && is_string($ref) && preg_match('/\A[a-f0-9]{16}\z/', $ref)) {
            foreach ((new Offers(\App\Core\Database::connection()))->current($locale,$id) as $row) {
                if ($row['reference']===$ref) {
                    $note.=($en?' Plan':' Proposta').' · '.$row['title'].'.';
                    break;
                }
            }
        }
        return [
            'topic'=>$topic, 'note'=>$note,
            'hint'=>$en?'Tell us what you want to change. Leave out personal documents and SIM codes.'
                :'Cosa vorresti cambiare? Evita documenti e codici della SIM.',
        ];
    }

    public static function campaign(string $department='MB'): array
    {
        $inbound=Campaigns::fromUtm($_GET);
        return Campaigns::utm($inbound!=='ND' && !str_ends_with($inbound,'-SN01')?$inbound:$department.'-SN01');
    }

    public static function link(string $locale,string $need,?string $operator=null,bool $book=false): string
    {
        $params=['mobile'=>$need];
        if ($operator!==null && isset(Operators::all()[$operator])) $params['gestore']=$operator;
        return I18n::localizedUrl($book?'/appuntamenti':'/contatti',$locale).'?'
            .http_build_query($params+self::campaign(),'','&',PHP_QUERY_RFC3986);
    }
}
