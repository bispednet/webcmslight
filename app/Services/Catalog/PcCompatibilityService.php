<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

final class PcCompatibilityService
{
    public const DEFAULT_CASE_IMAGE = '/media/banners/pc-gaming-1.png';

    public const SLOT_LABELS = [
        'cpu' => 'Processore',
        'motherboard' => 'Scheda madre',
        'ram' => 'Memoria RAM',
        'storage' => 'SSD / storage',
        'gpu' => 'Scheda video',
        'psu' => 'Alimentatore',
        'case' => 'Case',
        'cooler' => 'Raffreddamento CPU',
        'fan' => 'Ventole',
        'monitor' => 'Monitor',
        'keyboard' => 'Tastiera',
        'mouse' => 'Mouse',
        'headset' => 'Cuffie',
    ];

    private const SLOT_ORDER = [
        'cpu', 'motherboard', 'ram', 'storage', 'gpu', 'psu', 'case', 'cooler', 'fan', 'monitor', 'keyboard', 'mouse', 'headset',
    ];

    private array $catalogConfig;
    private array $specCache = [];
    private array $optionRows = [];
    private string $catalogVisibility;

    public function __construct(private PDO $db)
    {
        $this->catalogConfig = CatalogPricing::configuration($db, (array)(\App\Core\Container::get('config', [])['catalog'] ?? []));
        $this->catalogVisibility = CatalogSaleGuard::visibilitySql($db, $this->catalogConfig, 'p', includeBuilds: false);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function configuratorForProduct(int $buildProductId, bool $withOptions = true): ?array
    {
        $build = $this->build($buildProductId);
        if ($build === null) {
            return null;
        }

        $items = $this->buildItems($buildProductId);
        $selected = [];
        $components = [];
        $quantities = [];
        foreach ($items as $item) {
            $type = (string)$item['component_type'];
            $selected[$type] = (int)$item['component_product_id'];
            $components[$type] = $item;
            $quantities[$type] = max(1, (int)$item['qty']);
        }

        return $this->selectionSummary($selected, $quantities, $withOptions) + [
            'build' => $build,
            'slot_labels' => self::SLOT_LABELS,
            'selected' => $selected,
            'components' => $components,

        ];
    }

    /**
     * @param array<string,int> $selected
     * @return array<string,array<int,array<string,mixed>>>
     */
    public function optionsForSelection(array $selected, array $quantities = []): array
    {
        $options = [];
        foreach (self::SLOT_ORDER as $type) {
            $slotOptions = $this->optionsForSlot($type, $selected, 500, $quantities);
            $selectedId = (int)($selected[$type] ?? 0);
            $selectedOption = $selectedId > 0 ? $this->selectedOptionForSlot($type, $selectedId, $selected, $quantities) : null;
            if ($selectedOption !== null && !in_array($selectedId, array_column($slotOptions, 'id'), true)) {
                $slotOptions[] = $selectedOption;
            }
            $this->sortOptionsByPrice($slotOptions);
            $options[$type] = $slotOptions;
        }

        return $options;
    }

    /**
     * @param array<string,int> $selected
     * @return array<string,mixed>
     */
    public function selectionSummary(array $selected, array $quantities = [], bool $withOptions = true): array
    {
        $valid = $this->selectionIsValid($selected, $quantities);
        $memory = $this->memorySelection($selected, $quantities);
        return [
            'selected' => $selected,
            'quantities' => array_replace(array_fill_keys(array_keys($selected), 1), $quantities),
            'memory' => $memory,
            'options' => $withOptions ? $this->optionsForSelection($selected, $quantities) : [],
            'total' => $valid ? $this->selectionTotal($selected, $quantities) : 0.0,
            // A withdrawn component disappears from selectedSpecs. Never size a PSU on a partial build.
            'recommended_wattage' => $valid ? $this->recommendedPsuWattage($this->selectedSpecs($selected)) : 0,
            'stock' => $valid ? $this->selectionStock($selected, $quantities) : ['available' => false, 'qty' => 0, 'label' => 'Configurazione da verificare'],
            'valid' => $valid,
        ];
    }

    /** Refresh saved PC quotes after every successful supplier sync. */
    public function refreshBuildProducts(): array
    {
        $stats = ['updated' => 0, 'blocked' => 0];
        $rows = $this->db->query("SELECT p.id,p.content_html FROM products p INNER JOIN pc_builds b ON b.product_id=p.id WHERE p.sku LIKE 'BISBUILD-%'")->fetchAll(PDO::FETCH_ASSOC);
        $update = $this->db->prepare('UPDATE products SET price=:price,sale_price=NULL,stock_status=:status,stock_qty=:qty,
            image_url=:image,content_html=:content,updated_at=NOW() WHERE id=:id');
        foreach ($rows as $row) {
            $summary = $this->configuratorForProduct((int)$row['id'], false);
            $metadata = json_decode((string)($summary['build']['metadata_json'] ?? ''), true);
            $available = $summary !== null && $summary['valid'] && $summary['stock']['available']
                && ($metadata['validation_version'] ?? null) === 2
                && ($metadata['selected'] ?? []) == $summary['selected']
                && array_replace(array_fill_keys(array_keys($summary['selected']), 1), (array)($metadata['quantities'] ?? [])) == $summary['quantities'];
            // Only replace the generated total and power guidance. Preserve other edited HTML.
            $price = $available ? 'EUR ' . number_format((float)$summary['total'], 2, ',', '.') : 'da verificare';
            $content = preg_replace('~(Totale componenti attuale: <strong>)(?:EUR [0-9.,]+|da verificare)(</strong>)~',
                '$1' . $price . '$2', (string)$row['content_html'], 1);
            $power = $available && $summary['recommended_wattage'] > 0 ? $summary['recommended_wattage'] . 'W o superiore' : 'da verificare';
            $content = preg_replace('~(?<=Alimentatore consigliato: <strong>)(?:\d+W o superiore|da verificare)(?=</strong>)~',
                $power, (string)$content, 1);
            $update->execute([
                'price' => $available ? $summary['total'] : null, 'status' => $available ? 'disponibile' : 'sospeso',
                'qty' => $available ? $summary['stock']['qty'] : 0, 'id' => $row['id'],
                'image' => trim((string)($summary['components']['case']['image_url'] ?? '')) ?: self::DEFAULT_CASE_IMAGE,
                'content' => $row['content_html'] === null ? null : $content,
            ]);
            $stats[$available ? 'updated' : 'blocked']++;
        }
        return $stats;
    }

    public function selectionPrice(array $selected, array $quantities = []): float
    {
        return $this->selectionTotal($selected, $quantities);
    }

    public function memorySelection(array $selected, array $quantities = []): array
    {
        $board = $this->specForProduct((int)($selected['motherboard'] ?? 0)) ?? [];
        $ram = $this->specForProduct((int)($selected['ram'] ?? 0)) ?? [];
        $m = PcMemory::metadata($ram); $b = PcMemory::metadata($board);
        $quantity = (int)($quantities['ram'] ?? 1);
        $perUnit = (int)($m['ram_modules_per_unit'] ?? 1);
        $choices = [];
        foreach (PcMemory::allowedQuantities($board, $ram) as $q) {
            if ($q > (int)($ram['stock_qty'] ?? 0)) continue;
            $modules = $q * $perUnit; $capacity = $q * (int)($ram['capacity_gb'] ?? 0);
            $choices[] = ['quantity' => $q, 'modules' => $modules, 'total_gb' => $capacity,
                'price' => round($q * (float)(($ram['sale_price'] ?? null) ?: ($ram['price'] ?? 0)), 2),
                'label' => $modules . ' banchi - ' . $modules . ' x ' . (int)($m['ram_module_capacity_gb'] ?? 0) . ' GB = ' . $capacity . ' GB' . ($perUnit > 1 ? ' (' . $q . ' kit)' : '')];
        }
        return ['quantity' => $quantity, 'modules' => $quantity * $perUnit,
            'total_gb' => $quantity * (int)($ram['capacity_gb'] ?? 0), 'slots' => $b['memory_slots'] ?? null,
            'modules_per_unit' => $perUnit, 'choices' => $choices];
    }

    /**
     * @param array<string,int> $selected
     */
    public function selectionIsValid(array $selected, array $quantities = []): bool
    {
        foreach (['cpu', 'motherboard', 'ram', 'storage', 'case'] as $required) if (empty($selected[$required])) return false;
        foreach ($quantities as $slot => $qty) if (!isset($selected[$slot]) || !is_int($qty) || ($slot === 'ram' ? !in_array($qty, [1, 2, 4], true) : $qty !== 1)) return false;
        $selectedSpecs = $this->selectedSpecs($selected);
        if (!$this->hasEnoughPower($selectedSpecs)) return false;
        if (!in_array((int)($quantities['ram'] ?? 1), PcMemory::allowedQuantities($selectedSpecs['motherboard'] ?? [], $selectedSpecs['ram'] ?? []), true)) return false;
        if (isset($selectedSpecs['cpu']) && empty($selectedSpecs['gpu']) && $this->cpuRequiresDiscreteGpu($selectedSpecs['cpu'])) {
            return false;
        }
        if (empty($selectedSpecs['cooler']) && PcComponentSpecExtractor::requiresCooler((string)($selectedSpecs['cpu']['name'] ?? ''))) {
            return false;
        }
        if (isset($selectedSpecs['motherboard'], $selectedSpecs['ram'])
            && !$this->sameKnown(
                (string)($selectedSpecs['motherboard']['memory_type'] ?? ''),
                (string)($selectedSpecs['ram']['memory_type'] ?? '')
            )) {
            return false;
        }

        foreach ($selected as $type => $id) {
            $spec = $this->specForProduct($id);
            if ($spec === null || (string)$spec['component_type'] !== $type) {
                return false;
            }
            if ((int)($quantities[$type] ?? 1) > (int)($spec['stock_qty'] ?? 0)) return false;
            $other = $selected;
            unset($other[$type]);
            if (!$this->candidateCompatible($spec, $type, $this->selectedSpecs($other))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string,int> $selected
     * @return array<int,array<string,mixed>>
     */
    public function optionsForSlot(string $type, array $selected, int $limit = 60, array $quantities = []): array
    {
        $otherSelected = $selected;
        unset($otherSelected[$type]);
        $selectedSpecs = $this->selectedSpecs($otherSelected);

        if (!isset($this->optionRows[$type])) {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.sku, p.slug, p.price, p.sale_price, p.stock_status, p.stock_qty, p.image_url, p.category, p.subcategory, p.subcategory_label,
                    CASE WHEN s.component_type='cooler' THEN LEFT(p.description,500) END AS description,
                    s.component_type, s.platform_brand, s.socket, s.chipset, s.memory_type, s.form_factor,
                    s.wattage, s.capacity_gb, s.interface_type, s.metadata_json, s.confidence
             FROM pc_component_specs s
             INNER JOIN products p ON p.id = s.product_id
             WHERE s.component_type = :type
               AND {$this->catalogVisibility}
               AND COALESCE(p.stock_status, '') NOT IN ('esaurito','ritirato','outofstock','non disponibile')
             ORDER BY CASE WHEN COALESCE(p.sale_price, p.price, 0) > 0 THEN 0 ELSE 1 END,
                      COALESCE(p.sale_price, p.price, 999999) ASC,
                      p.name ASC, p.id ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':limit', 2000, PDO::PARAM_INT);
        $stmt->execute();

            $this->optionRows[$type] = array_map($this->effectiveSpec(...), $stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        $out = [];
        foreach ($this->optionRows[$type] as $row) {
            if ($type === 'ram' && $this->ramLooksUnsuitable((string)($row['name'] ?? ''))) {
                continue;
            }
            // Do not suggest a single-slot change that would invalidate the rest of the build.
            if ($type === 'ram' && ((int)($quantities['ram'] ?? 1) > (int)$row['stock_qty']
                || !in_array((int)($quantities['ram'] ?? 1), PcMemory::allowedQuantities($selectedSpecs['motherboard'] ?? [], $row), true))) {
                continue;
            }
            if ($type === 'cpu' && ((!isset($selectedSpecs['gpu']) && $this->cpuRequiresDiscreteGpu($row))
                || (!isset($selectedSpecs['cooler']) && PcComponentSpecExtractor::requiresCooler($row['name']))
                || (!empty($selectedSpecs['cooler']['socket']) && $selectedSpecs['cooler']['socket'] !== $row['socket']))) continue;
            // A saved optional accessory may remain selected. Never add it to new plans or alternatives.
            if (in_array($type, ['keyboard', 'mouse', 'headset'], true)
                && preg_match('/\b(?:ipad|macbook|touch\s*id|apple\s+magic|(?:per|for)\s+mac)\b/i', $row['name'])) continue;
            if ($type === 'motherboard' && isset($selectedSpecs['ram']) && !in_array((int)($quantities['ram'] ?? 1), PcMemory::allowedQuantities($row, $selectedSpecs['ram']), true)) continue;
            if ($type === 'gpu' && $this->gpuLooksUnsuitable((string)($row['name'] ?? ''))) {
                continue;
            }
            if (!$this->candidateCompatible($row, $type, $selectedSpecs)) {
                continue;
            }
            $out[] = $this->formatOption($row);
        }

        return array_slice($out, 0, $limit);
    }

    /** @param array<int,array<string,mixed>> $options */
    private function sortOptionsByPrice(array &$options): void
    {
        usort($options, static function (array $a, array $b): int {
            $priceA = (float)($a['price'] ?? 0);
            $priceB = (float)($b['price'] ?? 0);
            $knownA = $priceA > 0;
            $knownB = $priceB > 0;
            if ($knownA !== $knownB) {
                return $knownA ? -1 : 1;
            }
            if ($priceA !== $priceB) {
                return $priceA <=> $priceB;
            }

            return strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
        });
    }

    /**
     * A valid base component must remain selectable even when it falls below
     * the option list limit; otherwise the browser silently selects option one.
     *
     * @param array<string,int> $selected
     * @return array<string,mixed>|null
     */
    private function selectedOptionForSlot(string $type, int $productId, array $selected, array $quantities = []): ?array
    {
        $row = $this->specForProduct($productId);
        if ($row === null || (string)$row['component_type'] !== $type) {
            return null;
        }
        if ($type === 'ram' && $this->ramLooksUnsuitable((string)($row['name'] ?? ''))) {
            return null;
        }
        if ($type === 'gpu' && $this->gpuLooksUnsuitable((string)($row['name'] ?? ''))) {
            return null;
        }

        $otherSelected = $selected;
        unset($otherSelected[$type]);
        if (!$this->candidateCompatible($row, $type, $this->selectedSpecs($otherSelected))) {
            return null;
        }

        if ($type === 'ram' && !in_array((int)($quantities['ram'] ?? 1), PcMemory::allowedQuantities($this->selectedSpecs($otherSelected)['motherboard'] ?? [], $row), true)) return null;
        return $this->formatOption($row);
    }

    /**
     * @param array<string,int> $selected
     * @return array<string,array<string,mixed>>
     */
    private function selectedSpecs(array $selected): array
    {
        $specs = [];
        foreach ($selected as $type => $id) {
            $spec = $this->specForProduct((int)$id);
            if ($spec !== null) {
                $specs[$type] = $spec;
            }
        }

        return $specs;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function specForProduct(int $productId): ?array
    {
        if (array_key_exists($productId, $this->specCache)) return $this->specCache[$productId];
        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.sku, p.slug, p.price, p.sale_price, p.stock_status, p.stock_qty, p.image_url, p.category, p.subcategory, p.subcategory_label,
                    CASE WHEN s.component_type='cooler' THEN LEFT(p.description,500) END AS description,
                    s.component_type, s.platform_brand, s.socket, s.chipset, s.memory_type, s.form_factor,
                    s.wattage, s.capacity_gb, s.interface_type, s.metadata_json, s.confidence
             FROM pc_component_specs s
             INNER JOIN products p ON p.id = s.product_id
             WHERE s.product_id = :id AND {$this->catalogVisibility}
             LIMIT 1"
        );
        $stmt->execute(['id' => $productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $this->specCache[$productId] = ($row ? $this->effectiveSpec($row) : null);
    }

    // Apply safety corrections immediately, even before the next overnight extraction.
    private function effectiveSpec(array $row): array
    {
        if ($row['component_type'] === 'gpu') {
            [$row['wattage'], $row['minimum_psu']] = PcComponentSpecExtractor::gpuPower($row['name'], (string)$row['sku']) ?? [null, null];
        } elseif ($row['component_type'] === 'motherboard') {
            $row['form_factor'] = PcComponentSpecExtractor::boardForm($row['name'], $row['form_factor']);
        } elseif ($row['component_type'] === 'storage' && $row['interface_type'] === 'NVMe M.2' && PcComponentSpecExtractor::isMechanicalDisk($row['name'])) {
            $row['interface_type'] = null;
        }
        return $row;
    }

    private function hasEnoughPower(array $specs): bool
    {
        if (isset($specs['gpu']) && empty($specs['gpu']['wattage'])) return false;
        $supply = (int)($specs['psu']['wattage'] ?? 0);
        if (!isset($specs['psu'])) {
            if (!preg_match('/\b(?:psu|alimentatore)\s*(\d{3,4})\s*w\b|\b(\d{3,4})\s*w\s*(?:psu|alimentatore)\b/i',
                (string)($specs['case']['name'] ?? ''), $matches)) return false;
            $supply = (int)($matches[1] ?: $matches[2]);
        }
        return $supply > 0 && $supply >= $this->recommendedPsuWattage($specs);
    }

    /**
     * @param array<string,mixed> $candidate
     * @param array<string,array<string,mixed>> $selected
     */
    private function candidateCompatible(array $candidate, string $type, array $selected): bool
    {
        if ($type === 'storage' && !PcComponentSpecExtractor::isSystemStorage($candidate)) return false;
        if ($type === 'cooler' && !PcComponentSpecExtractor::isCpuCooler($candidate)) return false;
        if (isset($selected['cpu']) && in_array($type, ['motherboard', 'cooler'], true)) {
            if ($type === 'cooler' && trim((string)($candidate['socket'] ?? '')) === '') {
                return true;
            }
            if (!$this->sameKnown((string)($candidate['socket'] ?? ''), (string)($selected['cpu']['socket'] ?? ''))) {
                return false;
            }
        }
        if (isset($selected['motherboard']) && $type === 'cpu') {
            if (!$this->sameKnown((string)($candidate['socket'] ?? ''), (string)($selected['motherboard']['socket'] ?? ''))) {
                return false;
            }
        }

        if (isset($selected['motherboard']) && $type === 'ram') {
            if (!$this->sameKnown((string)($candidate['memory_type'] ?? ''), (string)($selected['motherboard']['memory_type'] ?? ''))) {
                return false;
            }
        }
        if (isset($selected['ram']) && $type === 'motherboard') {
            if (!$this->sameKnown((string)($candidate['memory_type'] ?? ''), (string)($selected['ram']['memory_type'] ?? ''))) {
                return false;
            }
        }

        if (isset($selected['motherboard']) && $type === 'case') {
            $boardForm = (string)($selected['motherboard']['form_factor'] ?? '');
            if ($boardForm !== '' && !$this->caseSupports($candidate, $boardForm)) {
                return false;
            }
        }
        if (isset($selected['case']) && $type === 'motherboard') {
            $boardForm = (string)($candidate['form_factor'] ?? '');
            if ($boardForm !== '' && !$this->caseSupports($selected['case'], $boardForm)) {
                return false;
            }
        }

        if ($type === 'gpu' && empty($candidate['wattage'])) return false;
        if (in_array($type, ['cpu','gpu','psu','case'], true)) {
            $combined = [$type => $candidate] + $selected;
            // The planner chooses its GPU before the PSU and case.
            if ((isset($combined['psu']) || isset($combined['case'])) && !$this->hasEnoughPower($combined)) return false;
        }

        return true;
    }

    private function sameKnown(string $a, string $b): bool
    {
        $a = strtoupper(trim($a));
        $b = strtoupper(trim($b));

        return $a !== '' && $b !== '' && $a === $b;
    }

    private function ramLooksUnsuitable(string $name): bool
    {
        return empty(PcMemory::ram($name, '')['desktop_ram']);
    }

    private function gpuLooksUnsuitable(string $name): bool
    {
        return (bool)preg_match('/\b(gt\s*710|gt\s*730|gt\s*1030)\b/u', mb_strtolower($name, 'UTF-8'));
    }

    /**
     * @param array<string,mixed> $caseSpec
     */
    private function caseSupports(array $caseSpec, string $boardForm): bool
    {
        $metadata = json_decode((string)($caseSpec['metadata_json'] ?? ''), true);
        $supported = is_array($metadata) ? (array)($metadata['supports_form_factors'] ?? []) : [];
        if ($supported === []) {
            return false;
        }

        return in_array($boardForm, $supported, true);
    }

    /**
     * @param array<string,array<string,mixed>> $selectedSpecs
     */
    private function recommendedPsuWattage(array $selectedSpecs): int
    {
        $cpu = (int)($selectedSpecs['cpu']['wattage'] ?? 0);
        $gpu = (int)($selectedSpecs['gpu']['wattage'] ?? 0);
        if (($cpu === 0 && $gpu === 0) || (isset($selectedSpecs['gpu']) && $gpu === 0)) {
            return 0;
        }

        $raw = $cpu + $gpu + 150;
        return max((int)(ceil($raw / 50) * 50), (int)($selectedSpecs['gpu']['minimum_psu'] ?? 0));
    }

    /**
     * @param array<string,int> $selected
     */
    private function selectionTotal(array $selected, array $quantities = []): float
    {
        if ($selected === []) {
            return 0.0;
        }
        $ids = array_values(array_unique(array_map('intval', $selected)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $visibility = CatalogSaleGuard::visibilitySql($this->db, $this->catalogConfig, includeBuilds: false);
        $stmt = $this->db->prepare("SELECT id, COALESCE(NULLIF(sale_price,0), price, 0) price FROM products WHERE {$visibility} AND id IN ({$placeholders})");
        $stmt->execute($ids);
        $prices = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        if (count($prices) !== count($ids)) return 0.0;
        $total = 0.0;
        foreach ($selected as $slot => $id) {
            $total += (float)($prices[$id] ?? 0) * (int)($quantities[$slot] ?? 1);
        }

        return round($total, 2);
    }

    /**
     * @param array<string,int> $selected
     * @return array{available:bool,qty:int,label:string}
     */
    private function selectionStock(array $selected, array $quantities = []): array
    {
        if ($selected === []) {
            return ['available' => false, 'qty' => 0, 'label' => 'Su richiesta'];
        }

        $ids = array_values(array_unique(array_map('intval', $selected)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id IN ({$placeholders})");
        $stmt->execute($ids);

        $byId = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $byId[(int)$row['id']] = $row;
        }

        $minQty = null;
        foreach ($selected as $slot => $id) {
            $row = $byId[(int)$id] ?? null;
            if ($row === null || CatalogSaleGuard::reason($row, $this->catalogConfig) !== null) {
                return ['available' => false, 'qty' => 0, 'label' => 'Su richiesta'];
            }
            $qty = intdiv(max(0, (int)($row['stock_qty'] ?? 0)), max(1, (int)($quantities[$slot] ?? 1)));
            $minQty = $minQty === null ? $qty : min($minQty, $qty);
        }

        $qty = max(0, (int)($minQty ?? 0));
        if ($qty <= 0) {
            return ['available' => false, 'qty' => 0, 'label' => 'Su richiesta'];
        }

        return ['available' => true, 'qty' => $qty, 'label' => 'Disponibile · ' . $qty . ' pz'];
    }

    private function stockStatusIsAvailable(string $status): bool
    {
        return in_array(strtolower(trim($status)), ['instock', 'in-stock', 'disponibile', '1', 'true'], true);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function build(int $buildProductId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pc_builds WHERE product_id = :id LIMIT 1');
        $stmt->execute(['id' => $buildProductId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function buildItems(int $buildProductId): array
    {
        $stmt = $this->db->prepare(
            "SELECT bi.*, p.name, p.slug, p.price, p.sale_price, p.stock_status, p.stock_qty, p.image_url,
                    s.socket, s.memory_type, s.form_factor, s.wattage, s.capacity_gb, s.interface_type
             FROM pc_build_items bi
             INNER JOIN products p ON p.id = bi.component_product_id
             LEFT JOIN pc_component_specs s ON s.product_id = p.id
             WHERE bi.build_product_id = :id
             ORDER BY bi.sort_order ASC, bi.id ASC"
        );
        $stmt->execute(['id' => $buildProductId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function formatOption(array $row): array
    {
        $price = $row['sale_price'] ?? $row['price'] ?? null;
        $metadata = json_decode((string)($row['metadata_json'] ?? ''), true);
        $integratedGraphics = ($row['component_type'] ?? '') === 'cpu' && is_bool($metadata['integrated_graphics'] ?? null)
            ? (bool)$metadata['integrated_graphics']
            : null;

        return [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'slug' => (string)$row['slug'],
            'price' => $price === null ? null : (float)$price,
            'price_label' => $price === null ? 'Prezzo su richiesta' : 'EUR ' . number_format((float)$price, 2, ',', '.'),
            'stock_status' => (string)($row['stock_status'] ?? ''),
            'stock_qty' => (int)($row['stock_qty'] ?? 0),
            'image_url' => (string)($row['image_url'] ?? ''),
            'search_text' => mb_strtolower(trim((string)$row['name'] . ' ' . (string)($row['socket'] ?? '') . ' ' . (string)($row['memory_type'] ?? '') . ' ' . (string)($row['form_factor'] ?? '') . ' ' . (string)($row['capacity_gb'] ?? '') . 'gb ' . (string)($row['wattage'] ?? '') . 'w'), 'UTF-8'),
            'specs' => [
                'socket' => $row['socket'] ?? null,
                'memory_type' => $row['memory_type'] ?? null,
                'form_factor' => ($row['component_type'] ?? '') === 'ram' ? ($metadata['ram_form_factor'] ?? null) : ($row['form_factor'] ?? null),
                'wattage' => $row['wattage'] ?? null,
                'capacity_gb' => $row['capacity_gb'] ?? null,
                'interface_type' => $row['interface_type'] ?? null,
                'integrated_graphics' => $integratedGraphics,
                'modules_per_unit' => $metadata['ram_modules_per_unit'] ?? null,
                'module_capacity_gb' => $metadata['ram_module_capacity_gb'] ?? null,
                'memory_slots' => $metadata['memory_slots'] ?? null,
                'confidence' => (int)($row['confidence'] ?? 0),
            ],
        ];
    }

    /**
     * @param array<string,mixed> $cpuSpec
     */
    private function cpuRequiresDiscreteGpu(array $cpuSpec): bool
    {
        $name = mb_strtolower((string)($cpuSpec['name'] ?? ''), 'UTF-8');
        if (preg_match('/\bryzen\b.*\b\d{4}\s*(g|gt|ge)\b/u', $name)) {
            return false;
        }
        if (PcComponentSpecExtractor::requiresDiscreteGpu($name)) return true;
        $metadata = json_decode((string)($cpuSpec['metadata_json'] ?? ''), true);
        if (!is_array($metadata) || !array_key_exists('integrated_graphics', $metadata)) {
            return false;
        }

        return $metadata['integrated_graphics'] === false;
    }
}
