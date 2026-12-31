<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

final class PcComponentSpecExtractor
{
    /**
     * These keys are the normalized DescCatMerc values supplied by Runner.
     * They are more reliable than product-name keywords for the component role.
     */
    private const RUNNER_COMPONENT_TYPES = [
        'cpu' => 'cpu',
        'mainboard' => 'motherboard',
        'memorie-ram' => 'ram',
        'ssd-interni' => 'storage',
        'hard-disk-interni' => 'storage',
        'hard-disk-hdd-interni-entry' => 'storage',
        'schede-video' => 'gpu',
        'alimentatori' => 'psu',
        'case' => 'case',
        'cpu-dissipatori' => 'cooler',
        'case-ventole' => 'fan',
        'monitor-led' => 'monitor',
        'monitor-designer' => 'monitor',
        'monitor-touch' => 'monitor',
        'monitor-gaming' => 'monitor',
        'tastiere' => 'keyboard',
        'mouse' => 'mouse',
        'cuffie-e-microfoni' => 'headset',
    ];

    private const EXCLUDED_RUNNER_CATEGORIES = [
        'case-accessori',
        'hard-disk-accessori',
        'ssd-esterni',
        'hard-disk-esterni',
        'hub-usb',
        'cavi-usb',
        'docking-station',
        'wall-mount',
        'tastiere-e-mouse-accessori',
        'ram-per-server',
        'hard-disk-server',
        'nas',
    ];

    public function __construct(private PDO $db)
    {
    }

    public static function requiresCooler(string $name): bool
    {
        return (bool)preg_match('/\b(?:no[\s-]*(?:fan|cooler)|without\s+(?:fan|cooler)|senza\s+(?:ventola|dissipatore))\b/iu', $name);
    }

    /** Reference board power and minimum system PSU in watts. Unknown models require review. */
    public static function gpuPower(string $name, string $sku = ''): ?array
    {
        if (preg_match('/\b(?:laptop|notebook|mobile)\b/i', $name)) return null;
        // https://www.sapphiretech.com/en/consumer/pulse-radeon-rx-9060-xt-8g-m-gddr6
        // https://www.sapphiretech.com/en/consumer/pulse-radeon-rx-9060-xt-16g-gddr6
        // https://www.sapphiretech.com/en/consumer/nitro-radeon-rx-9060-xt-16g-gddr6
        if (preg_match('/\bSAPPHIRE\b.*\bRX\s*9060\s*XT\b/i', $name)) {
            return match (strtoupper(trim($sku))) {
                '11350-05-20G' => preg_match('/\bPULSE\b.*\b8\s*GB\b/i', $name) ? [150, 450] : null,
                '11350-03-20G' => preg_match('/\bPULSE\b.*\b16\s*GB\b/i', $name) ? [170, 450] : null,
                '11350-01-20G' => preg_match('/\bNITRO\b.*\b16\s*GB\b/i', $name) ? [182, 450] : null,
                default => null,
            };
        }
        // https://www.nvidia.com/en-us/geforce/graphics-cards/compare/
        if (!preg_match('/\bRTX\s*([45]\d{3})\s*(TI\s*SUPER|TI|SUPER)?\b/i', $name, $match)) return null;
        return match ($match[1] . strtoupper(preg_replace('/\s+/', '', $match[2] ?? ''))) {
            '5090' => [575, 1000], '5080' => [360, 850], '5070TI' => [300, 750], '5070' => [250, 650],
            '5060TI' => [180, 600], '5060' => [145, 550],
            '4090' => [450, 850], '4080SUPER', '4080' => [320, 750], '4070TISUPER', '4070TI' => [285, 700],
            '4070SUPER' => [220, 650], '4070' => [200, 650], '4060TI' => [165, 550], '4060' => [115, 550],
            default => null,
        };
    }

    public static function isMechanicalDisk(string $name): bool
    {
        return (bool)preg_match('/\b(?:hdd|hard\s*disk|meccanico)\b/i', $name);
    }

    public static function boardForm(string $name, ?string $stored): ?string
    {
        // https://www.msi.com/Motherboard/PRO-H610M-E/Specification
        if (preg_match('/\bMSI\b.*\bPRO H610M-E\b.*\bDDR5\b/i', $name)
            || preg_match('/\bmicro[\s-]*atx\b/i', $name)) return 'Micro-ATX';
        return $stored;
    }

    public static function requiresDiscreteGpu(string $name): bool
    {
        // Includes titles like "INTEL CPU ULTRA 5, 225F" and "i5-14600KF".
        return (bool)preg_match('/\b(?:i[3579]|(?:core\s+)?ultra\s+[3579]|core\s+[3579])[\s,-]*\d{3,5}\s*k?f\b/iu', $name)
            || (bool)preg_match('/\bryzen\b.*\b\d{4}\s*f\b/iu', $name);
    }

