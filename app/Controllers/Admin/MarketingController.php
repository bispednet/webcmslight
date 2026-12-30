<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Marketing\Content;
use App\Services\Marketing\EditorialDesk;
use App\Services\Marketing\MetaPublisher;
use App\Services\Marketing\Profiles;
use App\Services\Security\Csrf;
use App\Support\Flash;
use InvalidArgumentException;
use PDO;

final class MarketingController extends Controller
{
    private function authorize(): bool
    {
        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        $role=$_SESSION['user_role']??'';
        if (empty($_SESSION['admin_id']) || !in_array($role,['admin','commesso'],true)) {
            http_response_code(403);
            exit;
        }
        return $role==='admin';
    }

    private static function param(string $key,string $fallback=''): string
    {
        return is_string($_GET[$key]??null)?trim($_GET[$key]):$fallback;
    }

    public function index(): void
    {
        $admin=$this->authorize();
        $db=Database::connection();
        $meta=new MetaPublisher((array)config('marketing.meta',[]));
        $desk=new EditorialDesk($db,$meta);
        $content=new Content($db);
        $settings=$db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'marketing_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
        $profiles=Profiles::read($settings);
        $item=null;
        $error=Flash::pull('marketing.error');
        $notice=Flash::pull('marketing.ok');
        $tab=self::param('tab','editor');
        $filter=self::param('state');
        if (!isset(EditorialDesk::STATES[$filter])) $filter='';
        $page=min(100000,max(1,(int)self::param('page')));
        $offset=($page-1)*15;
        $where=$filter!==''?' WHERE state=?':'';
        $list=$db->prepare("SELECT * FROM marketing_posts$where ORDER BY FIELD(state,'review','queued','sending','draft','approved','published','archived'),scheduled_at ASC,id DESC LIMIT 16 OFFSET $offset");
        $list->execute($filter!==''?[$filter]:[]);
        $items=$list->fetchAll();
        $stats=$db->query("SELECT state, COUNT(*) AS n FROM marketing_posts GROUP BY state")->fetchAll(PDO::FETCH_KEY_PAIR);
        $sourceId=max(0,(int)(self::param('product')?:self::param('post')));
        $type=$sourceId>0?(self::param('product')?'product':'post'):'service';
        $theme=self::param('theme',$type==='product'?'GM':'PC');
        $channel=self::param('channel','FB');
        $src=null;
        $valid=false;
        try {
            if ($id=(int)self::param('id')) {
                $item=$desk->find($id);
                $type=$item['source_type'];
                $sourceId=(int)$item['source_id'];
                $theme=substr($item['campaign_code'],0,2);
                $channel=Content::outlet($item['campaign_code']);
            }
            $code=Content::code($theme,$channel);
            $src=$content->source($type,$sourceId,$theme);
            if ($item && !in_array($item['state'],['archived','published'],true)) $content->validate($item);
            $valid=true;
        } catch (InvalidArgumentException $e) {
            $error=$error?:$e->getMessage();
        }
        if (self::param('export')==='csv') $this->export($db,$content);
        $recent=$db->query('SELECT id,title FROM blog_posts WHERE is_published=1 AND published_at<=NOW() ORDER BY published_at DESC,id DESC LIMIT 12')->fetchAll();
        $data=compact('admin','settings','profiles','tab','item','items','page','filter','stats','notice','error',
            'type','sourceId','theme','channel','src','valid','recent','meta');
        $this->view('layouts/admin',['title'=>'Marketing e social','contentTemplate'=>'admin/marketing','contentData'=>$data]);
    }

    private function export(PDO $db,Content $content): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bisped-social-approvati.csv"');
        $f=fopen('php://output','wb');
        fwrite($f,"\xEF\xBB\xBF");
        fputcsv($f,['Campagna','Uscita a Roma','Scadenza','Testo con riferimento','Link','Immagine','Destinazione'],';','"','');
        $rows=$db->prepare("SELECT * FROM marketing_posts WHERE state='approved' AND expires_at>? ORDER BY scheduled_at,id");
        $rows->execute([date('Y-m-d H:i:s')]);
        foreach ($rows as $item) {
            try { $content->validate($item); } catch (InvalidArgumentException) { continue; }
            $body=Content::copy($item);
            if (preg_match('/^[\s\x00-\x20]*[=+@-]/u',$body)) $body="'".$body;
            fputcsv($f,[$item['campaign_code'],$item['scheduled_at'],$item['expires_at'],$body,Content::link($item),
                $item['image_path']?Content::ORIGIN.$item['image_path']:'',Content::channels()[Content::outlet($item['campaign_code'])]??''],';','"','');
        }
        fclose($f);
        exit;
    }

    public function save(): void
    {
        $admin=$this->authorize();
        $target='/admin/marketing';
        try {
            if (!Csrf::verify(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)) throw new InvalidArgumentException('Sessione scaduta. Ricarica la pagina.');
            $input=array_filter($_POST,'is_string');
            $action=$input['action']??'';
            if ($action!=='draft' && !$admin) { http_response_code(403); exit; }
            $actor=(int)$_SESSION['admin_id'];
            $db=Database::connection();
            $desk=new EditorialDesk($db,new MetaPublisher((array)config('marketing.meta',[])));
            if ($action==='profiles') {
                $target.='?tab=profiles';
                Profiles::save($db,$input);
                $message='Profili e preferenze aggiornati.';
            } else {
                $id=(int)($input['id']??0);
                if ($id) $target.='?id='.$id;
                if ($action==='draft') {
                    foreach (['type','source','theme','channel','fingerprint','body','expires','schedule','image','id','revision'] as $key) {
                        if (!isset($input[$key])) throw new InvalidArgumentException('Dati incompleti.');
                    }
                    $id=$desk->draft($input,$actor);
                    $target='/admin/marketing?id='.$id;
                    $message='Bozza salvata. Serve l’approvazione prima di usarla.';
                } else {
                    if (!$id || !isset($input['revision'])) throw new InvalidArgumentException('Bozza non valida.');
                    $desk->change($input,$actor);
                    $message='Stato aggiornato.';
                }
            }
            Flash::set('marketing.ok',$message);
        } catch (\Throwable $e) {
            Flash::set('marketing.error',$e instanceof InvalidArgumentException?$e->getMessage():'Operazione non riuscita. Controlla i campi e riprova.');
        }
        $this->redirect($target);
    }
}
