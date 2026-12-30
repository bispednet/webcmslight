<?php
declare(strict_types=1);

namespace App\Services\Cms;

use App\Services\Auth\CmsAccess;

final class AdminMenu
{
    private const GROUPS=[
        'Negozio'=>[
            'dashboard'=>'Panoramica','commercial'=>'Pratiche commerciali','messages'=>'Messaggi',
            'appointments'=>'Appuntamenti','marketing'=>'Marketing e social',
        ],
        'Vendite'=>['products'=>'Prodotti','telephony'=>'Offerte telefoniche','payments'=>'Pagamenti','ingest'=>'Catalogo e notizie'],
        'Redazione'=>[
            'posts'=>'Articoli','media'=>'Libreria media','knowledge'=>'Fonti AI e offerte',
            'ai-concierge'=>'Assistente AI','faq'=>'Domande frequenti',
        ],
        'Azienda'=>[
            'team'=>'Team','partners'=>'Partner','case-studies'=>'Casi di studio','social-proof'=>'Testimonianze',
            'press'=>'Materiali stampa','roadmap'=>'Piano di sviluppo','agents'=>'Agenti',
        ],
        'Sito'=>['navigation'=>'Navigazione','legal'=>'Note legali','transparency'=>'Trasparenza','settings'=>'Impostazioni'],
    ];
    public static function sections(): array
    {
        $menu=[];
        foreach (self::GROUPS as $group=>$links) {
            foreach ($links as $slug=>$label) {
                if (CmsAccess::allows('/admin/'.$slug)) $menu[$group][$slug]=$label;
            }
        }
        return $menu;
    }
    public static function icon(string $key): string
    {
        $d=match ($key) {
            'dashboard'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
            'commercial'=>'M3 7h18v13H3zM8 7V4h8v3M3 12q9 4 18 0M12 12v4',
            'messages'=>'M3 4h18v13H9l-6 4zM7 9h10M7 12h6',
            'appointments'=>'M3 5h18v16H3zM3 10h18M7 3v4M17 3v4M8 15h1M13 15h1',
            'marketing'=>'M3 9h5l11-5v16l-11-5H3zM8 9v6l2 6H6l-2-6M21 10v4',
            'products'=>'M12 2l9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5',
            'telephony'=>'M7 2h10a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1zM10 5h4M11 19h2',
            'payments'=>'M2 5h20v14H2zM2 10h20M6 15h3',
            'ingest'=>'M4 10a8 8 0 0 1 14-4l2 3M20 4v5h-5M20 14a8 8 0 0 1-14 4l-2-3M4 20v-5h5',
            'media'=>'M3 3h18v18H3zM3 17l5-5 4 4 3-3 6 6M16 8a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0',
            'posts','press'=>'M5 3h14v18H5zM9 8h6M9 12h6M9 16h4',
            'knowledge','ai-concierge','agents'=>'M10 4l2.5 6L19 13l-6.5 2L10 22l-2-7-6-2 6-3zM19 2v6M16 5h6',
            'faq'=>'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M9 9a3 3 0 1 1 5 2l-2 2v1M12 17v.2',
            'team','partners'=>'M13 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0M2 20a7 6 0 0 1 14 0M17 5a4 4 0 0 1 0 7M18 15q4 1 4 5',
            'social-proof'=>'M12 2l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z',
            'settings'=>'M4 6h4m4 0h8M4 12h10m4 0h2M4 18h3m4 0h9M8 4h4v4H8zM14 10h4v4h-4zM7 16h4v4H7z',
            'navigation','menu'=>'M3 5h18M3 12h18M3 19h18',
            'close'=>'M5 5l14 14M5 19 19 5',
            'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0M15 15l6 6',
            'exit'=>'M10 4H4v16h6M9 12h12M16 7l5 5-5 5',
            'site'=>'M10 5H4v15h15v-7M13 4h7v7M20 4 9 15',
            'theme'=>'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20M12 2v20M9 3v18M6 5v14M3 8v8',
            default=>'M5 3h10l4 4v14H5zM14 3v5h5M9 12h6M9 16h4',
        };
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="cms-icon" aria-hidden="true"><path d="'.$d.'"/></svg>';
    }
}
