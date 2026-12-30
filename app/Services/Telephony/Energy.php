<?php
declare(strict_types=1);

namespace App\Services\Telephony;

/** Suppliers on customer bills. Inclusion never asserts a right to sell a plan. */
final class Energy
{
    public const SUPPLIERS = [
        'tim'=>'TIM', 'fastweb'=>'Fastweb', 'windtre'=>'WINDTRE',
        'iren'=>'Iren', 'optima'=>'Optima', 'magis'=>'Magis Energia', 'enel'=>'Enel',
        'plenitude'=>'Plenitude', 'edison'=>'Edison', 'hera-comm'=>'Hera Comm',
        'acea'=>'Acea', 'duferco'=>'Duferco Energia', 'octopus'=>'Octopus Energy',
        'a2a'=>'A2A', 'sorgenia'=>'Sorgenia',
    ];

    public static function needs(bool $en): array
    {
        return $en
            ? ['bill'=>'Understand a bill', 'change'=>'Switch supplier', 'move'=>'Move house or change the account holder']
            : ['bill'=>'Capire la bolletta', 'change'=>'Cambiare fornitore', 'move'=>'Trasloco o voltura'];
    }

    public static function supplies(bool $en): array
    {
        return $en
            ? ['both'=>'Electricity and gas', 'power'=>'Electricity', 'gas'=>'Gas']
            : ['both'=>'Luce e gas', 'power'=>'Luce', 'gas'=>'Gas'];
    }

    public static function request(array $query, string $locale): ?array
    {
        if (($query['service']??'')!=='EN') return null;
        $en=$locale==='en';
        $field=static fn(string $key): string=>is_string($query[$key]??null)?$query[$key]:'';
        $need=self::needs($en)[$field('motivo')]??'';
        $supply=self::supplies($en)[$field('utenza')]??'';
        $supplier=self::SUPPLIERS[$field('fornitore')]??'';
        $parts=array_filter([$supply,$need,$supplier]);
        if (!$parts) return null;
        return [
            'topic'=>'Energia',
            'note'=>($en?'I would like advice in store. ':'Vorrei una consulenza in negozio. ').implode(' · ',$parts).'.',
            'hint'=>$en?'Bring your bill to the shop. Leave account details out of your message.'
                :'Porta la bolletta in negozio. Evita codici utenza e dati della fornitura nel messaggio.',
        ];
    }
}
