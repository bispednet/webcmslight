<?php
declare(strict_types=1);

namespace App\Services\Commercial;

use InvalidArgumentException;
use PDO;

final class CampaignReport
{
    // One row per request. Chat handoffs also create a contact mirror, excluded here.
    // No names, addresses, message bodies, URLs or visitor identifiers enter the export.
    private const SQL = <<<'SQL'
        SELECT COALESCE(c.campaign_override,s.campaign_code) AS code,
            COUNT(*) AS requests,
            SUM(c.was_qualified=1 OR c.was_quoted=1 OR s.source='chat' OR c.stage IN ('qualified','quoted','won')) AS qualified,
            SUM(s.held OR c.appointment_held=1) AS held,
            SUM(c.was_quoted=1 OR c.stage='quoted') AS quoted,
            SUM(c.stage='won') AS won,
            SUM(c.stage='lost') AS lost,
            SUM(c.stage='won' AND c.payment_reconciled=1) AS paid,
            SUM(IF(c.stage='won',COALESCE(c.margin,0),0))*100 AS margin_cents,
            SUM(c.stage='won' AND c.margin IS NULL) AS missing_margin,
            SUM(COALESCE(c.minutes_spent,0)) AS minutes,
            SUM(COALESCE(c.time_recorded,0)=0 AND COALESCE(c.minutes_spent,0)=0) AS missing_time,
            SUM(TIMESTAMPDIFF(MINUTE,s.created_at,c.responded_at)) AS response_minutes,
            COUNT(c.responded_at) AS responded
        FROM (
            SELECT 'contact' AS source,m.id,m.campaign_code,0 AS held,m.created_at,
                IF(m.status='archived','archived','new') AS initial_stage
            FROM contact_messages m
            WHERE m.created_at>=? AND m.created_at<? AND m.message NOT LIKE '[AI Concierge Lead]%'
              AND NOT EXISTS (SELECT 1 FROM web_submissions w WHERE w.kind='withdrawal' AND w.entity_id=m.id)
            UNION ALL
            SELECT 'appointment',id,campaign_code,status='completed',created_at,IF(status='cancelled','archived','new')
            FROM appointment_requests WHERE created_at>=? AND created_at<?
            UNION ALL
            SELECT 'chat',id,campaign_code,0,created_at,status FROM ai_leads WHERE created_at>=? AND created_at<?
        ) s
        LEFT JOIN commercial_cases c ON c.source=s.source AND c.source_id=s.id
        WHERE c.parent_ref IS NULL AND COALESCE(c.stage,s.initial_stage)<>'archived'
        GROUP BY COALESCE(c.campaign_override,s.campaign_code)
    SQL;

    private const EMPTY = [
        'requests'=>0, 'qualified'=>0, 'held'=>0, 'quoted'=>0, 'won'=>0, 'lost'=>0, 'paid'=>0,
        'margin_cents'=>0, 'missing_margin'=>0, 'minutes'=>0, 'missing_time'=>0,
        'response_minutes'=>0, 'responded'=>0, 'cost_cents'=>0, 'production_minutes'=>0, 'missing_cost'=>0,
    ];

    public function __construct(private PDO $db) {}

    public static function validMonth(mixed $month): bool
    {
        return is_string($month) && preg_match('/^(?:19|20|21)\d{2}-(?:0[1-9]|1[0-2])$/D', $month) === 1;
    }

