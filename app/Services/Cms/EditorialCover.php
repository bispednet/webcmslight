<?php
declare(strict_types=1);

namespace App\Services\Cms;

/** Pick an editorial illustration from the trusted registry, never from untrusted feed HTML. */
final class EditorialCover
{
    public const MAX_BYTES = 5242880;
    public const ANDROID = '/assets/storefront/editorial-android.png';
    public const WATCH = '/assets/storefront/editorial-watch.png';
    public const SHOP = '/assets/storefront/store-840.webp';

    // These are inspected shop photos. File names alone may refer to a different device.
    private const PRODUCTS = [
        ['Apple', 'iphone\s*16(?!\s*(?:plus|pro|e\b|max|[25]\d{2}\s*gb|1\s*tb))', 'apple-iphone-16-128gb.jpg'],
        ['Apple', 'airpods\s+pro\s*2', 'apple-airpods-pro-2-gen-usb-c.jpg'],
        ['Apple', 'macbook\s+air\s+13(?:[″"]|[- ]inch| pollici)?\s+(?:con |with )?m3', 'apple-macbook-air-13-m3-8gb-256gb.jpg'],
        ['ASUS', 'tuf\s+gaming\s+a15\s+(?:geforce\s+)?rtx\s*4060', 'asus-tuf-gaming-a15-rtx-4060-ryzen-7.jpg'],
        ['ASUS', 'vivobook\s+16x\s+oled', 'asus-vivobook-16x-oled-i5-16gb-512gb.jpg'],
        ['Lenovo', 'loq\s+15\s+(?:geforce\s+)?rtx\s*4060', 'lenovo-loq-15-rtx-4060-i5-12450hx.jpg'],
        ['TP-Link', 'archer\s+axe75', 'tp-link-archer-axe75-wi-fi-6e-tri-band.jpg'],
        ['FRITZ!', 'fritz[! ]*box\s+7590\s+ax', 'fritz-box-7590-ax-wi-fi-6.jpg'],
    ];

    public function __construct(private readonly string $publicDir)
    {
    }

