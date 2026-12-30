<?php
declare(strict_types=1);

namespace App\Services\Operations;

use App\Services\Auth\CmsAccess;
use App\Services\Catalog\CatalogHealth;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class Dashboard
{
    // Same primary-case and inactivity rules as CaseQueue. Return only aggregate counts.
    private const CASES = <<<'SQL'
        SELECT IF(s.created_at>=CURDATE()-INTERVAL 6 DAY,DATE(s.created_at),NULL) AS day_key,
            COUNT(*) AS requests,
            SUM(COALESCE(c.stage,s.initial_stage) NOT IN ('won','lost')) AS active,
            SUM(COALESCE(c.stage,s.initial_stage)='new') AS fresh,
            SUM(COALESCE(c.stage,s.initial_stage) NOT IN ('won','lost') AND
                (c.due_at<NOW() OR (c.due_at IS NULL AND COALESCE(c.updated_at,s.created_at)<NOW()-INTERVAL 48 HOUR))) AS overdue
        FROM (
            SELECT 'contact' AS channel,id,created_at,IF(status='archived','archived','new') AS initial_stage
            FROM contact_messages WHERE message NOT LIKE '[AI Concierge Lead]%'
            UNION ALL
            SELECT 'appointment',id,created_at,IF(status='cancelled','archived','new') FROM appointment_requests
            UNION ALL
            SELECT 'chat',l.id,l.created_at,l.status FROM ai_leads l INNER JOIN ai_conversations a ON a.id=l.conversation_id
        ) s
        LEFT JOIN commercial_cases c ON c.source=s.channel AND c.source_id=s.id
        WHERE c.parent_ref IS NULL AND COALESCE(c.stage,s.initial_stage)<>'archived'
        GROUP BY day_key
    SQL;

    public function __construct(private PDO $db) {}

    /** A failed query must not look like a healthy empty queue. */
    private function rows(string $sql): ?array
    {
        try {
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            return null;
        }
    }

    private function cases(DateTimeImmutable $now): ?array
    {
        $rows = $this->rows(self::CASES);
        if ($rows === null) return null;
        $totals = ['active'=>0,'fresh'=>0,'overdue'=>0];
        $week = [];
        for ($offset=6; $offset>=0; $offset--) {
            $week[$now->modify("-{$offset} days")->format('Y-m-d')] = 0;
        }
        foreach ($rows as $row) {
            foreach ($totals as $field => $_) $totals[$field] += (int)$row[$field];
            if (isset($week[$row['day_key']])) $week[$row['day_key']] = (int)$row['requests'];
        }
        return $totals + ['week'=>$week];
    }

    private function inventory(): array
    {
        $items = [
            ['/admin/products','Prodotti','products'],
            ['/admin/posts','Articoli pubblicati','blog_posts WHERE is_published=1'],
            ['/admin/messages','Messaggi totali','contact_messages'],
            ['/admin/agents','Agenti','agents'],
            ['/admin/partners','Partner','partners'],
            ['/admin/team','Persone nel team','team_members'],
        ];
        $inventory = [];
        foreach ($items as [$url,$label,$source]) {
            if (!CmsAccess::allows($url)) continue;
            $value = $this->rows("SELECT COUNT(*) AS total FROM {$source}")[0]['total'] ?? null;
            $inventory[] = compact('url','label','value');
        }
        return $inventory;
    }

    private function sessions(): ?array
    {
        // Use the row ID for identification. Session tokens never enter the view.
        return $this->rows('SELECT s.id,s.created_at,s.expires_at,s.expires_at>NOW() AS valid,
            INET6_NTOA(s.ip_address) AS ip_address,a.display_name
            FROM admin_sessions s INNER JOIN admins a ON a.id=s.admin_id
            ORDER BY s.created_at DESC,s.id DESC LIMIT 5');
    }

    public function read(): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
        $admin = CmsAccess::isAdmin();
        $cases = CmsAccess::allows('/admin/commercial') ? $this->cases($now) : null;
        $messages = CmsAccess::allows('/admin/messages') ? $this->rows("SELECT COUNT(*) AS unread FROM contact_messages
            WHERE status='new' AND message NOT LIKE '[AI Concierge Lead]%'")[0]['unread'] ?? null : null;
        $agenda = $upcoming = null;
        if (CmsAccess::allows('/admin/appointments')) {
            $agenda = $this->rows("SELECT COUNT(IF(status='pending',1,NULL)) AS pending,
                COUNT(IF(status='confirmed' AND starts_at>=CURDATE() AND starts_at<CURDATE()+INTERVAL 1 DAY,1,NULL)) AS today
                FROM appointment_requests WHERE status IN ('pending','confirmed')")[0] ?? null;
            $upcoming = $this->rows("SELECT id,starts_at,meeting_type,status FROM appointment_requests
                WHERE status IN ('pending','confirmed') AND ends_at>NOW() ORDER BY starts_at,id LIMIT 4");
        }
        $social = CmsAccess::allows('/admin/marketing') ? $this->rows("SELECT
            COUNT(IF(state='draft',1,NULL)) AS drafts,COUNT(IF(state='review',1,NULL)) AS review,
            COUNT(IF(state='queued',1,NULL)) AS queued FROM marketing_posts")[0] ?? null : null;
        $inventory = $this->inventory();
        $monitor = null;
        if ($admin) {
            $monitor = [
                'warnings'=>JobHealth::warnings($this->db),
                'catalog'=>CatalogHealth::report($this->db, (array)config('catalog', [])),
                'sessions'=>$this->sessions(),
            ];
        }
        return compact('now','cases','messages','agenda','upcoming','social','inventory','monitor');
    }
}