    public function saveCost(array $input, int $admin): void
    {
        $code = $input['campaign'] ?? '';
        if (!self::validMonth($input['month'] ?? null) || !is_string($code) || !isset(Campaigns::all()[$code])) {
            throw new InvalidArgumentException('Mese o codice campagna non valido.');
        }
        $amount = is_string($input['cost'] ?? null) ? str_replace(',', '.', trim($input['cost'])) : '';
        $time = $input['production_minutes'] ?? '0';
        if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $amount)
            || !is_string($time) || !preg_match('/^\d{1,6}$/D', $time)) {
            throw new InvalidArgumentException('Inserisci il costo in euro e i minuti di preparazione, anche se pari a zero.');
        }
        $this->db->prepare('INSERT INTO campaign_costs (period_start,campaign_code,amount,production_minutes,updated_by)
            VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount),
                production_minutes=VALUES(production_minutes),updated_by=VALUES(updated_by)')
            ->execute([$input['month'].'-01',$code,$amount,(int)$time,$admin]);
    }

    private static function add(array &$target, array $row): void
    {
        foreach (self::EMPTY as $key => $_) $target[$key] += (int)($row[$key] ?? 0);
    }

    private static function calculate(array $counts): array
    {
        $minutes = $counts['minutes'] + $counts['production_minutes'];
        $margin = $counts['missing_margin'] ? null : $counts['margin_cents'] / 100;
        $cost = $counts['missing_cost'] ? null : $counts['cost_cents'] / 100;
        $net = ($margin === null || $cost === null) ? null : $margin - $cost;
        return $counts + [
            'margin'=>$margin, 'cost'=>$cost, 'net'=>$net,
            'hours'=>$counts['missing_time'] ? null : round($minutes / 60, 2),
            'hourly'=>$net === null || $minutes === 0 || $counts['missing_time'] ? null : round($net * 60 / $minutes, 2),
            'avg_response'=>$counts['responded'] ? round($counts['response_minutes'] / $counts['responded']) : null,
        ];
    }

    public function month(string $month): array
    {
        if (!self::validMonth($month)) throw new InvalidArgumentException('Mese non valido.');
        $start = $month . '-01';
        $end = (new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        $statement = $this->db->prepare(self::SQL);
        $statement->execute([$start,$end,$start,$end,$start,$end]);
        $catalog = Campaigns::all() + ['ND'=>['theme'=>'Origine ignota','channel'=>'ND','utm_campaign'=>'ND']];
        $codes = [];
        foreach ($statement as $row) {
            $code = isset($catalog[$row['code']]) ? $row['code'] : 'ND';
            $codes[$code] ??= self::EMPTY;
            self::add($codes[$code], $row);
            $codes[$code]['missing_cost'] = 1;
        }
        $costs = $this->db->prepare('SELECT campaign_code,amount*100 AS cents,production_minutes FROM campaign_costs WHERE period_start=?');
        $costs->execute([$start]);
        foreach ($costs as $cost) {
            $code = $cost['campaign_code'];
            if (!isset($catalog[$code]) || $code === 'ND') continue;
            $codes[$code] ??= self::EMPTY;
            $codes[$code]['cost_cents'] = (int)$cost['cents'];
            $codes[$code]['production_minutes'] = (int)$cost['production_minutes'];
            $codes[$code]['missing_cost'] = 0;
        }

        // Sum the raw amounts and minutes before computing ratios for each group.
        $groups = ['campaigns'=>[], 'channels'=>[]];
        $total = self::EMPTY;
        foreach ($codes as $code => $row) {
            foreach (['campaigns'=>'utm_campaign','channels'=>'network'] as $group=>$field) {
                $label = $catalog[$code][$field] ?? $catalog[$code]['channel'];
                $groups[$group][$label] ??= self::EMPTY;
                self::add($groups[$group][$label], $row);
            }
            self::add($total, $row);
            $codes[$code] = self::calculate($row) + $catalog[$code];
        }
        ksort($codes);
        foreach ($groups as $group => $rows) {
            ksort($rows);
            $groups[$group] = array_map(self::calculate(...), $rows);
        }
        return $groups + ['codes'=>$codes, 'total'=>self::calculate($total), 'month'=>$month];
    }

    /** Export only fixed labels, allowed codes, validated period and numeric aggregates. */
    public function csv(string $month): string
    {
        $report = $this->month($month);
        $file = fopen('php://temp','w+b');
        fwrite($file, "\xEF\xBB\xBF");
        $line = static function (array $values) use ($file): void {
            $cells = array_map(static function ($value): string {
                if (is_float($value)) return number_format($value, 2, ',', '');
                if (is_int($value)) return (string)$value;
                $text = (string)$value;
                return preg_match('/^[\s]*[=+@-]/', $text) ? "'" . $text : $text;
            }, $values);
            fputcsv($file, $cells, ';', '"', '', "\r\n");
        };
        $line(['Rif.','Tema','Canale','Periodo','Richieste uniche','Qualificate','Appuntamenti svolti','Preventivi',
            'Acquisite','Margine prima dei costi della campagna EUR','Ore totali','Costo campagna EUR','Note aggregate',
            'Perse','Incassi riconciliati','Margine netto EUR','EUR per ora','Minuti preparazione','Prima risposta media min']);
        foreach ($report['codes'] as $code => $row) {
            $missing = [];
            foreach (['missing_cost'=>'costo','missing_margin'=>'margine','missing_time'=>'tempo'] as $field=>$label) {
                if ($row[$field]) $missing[] = $label;
            }
            $line([$code,$row['theme'],$row['channel'],$month,$row['requests'],$row['qualified'],$row['held'],
                $row['quoted'],$row['won'],$row['margin'],$row['hours'],$row['cost'],
                $missing ? 'Dati mancanti · '.implode(', ', $missing) : '',$row['lost'],$row['paid'],$row['net'],
                $row['hourly'],$row['production_minutes'],$row['avg_response']]);
        }
        rewind($file);
        $csv = stream_get_contents($file);
        fclose($file);
        return $csv;
    }
}
