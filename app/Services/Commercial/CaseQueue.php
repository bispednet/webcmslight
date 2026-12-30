<?php
declare(strict_types=1);

namespace App\Services\Commercial;

use App\Services\Contact\Departments;
use PDO;
use InvalidArgumentException;

final class CaseQueue
{
    public const STAGES = ['new'=>'Nuova','qualified'=>'Qualificata','contacted'=>'Contattata','quoted'=>'Preventivo','won'=>'Acquisita','lost'=>'Persa','archived'=>'Archiviata'];

    // Keep contact data at the source. Never merge cases by email or phone.
    private const SOURCES = <<<'SQL'
        SELECT 'contact' AS channel, m.id, m.name, m.email, NULL AS phone, m.message AS note,
            m.created_at, m.campaign_code, 0 AS held, IF(m.status='archived','archived','new') AS initial_stage, NULL AS permission,
            COALESCE(m.sector, IF(m.message REGEXP 'AI locale|local AI|AI consulting|consulenza AI','ai',
                IF(m.message REGEXP 'fibra|telefonia|operatore|connettivit','tlc',
                IF(m.message REGEXP 'energia|bolletta|luce|gas','energia','altro')))) AS area
        FROM contact_messages m WHERE m.message NOT LIKE '[AI Concierge Lead]%'
        UNION ALL
        SELECT 'appointment',id,name,email,phone,CONCAT_WS(' · ',service_type,starts_at,notes),created_at,campaign_code,status='completed',
            IF(status='cancelled','archived','new'),NULL,{appointment_sector} FROM appointment_requests
        UNION ALL
        SELECT 'chat',l.id,l.name,l.email,l.phone,COALESCE(NULLIF(l.need_summary,'Da approfondire'),c.summary,l.need_summary),
            l.created_at,l.campaign_code,0,l.status,IF(c.privacy_decided_at IS NOT NULL,c.consent_privacy,0),
            CASE l.sector WHEN 'tlc' THEN 'tlc' WHEN 'informatica' THEN 'it' WHEN 'energia_amministrativo' THEN 'energia' ELSE 'altro' END
            FROM ai_leads l INNER JOIN ai_conversations c ON c.id=l.conversation_id
    SQL;

    public function __construct(private PDO $db) {}

    private function sources(): string
    {
        return str_replace('{appointment_sector}', Departments::appointmentSql($this->db), self::SOURCES);
    }