    public static function isSystemStorage(array $product): bool
    {
        $metadata = json_decode((string)($product['metadata_json'] ?? ''), true);
        $text = str_replace('_', ' ', implode(' ', [
            $product['name'] ?? '', $product['category'] ?? '', $product['subcategory'] ?? '', $product['subcategory_label'] ?? '',
            $product['interface_type'] ?? '', $metadata['raw_name'] ?? '', $metadata['runner_category'] ?? '',
        ]));
        // A portable enclosure can contain an NVMe drive. Neither that fact nor
        // an incorrect supplier category makes it an internal system disk.
        return !preg_match('/\b(?:ssd|hdd)?(?:estern[oaie]|external|portatil[ei]|portable|snapback|magsafe|thunderbolt|docking|enclosure|usb)(?![a-z])/iu', $text)
            && !preg_match('/\b(?:type[\s-]*c|box\s+(?:ssd|hdd)|(?:ssd|hdd)\s+box)\b/iu', $text);
    }

    public static function isCpuCooler(array $product): bool
    {
        $name = (string)($product['name'] ?? '');
        $description = strip_tags((string)($product['description'] ?? ''));
        if (in_array($product['subcategory'] ?? '', ['wall-mount','case-ventole','case-accessori','docking-station'], true)) return false;
        if (preg_match('/\b(?:braccio|docking|case\s+fans?|ventol[ae]\s+(?:per\s+)?case|(?:single|dual|triple)\s+pack|fan\s+kit)\b/iu', $name)) return false;
        if (preg_match('/\b(?:tipo\s*:\s*ventilatore|correttore del fattore di potenza|connettore scheda madre\s*:\s*20\+4)\b/iu', $description)) return false;
        // A standalone fan is not a cooler, but a complete AIO can include several fans.
        if (preg_match('/\b(?:fans?|ventol[ae])\b/iu', $name)
            && !preg_match('/\b(?:cpu|liquid[oa]?|aio|radiator|heatpipes?|aria|tdp|skt|socket|lga\s*\d+|am[45])\b/iu', $name)) return false;
        return true;
    }

    /**
     * @return array{synced:int, skipped:int}
     */
    public function syncCatalog(bool $dryRun = false): array
    {
        $stmt = $this->db->query(
            "SELECT id, name, sku, description, category, subcategory, subcategory_label, tags
             FROM products
             WHERE category IN ('componenti','gaming','monitor','accessori','server')
                OR subcategory IN ('cpu','mainboard','memorie-ram','ssd-interni','hard-disk-interni','schede-video')
                OR EXISTS (SELECT 1 FROM pc_component_specs old_spec WHERE old_spec.product_id=products.id)"
        );

        $stats = ['synced' => 0, 'skipped' => 0];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $product) {
            $spec = $this->infer($product);
            if ($spec === null) {
                if (!$dryRun) {
                    $this->db->prepare('DELETE FROM pc_component_specs WHERE product_id = :id')
                        ->execute(['id' => (int)$product['id']]);
                }
                $stats['skipped']++;
                continue;
            }
            if (!$dryRun) {
                $this->upsert((int)$product['id'], $spec);
            }
            $stats['synced']++;
        }

