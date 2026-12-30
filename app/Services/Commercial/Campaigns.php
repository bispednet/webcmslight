<?php
declare(strict_types=1);

namespace App\Services\Commercial;

final class Campaigns
{
    private const THEMES = [
        'PC'=>['aiuto','Assistenza Windows'],
        'NU'=>['cambio','PC e smartphone'],
        'GM'=>['build','PC assemblati'],
        'MB'=>['telefonia','Telefonia multibrand'],
        'WF'=>['rete','Fibra e telefonia'],
        'BB'=>['stagione','Ospitalità e negozi'],
        'EN'=>['bolletta','Energia'],
        'IT'=>['continuita','Supporto alle imprese'],
        'AI'=>['locale','Software e AI locale'],
        'SA'=>['smartassist','Birdesk per laboratori'],
    ];
    // The suffix is permanent so existing links and reports always identify the same destination.
    public const OUTLETS = [
        'FB'=>['Facebook · Bisp&d','facebook'], 'FB02'=>['Facebook · Sara Bisped','facebook_sara'],
        'FB03'=>['Facebook · WINDTRE','facebook_wind'], 'FB04'=>['Facebook · Vodafone','facebook_vodafone'],
        'FB05'=>['Facebook · TIM','facebook_tim'], 'FB06'=>['Facebook · Fastweb','facebook_fastweb'],
        'FB07'=>['Facebook · SaraBisped secondaria','facebook_secondary'],
        'IG'=>['Instagram · Sara Bisped','instagram'], 'TT'=>['TikTok · Sara Bisped','tiktok'],
        'LI'=>['LinkedIn · Bisped','linkedin'], 'LI02'=>['LinkedIn · Sara Calvello','linkedin_sara'],
        'GO'=>['Google · Bisp&d','maps'], 'GO02'=>['Google · Fastweb','maps_fastweb'],
        'GO03'=>['Google · WINDTRE','maps_wind'], 'GO04'=>['Google · TIM','maps_tim'],
        'GO05'=>['Google · Energia','maps_energia'],
        'WA'=>['Stato WhatsApp',null], 'VT'=>['Vetrina',null],
    ];
    private const CHANNELS = [
        'TT'=>['TikTok','tiktok','social'],
        'IG'=>['Instagram','instagram','social'],
        'FB'=>['Facebook','facebook','social'],
        'GO'=>['Profilo Google','google','organic'],
        'LI'=>['LinkedIn','linkedin','social'],
        'WA'=>['Stato WhatsApp','whatsapp','social'],
        'VT'=>['Vetrina','vetrina','qr'],
        'SN'=>['Sito interno','sito','internal'],
        'GD'=>['PDF su carta o in digitale','guida','qr'],
    ];
    private const PARAMS = ['utm_source','utm_medium','utm_campaign','utm_content'];

    public static function all(): array
    {
        static $list = [];
        if ($list) return $list;
        foreach (self::THEMES as $themeId => [$key,$theme]) {
            foreach (self::OUTLETS + ['SN'=>['Sito interno'], 'GD'=>['PDF su carta o in digitale']] as $outlet=>[$channel]) {
                $channelId=substr($outlet,0,2);
                $number=substr($outlet,2) ?: '01';
                [, $source,$medium]=self::CHANNELS[$channelId];
                if ($channelId === 'GD' && $themeId !== 'BB') continue;
                $code = $themeId . '-' . $channelId . $number;
                $list[$code] = [
                    'network'=>self::CHANNELS[$channelId][0],
                    'code'=>$code, 'theme'=>$channelId === 'GD' ? 'Guida ospitalità' : $theme, 'channel'=>$channel,
                    'utm_source'=>$source, 'utm_medium'=>$medium, 'utm_campaign'=>'piombino_' . $key,
                    'utm_content'=>strtolower($channelId) . '_' . $number,
                ];
            }
        }
        return $list;
    }

    public static function labels(): array
    {
        $labels = ['ND'=>'ND · Origine ignota'];
        foreach (self::all() as $code => $row) {
            $labels[$code] = $code . ' · ' . $row['theme'] . ' · ' . $row['channel'];
        }
        return $labels;
    }

    public static function utm(string $code): array
    {
        return array_intersect_key(self::all()[$code] ?? [], array_flip(self::PARAMS));
    }

    /** Accept only a complete, exact tuple. Never retain arbitrary query values. */
    public static function fromUtm(array $params): string
    {
        foreach (self::PARAMS as $key) {
            if (!is_string($params[$key] ?? null) || strlen($params[$key]) > 32) return 'ND';
        }
        foreach (self::all() as $code => $row) {
            foreach (self::PARAMS as $key) {
                if ($params[$key] !== $row[$key]) continue 2;
            }
            return $code;
        }
        return 'ND';
    }

    /** A same-page chat handoff has the landing URL as its same-origin referrer. */
    public static function fromReferrer(array $server): string
    {
        $parts = parse_url($server['HTTP_REFERER'] ?? '');
        if (!isset($parts['scheme'], $parts['host'], $parts['query'])
            || !in_array($parts['scheme'], ['http','https'], true)) return 'ND';
        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (strcasecmp($host, $server['HTTP_HOST'] ?? '') !== 0) return 'ND';
        parse_str($parts['query'], $query);
        return self::fromUtm($query);
    }

    public static function carry(string $path): string
    {
        return self::url($path, self::fromUtm($_GET));
    }

    /** Preserve campaign attribution on internal calls to action without cookies or visit logs. */
    public static function url(string $path, string $code): string
    {
        if (!isset(self::all()[$code])) return $path;
        if (str_ends_with($code, '-SN01')) {
            $inbound = self::fromUtm($_GET);
            if ($inbound !== 'ND' && !str_ends_with($inbound, '-SN01')) $code = $inbound;
        }
        [$url, $fragment] = array_pad(explode('#', $path, 2), 2, null);
        [$base, $query] = array_pad(explode('?', $url, 2), 2, '');
        parse_str($query, $fields);
        $fields = array_replace($fields, self::utm($code));
        return $base . '?' . http_build_query($fields, '', '&') . ($fragment === null ? '' : '#' . $fragment);
    }
}
