<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use DomainException;
use PDO;

final class PcQuoteService
{
    public function __construct(private PDO $db) {}

    /** Store only parts and prices. Contact details remain in the contact workflow. */
    public function create(string $slug, array $selection, array $quantities, string $expectedAmount): string
    {
        $snapshot = $this->calculate($slug, $selection, $quantities);
        if (!is_numeric($expectedAmount) || number_format((float)$expectedAmount, 2, '.', '') !== $snapshot['total']) {
            throw new DomainException('Il prezzo è cambiato. Aggiorna la configurazione prima di continuare.');
        }
        $reference = bin2hex(random_bytes(16));
        $this->db->prepare('INSERT INTO pc_quote_snapshots
            (reference,product_slug,selection_json,summary,total,created_at,expires_at)
            VALUES (?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 24 HOUR)')
            ->execute([$reference, $slug, json_encode($snapshot['items'], JSON_THROW_ON_ERROR), $snapshot['summary'], $snapshot['total']]);
        return $reference;
    }

    /** @return array{summary:string, valid:bool, message:string} */
    public function preview(string $reference): array
    {
        try {
            return ['summary' => $this->verify($reference), 'valid' => true, 'message' => ''];
        } catch (DomainException $error) {
            return ['summary' => '', 'valid' => false, 'message' => $error->getMessage()];
        }
    }

    public function verify(string $reference): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $reference)) throw new DomainException('Riferimento preventivo non valido.');
        $query = $this->db->prepare('SELECT product_slug,selection_json,summary,total FROM pc_quote_snapshots
            WHERE reference=? AND expires_at>UTC_TIMESTAMP()');
        $query->execute([$reference]);
        $stored = $query->fetch(PDO::FETCH_ASSOC);
        if (!$stored) throw new DomainException('Preventivo scaduto o non trovato. Torna alla scheda PC e aggiorna la configurazione.');
        $items = json_decode($stored['selection_json'], true, 512, JSON_THROW_ON_ERROR);
        $selected = $quantities = [];
        foreach ($items as $slot => $item) {
            $selected[$slot] = $item['id'];
            $quantities[$slot] = $item['qty'];
        }
        $current = $this->calculate($stored['product_slug'], $selected, $quantities);
        if ($current['items'] != $items || $current['total'] !== (string)$stored['total'] || $current['summary'] !== $stored['summary']) {
            throw new DomainException('Prezzi o componenti modificati. Torna alla scheda PC e conferma la nuova configurazione.');
        }
        return "Riferimento PC " . $reference . "\n" . $stored['summary'];
    }

    private function calculate(string $slug, array $selection, array $quantities): array
    {
        $build = $this->db->prepare('SELECT p.name,p.sku FROM products p
            INNER JOIN pc_builds b ON b.product_id=p.id WHERE p.slug=? AND p.archived_at IS NULL');
        $build->execute([$slug]);
        $product = $build->fetch(PDO::FETCH_ASSOC);
        if (!$product) throw new DomainException('PC non più disponibile. Scegli una nuova configurazione.');
        $slots = PcCompatibilityService::SLOT_LABELS;
        if (!$selection || array_diff_key($selection, $slots) || array_diff_key($quantities, $selection)) {
            throw new DomainException('Selezione dei componenti non valida.');
        }
        $selected = [];
        $qty = [];
        // Stable ordering even when the JSON storage engine has reordered keys.
        foreach (array_intersect_key($slots, $selection) as $slot => $label) {
            $id = filter_var($selection[$slot], FILTER_VALIDATE_INT);
            $count = filter_var($quantities[$slot] ?? 1, FILTER_VALIDATE_INT);
            if (!$id || $id < 1 || !$count || $count < 1) throw new DomainException('Controlla i componenti e le quantità.');
            $selected[$slot] = $id;
            $qty[$slot] = $count;
        }
        $result = (new PcCompatibilityService($this->db))->selectionSummary($selected, $qty, false);
        if (!$result['valid'] || !$result['stock']['available'] || $result['total'] <= 0) {
            throw new DomainException('Configurazione non più disponibile o incompatibile. Aggiorna le tue scelte.');
        }
        $ids = implode(',', array_fill(0, count($selected), '?'));
        $parts = $this->db->prepare("SELECT id,name,sku,price,sale_price FROM products WHERE id IN ({$ids})");
        $parts->execute(array_values($selected));
        $rows = $parts->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $lines = [$product['name'] . ' [' . $product['sku'] . ']'];
        $items = [];
        $sum = 0;
        foreach ($selected as $slot => $id) {
            if (!isset($rows[$id])) throw new DomainException('Componente non disponibile.');
            $row = $rows[$id];
            $cents = (int)round(CatalogPricing::effectivePrice($row) * 100);
            $items[$slot] = ['id' => $id, 'sku' => $row['sku'], 'qty' => $qty[$slot], 'unit_cents' => $cents];
            $sum += $cents * $qty[$slot];
            $lines[] = sprintf('%s · %d × %s [%s] · € %s cad.', $slots[$slot], $qty[$slot], $row['name'], $row['sku'], number_format($cents / 100, 2, ',', '.'));
        }
        if ($sum !== (int)round($result['total'] * 100)) throw new DomainException('Listino aggiornato. Controlla la configurazione.');
        $lines[] = 'Totale indicativo IVA inclusa € ' . number_format($sum / 100, 2, ',', '.');
        return ['items' => $items, 'total' => number_format($sum / 100, 2, '.', ''), 'summary' => implode("\n", $lines)];
    }
}