        return $stats;
    }

    /**
     * @param array<string,mixed> $product
     * @return array<string,mixed>|null
     */
    public function infer(array $product): ?array
    {
        $name = (string)($product['name'] ?? '');
        $category = (string)($product['category'] ?? '');
        $subcategory = (string)($product['subcategory'] ?? '');
        $label = (string)($product['subcategory_label'] ?? '');
        $tags = (string)($product['tags'] ?? '');
        $description = html_entity_decode(strip_tags((string)($product['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $nameHaystack = mb_strtolower($name, 'UTF-8');
        $descriptionHaystack = mb_strtolower($description, 'UTF-8');
        $haystack = mb_strtolower(implode(' ', [$name, $description, $category, $subcategory, $label, $tags]), 'UTF-8');

        $type = $this->componentType($haystack, $category, $subcategory);
        if ($type === null || ($type === 'storage' && !self::isSystemStorage($product))
            || ($type === 'cooler' && !self::isCpuCooler($product))) {
            return null;
        }

        $socket = $this->socket($haystack, $type);
        $chipset = $this->chipset($haystack);
        $memoryType = $this->memoryType($nameHaystack, $descriptionHaystack, $socket, $chipset, $type);
        $formFactor = $this->formFactor($haystack, $type);
        $wattage = $type === 'gpu' ? (self::gpuPower($name, (string)($product['sku'] ?? ''))[0] ?? null) : $this->wattage($haystack, $type);
        $capacity = in_array($type, ['ram', 'storage'], true) ? PcMemory::capacity($name, $description, $type === 'ram') : null;
        $interface = $this->interfaceType($nameHaystack, $type);
        if ($type === 'storage' && !self::isMechanicalDisk($name)) $interface ??= $this->interfaceType($haystack, $type);
        if ($type === 'motherboard') $formFactor = self::boardForm($name, $formFactor);
        $platform = $this->platformBrand($haystack, $socket, $chipset);
        $metadata = [
            'extraction_version' => 2,
            'supports_form_factors' => $type === 'case' ? $this->supportedFormFactors($formFactor) : [],
            'integrated_graphics' => $type === 'cpu' ? $this->integratedGraphics($haystack, $socket) : null,
            'raw_name' => $name,
            'runner_category' => $label ?: $subcategory,
        ];
        if ($type === 'ram') $metadata = array_replace($metadata, PcMemory::ram($name, $description));
        if ($type === 'motherboard') $metadata = array_replace($metadata, PcMemory::motherboard($name, $description));
        $verified = require BASE_PATH . '/database/pc-verified-specs.php';
        $correction = $verified[strtoupper(trim((string)($product['sku'] ?? '')))] ?? null;
        if (is_array($correction) && preg_match($correction['title_pattern'], $name)) {
            $metadata = array_replace($metadata, $correction['metadata'] ?? []);
            $metadata['verified_source'] = $correction['source'];
            $formFactor = $correction['specs']['form_factor'] ?? $formFactor;
        }

        return [
            'component_type' => $type,
            'platform_brand' => $platform,
            'socket' => $socket,
            'chipset' => $chipset,
            'memory_type' => $memoryType,
            'form_factor' => $formFactor,
            'wattage' => $wattage,
            'capacity_gb' => $capacity,
            'interface_type' => $interface,
            'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'confidence' => $this->confidence($type, $socket, $memoryType, $wattage, $formFactor),
        ];
    }

    /**
     * @param array<string,mixed> $spec
     */
    private function upsert(int $productId, array $spec): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO pc_component_specs
                (product_id, component_type, platform_brand, socket, chipset, memory_type, form_factor, wattage, capacity_gb, interface_type, metadata_json, confidence)
             VALUES
                (:product_id, :component_type, :platform_brand, :socket, :chipset, :memory_type, :form_factor, :wattage, :capacity_gb, :interface_type, :metadata_json, :confidence)
             ON DUPLICATE KEY UPDATE
                component_type = VALUES(component_type),
                platform_brand = VALUES(platform_brand),
                socket = VALUES(socket),
                chipset = VALUES(chipset),
                memory_type = VALUES(memory_type),
                form_factor = VALUES(form_factor),
                wattage = VALUES(wattage),
                capacity_gb = VALUES(capacity_gb),
                interface_type = VALUES(interface_type),
                metadata_json = VALUES(metadata_json),
                confidence = VALUES(confidence)'
        );
        $stmt->execute(['product_id' => $productId] + $spec);
    }

    private function componentType(string $haystack, string $category, string $subcategory): ?string
    {
        $category = mb_strtolower($category, 'UTF-8');
        $sub = mb_strtolower($subcategory, 'UTF-8');
        if (isset(self::RUNNER_COMPONENT_TYPES[$sub])) {
            return self::RUNNER_COMPONENT_TYPES[$sub];
        }
        if (in_array($sub, self::EXCLUDED_RUNNER_CATEGORIES, true)) {
            return null;
        }
        // Do not mistake NAS, server RAM or notebooks for loose PC components
        // merely because their detailed description mentions DDR, SSD or a GPU.
        if (!in_array($category, ['componenti', 'gaming', 'monitor', 'accessori'], true)) {
            return null;
        }
        $portableBundle = preg_match('/\b(notebook|laptop|loq\s*15|tuf\s+gaming\s+a15|vivobook|ideapad|macbook)\b/u', $haystack)
            || preg_match('/\b(rtx|radeon|geforce).{0,24}\/\s*(?:ryzen|i[3579]|core)\b/u', $haystack)
            || preg_match('/\b(?:ryzen|i[3579]|core).{0,24}\/\s*(?:rtx|radeon|geforce)\b/u', $haystack);

        if (str_contains($haystack, 'ventola')) return 'fan';
        if (str_contains($haystack, 'dissipatore') || str_contains($haystack, 'aio ')) return 'cooler';
        if (preg_match('/\b(cpu|processore|processor)\b/u', $haystack)) return 'cpu';
        if (str_contains($haystack, 'mainboard') || str_contains($haystack, 'motherboard') || str_contains($haystack, 'scheda madre')) return 'motherboard';
        if (preg_match('/\b(ddr[45]|dimm|sodimm)\b/u', $haystack)) return 'ram';
        if (preg_match('/\b(nvme|m\.2|sata|ssd|hdd)\b/u', $haystack)) return 'storage';
        if (!$portableBundle && preg_match('/\b(scheda video|geforce\s+rtx|rtx\s*\d{4}|radeon\s+rx|rx\s*\d{4}|arc\s+[ab])\b/u', $haystack)) return 'gpu';
        if (preg_match('/\b(psu|alimentatore|80\+|80 plus)\b/u', $haystack)) return 'psu';
        if (preg_match('/\b(case|tower)\b/u', $haystack)) return 'case';
        if (str_contains($sub, 'monitor') || preg_match('/\bmonitor\b/u', $haystack)) return 'monitor';
        if (str_contains($sub, 'tastiere') || preg_match('/\b(tastiera|keyboard)\b/u', $haystack)) return 'keyboard';
        if ($sub === 'mouse' || preg_match('/\bmouse\b/u', $haystack)) return 'mouse';
        if (str_contains($sub, 'cuffie') || preg_match('/\b(cuffie|headset)\b/u', $haystack)) return 'headset';

        return null;
    }

    private function socket(string $haystack, string $type): ?string
    {
        if (preg_match('/\b(am5|am4|lga\s*1851|lga\s*1700|swrx8|strx4|tr5)\b/u', $haystack, $m)) {
            return strtoupper(str_replace(' ', '', $m[1]));
        }
        if ($type === 'cpu') {
            if (preg_match('/\bryzen\s+(?:[3579]\s*)?(?:7|8|9)\d{3}\b/u', $haystack)) return 'AM5';
            if (preg_match('/\bryzen\s+(?:[3579]\s*)?[1-5]\d{3}\b/u', $haystack)) return 'AM4';
            if (preg_match('/\bcore\s+ultra\s+[3579]\s+2\d{2}/u', $haystack)) return 'LGA1851';
            if (preg_match('/\bi[3579]-1[234]\d{3}\b/u', $haystack)) return 'LGA1700';
        }
        if ($type === 'motherboard') {
            $chipset = $this->chipset($haystack);
            if ($chipset !== null) {
                if (in_array($chipset, ['A620', 'B650', 'B850', 'X670', 'X670E', 'X870', 'X870E'], true)) return 'AM5';
                if (in_array($chipset, ['A520', 'B450', 'B550', 'X570'], true)) return 'AM4';
                if (in_array($chipset, ['H810', 'B860', 'H870', 'Z890'], true)) return 'LGA1851';
                if (in_array($chipset, ['H610', 'B660', 'B760', 'H670', 'H770', 'Z690', 'Z790'], true)) return 'LGA1700';
            }
        }

        return null;
    }

    private function chipset(string $haystack): ?string
    {
        if (preg_match('/\b(x870e|x870|b850|x670e|x670|b650|a620|x570|b550|b450|a520|z890|h870|b860|h810|z790|z690|h770|h670|b760|b660|h610)\b/u', $haystack, $m)) {
            return strtoupper($m[1]);
        }

        return null;
    }

    private function memoryType(string $name, string $description, ?string $socket, ?string $chipset, string $type): ?string
    {
        $nameType = $this->explicitMemoryType($name);
        $descriptionType = $this->explicitMemoryType($description);
        // A conflicting supplier title and datasheet is unsafe data. Keep it
        // unknown so the strict compatibility check excludes that SKU.
        if ($nameType !== null && $descriptionType !== null && $nameType !== $descriptionType) {
            return null;
        }
        if ($nameType !== null) return $nameType;
        if ($descriptionType !== null) return $descriptionType;
        if ($type === 'cpu' || $type === 'motherboard') {
            if ($socket === 'AM5' || $socket === 'LGA1851') return 'DDR5';
            if ($socket === 'AM4') return 'DDR4';
            if ($chipset !== null && in_array($chipset, ['Z890', 'B860', 'H810', 'X870', 'B850', 'X670', 'B650', 'A620'], true)) return 'DDR5';
        }

        return null;
    }

    private function explicitMemoryType(string $haystack): ?string
    {
        // Product feeds commonly use compact forms such as "2DDR5" and "DIMMDDR5".
        // Do not treat GDDR graphics memory as system RAM.
        if (preg_match('/(?<!g)ddr\s*5(?=\b|\d)/u', $haystack)) return 'DDR5';
        if (preg_match('/(?<!g)ddr\s*4(?=\b|\d)/u', $haystack)) return 'DDR4';

        return null;
    }

    private function formFactor(string $haystack, string $type): ?string
    {
        if (!in_array($type, ['motherboard', 'case'], true)) {
            return null;
        }
        if (preg_match('/\b(e-?atx|extended\s+atx)\b/u', $haystack)) return 'E-ATX';
        if (preg_match('/\b(micro[\s-]*atx|m-atx|matx)\b/u', $haystack)) return 'Micro-ATX';
        if (preg_match('/\b(mini\s*itx|itx)\b/u', $haystack)) return 'Mini-ITX';
        if (preg_match('/\batx\b/u', $haystack)) return 'ATX';

        return null;
    }

    private function wattage(string $haystack, string $type): ?int
    {
        if ($type === 'psu' && preg_match('/\b([4-9]\d{2}|1[0-9]{3})\s*w\b/u', $haystack, $m)) {
            return (int)$m[1];
        }
        if ($type === 'cpu') {
            if (str_contains($haystack, 'x3d')) return 140;
            if (preg_match('/\b(ryzen\s+9|core\s+(?:ultra\s+)?9|i9-)\b/u', $haystack)) return 170;
            if (preg_match('/\b(ryzen\s+7|core\s+(?:ultra\s+)?7|i7-)\b/u', $haystack)) return 125;
            if (preg_match('/\b(ryzen\s+5|core\s+(?:ultra\s+)?5|i5-)\b/u', $haystack)) return 95;
            if (preg_match('/\b(ryzen\s+3|core\s+(?:ultra\s+)?3|i3-)\b/u', $haystack)) return 75;
        }

        return null;
    }

    private function interfaceType(string $haystack, string $type): ?string
    {
        if ($type !== 'storage') {
            return null;
        }
        if (str_contains($haystack, 'sata')) return 'SATA';
        if (str_contains($haystack, 'nvme') || (preg_match('/\bm[.,]2\b/u', $haystack) && preg_match('/\bpci[\s-]*e/u', $haystack))) return 'NVMe M.2';

        return null;
    }

    private function platformBrand(string $haystack, ?string $socket, ?string $chipset): ?string
    {
        if (str_contains($haystack, 'amd') || in_array($socket, ['AM4', 'AM5'], true) || in_array((string)$chipset, ['A620', 'B650', 'B850', 'X670', 'X670E', 'X870', 'X870E', 'B550', 'X570'], true)) return 'amd';
        if (str_contains($haystack, 'intel') || in_array($socket, ['LGA1700', 'LGA1851'], true) || in_array((string)$chipset, ['Z890', 'B860', 'H810', 'Z790', 'B760'], true)) return 'intel';

        return null;
    }

    private function integratedGraphics(string $haystack, ?string $socket): ?bool
    {
        if (self::requiresDiscreteGpu($haystack)) {
            return false;
        }
        if (preg_match('/\b(?:i[3579]|(?:core\s+)?ultra\s+[3579]|core\s+[3579])[\s,-]*\d{3,5}[a-z]*\b/u', $haystack)) {
            return true;
        }
        if (preg_match('/\bryzen\b.*\b(?:\d{4}g|apu|vega|radeon graphics)\b/u', $haystack)) {
            return true;
        }
        if ($socket === 'AM5') {
            return true;
        }
        if ($socket === 'AM4') {
            return false;
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function supportedFormFactors(?string $formFactor): array
    {
        return match ($formFactor) {
            'E-ATX' => ['E-ATX', 'ATX', 'Micro-ATX', 'Mini-ITX'],
            'ATX' => ['ATX', 'Micro-ATX', 'Mini-ITX'],
            'Micro-ATX' => ['Micro-ATX', 'Mini-ITX'],
            'Mini-ITX' => ['Mini-ITX'],
            default => [],
        };
    }

    private function confidence(string $type, ?string $socket, ?string $memoryType, ?int $wattage, ?string $formFactor): int
    {
        $score = 50;
        if (in_array($type, ['cpu', 'motherboard'], true) && $socket !== null) $score += 30;
        if (in_array($type, ['ram', 'cpu', 'motherboard'], true) && $memoryType !== null) $score += 20;
        if (in_array($type, ['psu', 'cpu', 'gpu'], true) && $wattage !== null) $score += 20;
        if (in_array($type, ['case', 'motherboard'], true) && $formFactor !== null) $score += 20;

        return min(100, $score);
    }
}