    /** $approval must come only from the source registry, keyed by the exact canonical article URL. */
    public function choose(string $title, string $category, string $brand, mixed $approval = null, ?callable $download = null): ?string
    {
        if (is_string($approval) && $this->usable($approval)) {
            return $approval;
        }
        if (is_array($approval) && $download !== null) {
            $approved = $this->import($approval, $download);
            if ($approved !== null) {
                return $approved;
            }
        }

        foreach (self::PRODUCTS as [$vendor, $model, $file]) {
            if (strcasecmp(trim($brand), $vendor) === 0 && preg_match('~\b' . $model . '\b~iu', $title)) {
                $path = '/media/products/' . $file;
                if ($this->usable($path)) {
                    return $path;
                }
            }
        }

        // A newsroom can cover multiple product lines (e.g. Apple posts about Macs).
        $topic = match (true) {
            $category === 'energia' => 'energia',
            $category === 'connettivita' => 'connettivita',
            (bool)preg_match('/\b(?:galaxy\s*watch|smart[ -]?watch|pixel\s*watch|apple\s*watch|sleep apno?ea|apne[ae] (?:del sonno|notturn[ae]))/iu', $title) => 'watch',
            (bool)preg_match('/\b(?:macbook|imac|laptop|notebook|thinkpad|ideapad|vivobook|zenbook|elitebook)\b/iu', $title) => 'informatica',
            (bool)preg_match('/\b(?:gaming|games?|geforce now|videogiochi|dlss)\b/iu', $title) => 'gaming',
            (bool)preg_match('/\b(?:gpu|rtx|radeon|ryzen|cpu|chipset|motherboard|schede video|processori?)\b/iu', $title) => 'hardware',
            $category === 'smartphone' && (strcasecmp(trim($brand), 'Google') === 0
                || preg_match('/\b(?:pixel|google|android|redmi|galaxy\s+[saz]\d)/iu', $title)) => 'android',
            (bool)preg_match('/\b(?:iphone|smartphone|airpods)\b/iu', $title) => 'smartphone',
            (bool)preg_match('/\b(?:ipad|tablet|watch|smartwatch|galaxy tab)\b/iu', $title) => 'negozio',
            default => $category,
        };
        $categoryPath = match ($topic) {
            'watch' => self::WATCH,
            'android' => self::ANDROID,
            'gaming' => '/media/banners/banner-gaming.jpg',
            'hardware' => '/media/banners/banner-gaming-rig.jpg',
            'informatica' => '/media/banners/banner-notebook.jpg',
            'smartphone' => '/media/banners/banner-smartphone.jpg',
            'connettivita' => match (strtolower(trim($brand))) {
                'tim' => '/media/brands/tim.jpg',
                'vodafone' => '/media/brands/vodafone.png',
                default => '/media/banners/banner-teleassistenza.jpg',
            },
            'energia' => strtolower(trim($brand)) === 'enel' ? '/media/brands/enel.png' : null,
            default => null,
        };
        foreach ([$categoryPath, self::SHOP, '/media/bisped/fronte_negozio_bisped.png'] as $candidate) {
            if ($candidate !== null && $this->usable($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    /** Resolve media separately so a shared public/media symlink works across releases. */
    public function available(string $path): bool
    {
        if (!preg_match('~^/(media|assets/storefront)/(?:[\w-]+/)*[\w-][\w.-]*\.(?:jpe?g|png|webp)$~iD', $path, $match)) {
            return false;
        }
        $root = realpath($this->publicDir . '/' . $match[1]);
        $file = realpath($this->publicDir . $path);
        return $root && $file && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
            && is_file($file) && is_readable($file) && filesize($file) > 0;
    }

    /** Decode on ingestion and publication. List views only need a cheap existence check. */
    public function usable(string $path): bool
    {
        if (!$this->available($path) || filesize($this->publicDir . $path) > self::MAX_BYTES) {
            return false;
        }
        $bytes = @file_get_contents($this->publicDir . $path, false, null, 0, self::MAX_BYTES + 1);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return is_string($bytes) && self::format($bytes) === ($extension === 'jpeg' ? 'jpg' : $extension);
    }

    private static function format(string $bytes): ?string
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (!$info || $info[0] < 320 || $info[1] < 180 || $info[0] * $info[1] > 12000000) {
            return null;
        }
        $format = match ($info[2]) {
            IMAGETYPE_JPEG => str_ends_with($bytes, "\xff\xd9") ? 'jpg' : null,
            IMAGETYPE_PNG => str_ends_with($bytes, "IEND\xaeB\x60\x82") ? 'png' : null,
            IMAGETYPE_WEBP => unpack('V', substr($bytes, 4, 4))[1] === strlen($bytes) - 8 ? 'webp' : null,
            default => null,
        };
        return $format && @imagecreatefromstring($bytes) !== false ? $format : null;
    }

    /** Only an explicitly approved HTTPS file with a pinned digest can be stored. */
    private function import(array $approval, callable $download): ?string
    {
        $url = $approval['url'] ?? '';
        $sha = $approval['sha256'] ?? '';
        if (!is_string($url) || !is_string($sha) || !preg_match('/^[a-f0-9]{64}$/D', $sha)
            || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PORT) !== null) {
            return null;
        }
        $prefix = '/media/blog/approved-' . $sha;
        foreach (['jpg', 'png', 'webp'] as $ext) {
            $existing = $prefix . '.' . $ext;
            if ($this->usable($existing) && hash_file('sha256', $this->publicDir . $existing) === $sha) {
                return $existing;
            }
        }
        try {
            $bytes = $download($url);
        } catch (\Throwable) {
            return null;
        }
        if (!is_string($bytes) || hash('sha256', $bytes) !== $sha || !($extension = self::format($bytes))) {
            return null;
        }
        $root = realpath($this->publicDir . '/media');
        if (!$root) {
            return null;
        }
        $dir = $root . DIRECTORY_SEPARATOR . 'blog';
        if ((!is_dir($dir) && !@mkdir($dir, 0755) && !is_dir($dir)) || realpath($dir) !== $dir || !is_writable($dir)) {
            return null;
        }
        $path = $prefix . '.' . $extension;
        $tmp = @tempnam($dir, '.cover-');
        if (!$tmp) {
            return null;
        }
        try {
            if (@file_put_contents($tmp, $bytes) !== strlen($bytes) || !@chmod($tmp, 0644)
                || file_exists($this->publicDir . $path) || !@rename($tmp, $this->publicDir . $path)) {
                return null;
            }
            return $this->usable($path) ? $path : null;
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
