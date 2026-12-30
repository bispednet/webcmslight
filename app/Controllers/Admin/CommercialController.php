<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Ai\VerifiedKnowledge;
use App\Services\Commercial\CaseQueue;
use App\Services\Security\Csrf;
use App\Support\Flash;

final class CommercialController extends Controller
{
    private function authorize(bool $knowledge): void
    {
        $roles = $knowledge ? ['admin'] : ['admin','commesso'];
        if (!isset($_SESSION['admin_id']) || !in_array($_SESSION['user_role'] ?? '',$roles,true)) {
            http_response_code(403);
            exit;
        }
        header('Cache-Control: no-store, private');
    }

    public function index(): void
    {
        $this->authorize(false);
        $filters = [];
        foreach (['q','sector','stage'] as $name) {
            $filters[$name] = is_string($_GET[$name] ?? null) ? mb_substr(trim($_GET[$name]),0,120) : '';
        }
        $page=min(100000,max(1,(int)($_GET['page']??1)));
        $data=(new CaseQueue(Database::connection()))->page($filters['q'],$filters['sector'],$filters['stage'],$page);
        $this->view('layouts/admin',['title'=>'Pratiche commerciali','contentTemplate'=>'admin/commercial',
            'contentData'=>$data + compact('filters','page')]);
    }

    public function knowledge(): void
    {
        $this->authorize(true);
        $rows=Database::connection()->query("SELECT s.title,s.locale,s.content_hash,r.*,k.keywords,k.content FROM knowledge_reviews r
            JOIN ai_knowledge_sources s ON s.id=r.source_id JOIN ai_knowledge_chunks k ON k.source_id=s.id
            ORDER BY r.state='draft' DESC,r.updated_at DESC")->fetchAll();
        $this->view('layouts/admin',['title'=>'Fonti verificate','contentTemplate'=>'admin/knowledge','contentData'=>compact('rows')]);
    }

    public function save(): void { $this->mutate(false); }
    public function review(): void { $this->mutate(true); }

    private function mutate(bool $knowledge): void
    {
        $this->authorize($knowledge);
        $db=Database::connection();
        $admin=(int)$_SESSION['admin_id'];
        $target=$knowledge?'/admin/knowledge':'/admin/commercial';
        try {
            if (!Csrf::verify(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)) throw new \InvalidArgumentException('Sessione scaduta. Riprova.');
            $db->beginTransaction();
            if (!$knowledge) {
                (new CaseQueue($db))->save($_POST,$admin);
                $message='Pratica aggiornata.';
            } else {
                $service=new VerifiedKnowledge($db);
                $action=$_POST['action']??'';
                if ($action==='draft') {
                    $json=trim($_POST['json']??'');
                    $list=$json===''?[$_POST]:json_decode($json,true,16,JSON_THROW_ON_ERROR);
                    if (!is_array($list) || !array_is_list($list) || count($list)>50 || !$list) throw new \InvalidArgumentException('Inserisci un elenco da 1 a 50 elementi.');
                    foreach ($list as $item) $service->draft($item);
                    $message='Importazione completata. Verifica le nuove bozze prima di approvarle.';
                } elseif (in_array($action,['approve','withdraw'],true)) {
                    $service->review((int)$_POST['id'],$_POST['hash'],$admin,$action==='approve');
                    $message='Stato aggiornato.';
                } else throw new \InvalidArgumentException('Azione non valida.');
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $message = $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Salvataggio non riuscito. Verifica i dati e il formato JSON.';
        }
        Flash::set('commercial_result',$message);
        $this->redirect($target);
    }
}
