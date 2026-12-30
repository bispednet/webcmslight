<?php
declare(strict_types=1);

namespace App\Services\Marketing;

use InvalidArgumentException;
use PDO;

final class EditorialDesk
{
    public const STATES=['draft'=>'Bozza','approved'=>'Approvato','queued'=>'Programmato','sending'=>'In corso',
        'review'=>'Da verificare','published'=>'Pubblicato','archived'=>'Archiviato'];
    private Content $content;

    public function __construct(private PDO $db, private MetaPublisher $meta)
    {
        $this->content=new Content($db);
    }

    public function find(int $id): array
    {
        $q=$this->db->prepare('SELECT * FROM marketing_posts WHERE id=?');
        $q->execute([$id]);
        return $q->fetch() ?: throw new InvalidArgumentException('Post non trovato.');
    }

    private static function date(string $value): string
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value);
        if (!$d || $d->format('Y-m-d\TH:i')!==$value) throw new InvalidArgumentException('Verifica data e ora locali.');
        return $d->format('Y-m-d H:i:s');
    }

    public function draft(array $data, int $actor): int
    {
        $code=Content::code($data['theme'],$data['channel']);
        $source=$this->content->source($data['type'],(int)$data['source'],$data['theme']);
        if (!hash_equals($source['hash'],$data['fingerprint'])) throw new InvalidArgumentException('La fonte è cambiata. Aggiorna la pagina e ricontrolla i dati.');
        $text=trim($data['body']);
        if ($text==='' || mb_strlen($text)>1400 || !mb_check_encoding($text,'UTF-8')) throw new InvalidArgumentException('Scrivi da 1 a 1.400 caratteri.');
        $path=trim($data['image']);
        $hash=Content::imageHash($path);
        $expiry=self::date($data['expires']);
        $planned=$data['schedule']!=='' ? self::date($data['schedule']) : null;
        if ($expiry<=date('Y-m-d H:i:s') || ($planned!==null && $planned>=$expiry)) throw new InvalidArgumentException('La scadenza deve essere futura e successiva all’uscita.');
        $values=[$code,$data['type'],(int)$data['source'],$source['hash'],$source['path'],$text,$path,$hash,$planned,$expiry,$actor];
        $id=(int)($data['id']??0);
        if ($id===0) {
            $stmt=$this->db->prepare('INSERT INTO marketing_posts
                (campaign_code,source_type,source_id,source_hash,landing_path,body,image_path,image_hash,scheduled_at,expires_at,author_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute($values);
            return (int)$this->db->lastInsertId();
        }
        $stmt=$this->db->prepare("UPDATE marketing_posts SET campaign_code=?,source_type=?,source_id=?,source_hash=?,landing_path=?,body=?,image_path=?,image_hash=?,
            scheduled_at=?,expires_at=?,author_id=?,revision=revision+1,approved_by=NULL,approved_at=NULL,last_result=NULL,state='draft'
            WHERE id=? AND revision=? AND state IN ('draft','approved')");
        $stmt->execute([...$values,$id,(int)$data['revision']]);
        self::updated($stmt);
        return $id;
    }

    private static function updated(\PDOStatement $stmt): void
    {
        if ($stmt->rowCount()!==1) throw new InvalidArgumentException('Stato cambiato. Ricarica il contenuto prima di continuare.');
    }

    /** Require the exact revision seen and approved by the operator. */
    public function change(array $data, int $actor): void
    {
        $row=$this->find((int)$data['id']);
        $action=$data['action'];
        [$states,$next]=match($action) {
            'approve'=>[['draft'],'approved'],
            'schedule'=>[['approved'],'queued'],
            'cancel'=>[['queued'],'draft'],
            'confirm'=>[['approved','review'],'published'],
            'archive'=>[['draft','approved','review'],'archived'],
            default=>throw new InvalidArgumentException('Azione non riconosciuta.'),
        };
        if ((int)$row['revision']!==(int)$data['revision'] || !in_array($row['state'],$states,true)) {
            throw new InvalidArgumentException('Stato cambiato. Ricarica il contenuto.');
        }
        $providerId=null;
        if ($action==='confirm') {
            $providerId=trim($data['receipt']??'');
            if (!preg_match('~^[a-zA-Z0-9._:/-]{1,170}$~D',$providerId)) throw new InvalidArgumentException('Inserisci l’ID del post o un riferimento senza parametri privati.');
        }
        if (in_array($action,['approve','schedule'],true)) {
            if (($data['confirm_action']??'')!=='1') throw new InvalidArgumentException('Conferma i controlli indicati.');
            $this->content->validate($row);
        }
        if ($action==='schedule') {
            $this->meta->check($row);
            if (!$row['scheduled_at']) throw new InvalidArgumentException('Aggiungi alla bozza la data di uscita, poi approvala nuovamente.');
            $providerId=$this->meta->target($row);
            if (($data['target']??'')!==$providerId) {
                throw new InvalidArgumentException('Il profilo è cambiato. Ricarica la pagina e controlla la destinazione.');
            }
        }
        $stmt=$this->db->prepare("UPDATE marketing_posts SET state=?,revision=revision+1,last_actor=?,provider_id=?,
            approved_by=?,approved_at=?,last_result=NULL WHERE id=? AND revision=? AND state=?");
        $stmt->execute([$next,$actor,$providerId,
            $action==='approve'?$actor:($next==='draft'?null:$row['approved_by']),
            $action==='approve'?date('Y-m-d H:i:s'):($next==='draft'?null:$row['approved_at']),
            $row['id'],$row['revision'],$row['state']]);
        self::updated($stmt);
    }

    /** Never retry an unknown provider result. The operator reconciles it from the official profile. */
    public function processOne(): bool
    {
        $this->db->exec("UPDATE marketing_posts SET state='review',revision=revision+1,last_result='Invio interrotto. Verifica il profilo.'
            WHERE state='sending' AND updated_at < CURRENT_TIMESTAMP - INTERVAL 30 MINUTE");
        $query=$this->db->prepare("SELECT * FROM marketing_posts WHERE state='queued' AND scheduled_at<=? AND approved_by IS NOT NULL ORDER BY scheduled_at,id LIMIT 1");
        $query->execute([date('Y-m-d H:i:s')]);
        $row=$query->fetch();
        if (!$row) return false;
        $claim=$this->db->prepare("UPDATE marketing_posts SET state='sending',revision=revision+1 WHERE id=? AND revision=? AND state='queued'");
        $claim->execute([$row['id'],$row['revision']]);
        if (!$claim->rowCount()) return false;
        $attempted=false;
        try {
            $this->content->validate($row);
            $this->meta->check($row);
            if ($row['provider_id']!==$this->meta->target($row)) throw new InvalidArgumentException('Profilo cambiato. Controlla la destinazione.');
            $attempted=true;
            $id=$this->meta->publish($row);
            $state='published';
            $note='Ricevuta confermata da Meta';
        } catch (\Throwable $e) {
            $id=null;
            $state=$attempted?'review':'draft';
            $note=$attempted?'Esito incerto. Controlla il profilo prima di procedere.':
                ($e instanceof InvalidArgumentException?$e->getMessage():'Controllo non riuscito. Rivedi la bozza.');
        }
        $result=$this->db->prepare("UPDATE marketing_posts SET state=?,provider_id=?,last_result=?,revision=revision+1,
            approved_by=IF(?='draft',NULL,approved_by),approved_at=IF(?='draft',NULL,approved_at)
            WHERE id=? AND state='sending' AND revision=?");
        $result->execute([$state,$id,$note,$state,$state,$row['id'],1+(int)$row['revision']]);
        return true;
    }
}
