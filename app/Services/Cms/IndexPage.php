<?php
declare(strict_types=1);

namespace App\Services\Cms;

use PDO;

/** Only known indexes and SQL expressions are allowed. Never fetch the full catalog for an admin list. */
final class IndexPage
{
    private const SIZE = 25;

    public static function fetch(PDO $db, string $index, array $params): array
    {
        [$table,$columns,$fields,$order,$filters,$choices] = match ($index) {
            'messages'=>[
                'contact_messages','id,name,email,message,created_at,status',
                [],'created_at DESC, id DESC',
                ['new'=>"status='new' AND message NOT LIKE '[AI Concierge Lead]%'",
                    'read'=>"status='read'",'archived'=>"status='archived'",'chat'=>"message LIKE '[AI Concierge Lead]%'"],
                [''=>'Tutti i messaggi','new'=>'Da leggere, esclusa la chat','read'=>'Letti','archived'=>'Archiviati','chat'=>'Copie dalla chat'],
            ],
            'appointments'=>[
                'appointment_requests','id,name,email,phone,service_type,meeting_type,starts_at,notes,status,meet_url',
                [],'starts_at DESC, id DESC',
                ['pending'=>"status='pending'",'confirmed'=>"status='confirmed'",'cancelled'=>"status='cancelled'",
                    'completed'=>"status='completed'",'today'=>"status='confirmed' AND starts_at>=CURDATE() AND starts_at<CURDATE()+INTERVAL 1 DAY"],
                [''=>'Tutti gli appuntamenti','pending'=>'Da confermare','today'=>'Confermati per oggi','confirmed'=>'Confermati','cancelled'=>'Annullati','completed'=>'Completati'],
            ],
            'products'=>[
                'products','id,name,slug,sku,payment_method,paypal_pay_later_enabled,updated_at,featured_order,archived_at',
                ['name','slug','sku'],'updated_at DESC, id DESC',
                ['active'=>'archived_at IS NULL','archived'=>'archived_at IS NOT NULL','paypal'=>"payment_method='paypal' AND archived_at IS NULL"],
                [''=>'Tutti i prodotti','active'=>'Attivi','archived'=>'Archiviati','paypal'=>'Con PayPal'],
            ],
            'posts'=>[
                'blog_posts','id,title,slug,image_url,published_at,is_published,auto_generated',
                ['title','slug'],'published_at DESC, id DESC',
                ['published'=>'is_published = 1','draft'=>'is_published = 0','auto'=>'auto_generated = 1'],
                [''=>'Tutti gli articoli','published'=>'Pubblicati','draft'=>'Bozze','auto'=>'Generati in automatico'],
            ],
        };
        $q=$fields && is_string($params['q']??null)?mb_substr(trim($params['q']),0,100):'';
        $filter=is_string($params['filter']??null) && isset($filters[$params['filter']])?$params['filter']:'';
        $conditions=$filter!==''?[$filters[$filter]]:[];
        $bind=[];
        if ($q!=='') {
            $like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $conditions[]='('.implode(' OR ',array_map(static fn(string $f)=>"$f LIKE ? ESCAPE '!'", $fields)).')';
            $bind=array_fill(0,count($fields),$like);
        }
        $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
        $count=$db->prepare("SELECT COUNT(*) FROM $table$where");
        $count->execute($bind);
        $total=(int)$count->fetchColumn();
        $last=max(1,(int)ceil($total/self::SIZE));
        $page=min($last,max(1,(int)filter_var($params['page']??1,FILTER_VALIDATE_INT)));
        $offset=($page-1)*self::SIZE;
        $query=$db->prepare("SELECT $columns FROM $table$where ORDER BY $order LIMIT ".self::SIZE." OFFSET $offset");
        $query->execute($bind);
        return [$query->fetchAll(PDO::FETCH_ASSOC), compact('index','q','filter','choices','total','page','last','offset')+['end'=>min($total,$offset+self::SIZE)]];
    }
}