    public function page(string $term, string $sector, string $stage, int $page, string $campaign = ''): array
    {
        $base = " FROM (".$this->sources().") s LEFT JOIN commercial_cases c ON s.channel=c.source AND s.id=c.source_id WHERE 1=1";
        $params=[];
        if ($term !== '') {
            $base .= " AND CONCAT_WS(' ',s.name,s.note,s.email,s.phone,c.owner,c.parent_ref,CONCAT(s.channel,'-',s.id)) LIKE ?";
            $params[]='%'.$term.'%';
        }
        if ($campaign !== '') {
            $base .= ' AND COALESCE(c.campaign_override,s.campaign_code)=?';
            $params[] = $campaign;
        }
        if ($sector !== '') { $base.=' AND COALESCE(c.sector,s.area)=?'; $params[]=$sector; }
        if ($stage !== '') { $base.=' AND COALESCE(c.stage,s.initial_stage)=?'; $params[]=$stage; }
        if ($term === '' && $stage === '') $base .= " AND COALESCE(c.stage,s.initial_stage)<>'archived'";
        $stats=$this->db->prepare("SELECT COUNT(*) AS total,
            SUM(COALESCE(c.stage,s.initial_stage)='qualified') AS qualified,
            SUM(COALESCE(c.stage,s.initial_stage)='quoted') AS quoted,
            SUM(COALESCE(c.stage,s.initial_stage)='won') AS won,
            SUM(COALESCE(c.stage,s.initial_stage) NOT IN ('won','lost','archived') AND
                (c.due_at<NOW() OR (c.due_at IS NULL AND COALESCE(c.updated_at,s.created_at)<NOW()-INTERVAL 48 HOUR))) AS overdue,
            ROUND(AVG(TIMESTAMPDIFF(MINUTE,s.created_at,c.responded_at))) AS response_minutes,
            SUM(c.minutes_spent) AS minutes, ROUND(SUM(IF(c.stage='won',c.margin,0))*60/NULLIF(SUM(c.minutes_spent),0),2) AS hourly
            $base AND c.parent_ref IS NULL");
        $stats->execute($params);
        $q=$this->db->prepare("SELECT s.*,c.owner,c.priority,c.next_action,c.due_at,c.responded_at,c.minutes_spent,c.margin,c.parent_ref,
            c.campaign_override,COALESCE(c.campaign_override,s.campaign_code) AS origin,
            c.time_recorded,c.was_quoted,c.was_qualified,c.appointment_held,c.payment_reconciled,
            COALESCE(c.stage,s.initial_stage) AS stage, COALESCE(c.sector,s.area) AS sector
            $base ".($term === ''?' AND c.parent_ref IS NULL':'')."
            ORDER BY (c.due_at<NOW() AND c.stage NOT IN ('won','lost','archived')) IS TRUE DESC, COALESCE(c.priority,2),s.created_at DESC,s.channel,s.id DESC LIMIT 16 OFFSET ".(15*max(0,$page-1)));
        $q->execute($params);
        $rows = $q->fetchAll();
        return ['stats'=>$stats->fetch(),'rows'=>array_slice($rows,0,15),'more'=>count($rows)>15];
    }

    private function reference(string $ref): array
    {
        if (!preg_match('/^(contact|appointment|chat)-([1-9]\d{0,17})$/D',$ref,$m)) throw new InvalidArgumentException('Riferimento non valido.');
        $key=[$m[1],(int)$m[2]];
        $q=$this->db->prepare('SELECT id FROM ('.$this->sources().') s WHERE channel=? AND id=?');
        $q->execute($key);
        if (!$q->fetchColumn()) throw new InvalidArgumentException('Pratica inesistente.');
        return $key;
    }

    public function save(array $input, int $admin): void
    {
        $ref=trim($input['ref'] ?? '');
        [$source,$id]=$this->reference($ref);
        $parent=trim($input['parent_ref'] ?? '');
        $stage=$input['stage'] ?? '';
        if (!isset(self::STAGES[$stage],\App\Services\Ai\VerifiedKnowledge::SECTORS[$input['sector'] ?? ''])) throw new InvalidArgumentException('Stato o settore errato.');
        if ($parent!=='') {
            $key=$this->reference($parent);
            $check=$this->db->prepare('SELECT COUNT(*) FROM commercial_cases WHERE (source=? AND source_id=? AND parent_ref IS NOT NULL) OR parent_ref=? FOR UPDATE');
            $check->execute([...$key,$ref]);
            if ($parent===$ref || $check->fetchColumn()) throw new InvalidArgumentException('Collega solo pratiche distinte, con un unico riferimento principale.');
        }
        $due = $input['due_at'] ?? '';
        if ($due && (!($d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$due)) || $d->format('Y-m-d\TH:i')!==$due)) throw new InvalidArgumentException('Scadenza non valida.');
        $margin = str_replace(',','.',trim($input['margin'] ?? ''));
        if ($margin!=='' && !preg_match('/^-?\d{1,9}(\.\d{1,2})?$/D',$margin)) throw new InvalidArgumentException('Margine non valido.');
        $override = $input['campaign_override'] ?? '';
        if (!is_string($override) || ($override !== '' && !isset(Campaigns::labels()[$override]))) {
            throw new InvalidArgumentException('Origine non riconosciuta.');
        }
        $minutes = trim((string)($input['minutes_spent'] ?? ''));
        if ($minutes !== '' && (!preg_match('/^\d{1,7}$/D', $minutes) || (int)$minutes > 1000000)) {
            throw new InvalidArgumentException('Minuti non validi.');
        }
        $paid = !empty($input['payment_reconciled']);
        if ($paid && $stage !== 'won') throw new InvalidArgumentException('Segna un incasso solo se il lavoro è acquisito.');
        $quoted = $stage === 'quoted' || !empty($input['was_quoted']);
        $qualified = $quoted || $source === 'chat' || in_array($stage, ['qualified','won'], true) || !empty($input['was_qualified']);
        $responded = in_array($stage,['contacted','quoted','won'],true) || !empty($input['responded']);
        $q=$this->db->prepare("INSERT INTO commercial_cases(source,source_id,parent_ref,sector,owner,priority,stage,next_action,due_at,responded_at,minutes_spent,margin,updated_by,
                campaign_override,was_qualified,was_quoted,appointment_held,payment_reconciled,time_recorded)
            VALUES(?,?,?,?,?,?,?,?,?,IF(?,NOW(),NULL),?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE parent_ref=VALUES(parent_ref),sector=VALUES(sector),owner=VALUES(owner),priority=VALUES(priority),
                was_qualified=GREATEST(was_qualified,stage IN ('qualified','quoted','won'),VALUES(was_qualified)),
                was_quoted=GREATEST(was_quoted,stage='quoted',VALUES(was_quoted)),
                campaign_override=IF(?,VALUES(campaign_override),campaign_override),time_recorded=VALUES(time_recorded),
                appointment_held=VALUES(appointment_held),payment_reconciled=VALUES(payment_reconciled),
                stage=VALUES(stage),next_action=VALUES(next_action),due_at=VALUES(due_at),responded_at=COALESCE(responded_at,VALUES(responded_at)),
                minutes_spent=VALUES(minutes_spent),margin=VALUES(margin),updated_by=VALUES(updated_by)");
        $q->execute([$source,$id,$parent?:null,$input['sector'],mb_substr(trim($input['owner']??''),0,100),min(3,max(1,(int)($input['priority']??2))),
            $stage,mb_substr(trim($input['next_action']??''),0,255),$due? $d->format('Y-m-d H:i:s'):null,(int)$responded,
            (int)$minutes,$margin!==''?$margin:null,$admin,$override!==''?$override:null,(int)$qualified,(int)$quoted,
            (int)!empty($input['appointment_held']),(int)$paid,(int)($minutes!==''),(int)array_key_exists('campaign_override',$input)]);
        if ($source==='chat') $this->db->prepare('UPDATE ai_leads SET status=? WHERE id=?')->execute([$stage,$id]);
    }
}
