<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Auth\CmsAccess;
use App\Services\Security\Csrf;
use App\Services\Telephony\Offers;
use App\Services\Telephony\Operators;
use App\Support\Flash;
use InvalidArgumentException;

final class TelephonyController extends Controller
{
    private const PAGE = '/admin/telephony';

    public function index(): void
    {
        if (!CmsAccess::isAdmin()) { http_response_code(403); return; }
        if (isset($_GET['operators'])) {
            $this->operatorPage(is_string($_GET['brand'] ?? null) ? $_GET['brand'] : '');
            return;
        }
        $this->renderPage((int)($_GET['id'] ?? 0), isset($_GET['edit']));
    }

    private function operatorPage(string $slug, ?array $form=null, ?string $problem=null): void
    {
        $brands=Operators::custom(Database::connection());
        $error=$problem ?? Flash::pull('offers.error');
        $notice=Flash::pull('offers.notice');
        if ($slug!=='' && !isset($brands[$slug])) {
            $error='Operatore aggiuntivo non trovato.';
            $slug='';
        }
        $this->view('layouts/admin',['title'=>'Operatori telefonici','contentTemplate'=>'admin/partials/telephony-operators',
            'contentData'=>compact('brands','slug','form','error','notice')]);
    }

    private function renderPage(int $id, bool $edit, ?array $form=null, ?string $problem=null): void
    {
        $service = new Offers(Database::connection());
        $item = null;
        $error = $problem ?? Flash::pull('offers.error');
        $notice = Flash::pull('offers.notice');
        try {
            if ($id) $item = $service->find($id);
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
            $edit = false;
        }
        $listing = !$item && !$edit ? $service->listing($_GET) : [];
        $this->view('layouts/admin',['title'=>'Offerte telefoniche','contentTemplate'=>'admin/telephony',
            'contentData'=>compact('item','edit','form','error','notice')+$listing]);
    }

    private static function cents(string $value): int
    {
        if (!preg_match('/\A(\d{1,6})(?:[,.](\d{1,2}))?\z/',trim($value),$matches)) {
            throw new InvalidArgumentException('Indica gli importi in euro, senza separatori delle migliaia. Esempio 12,90.');
        }
        return (int)$matches[1] * 100 + (int)str_pad($matches[2] ?? '',2,'0');
    }

    public function save(): void
    {
        if (!CmsAccess::isAdmin() || !Csrf::verify(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            http_response_code(403);
            return;
        }
        $data = array_filter($_POST,'is_string');
        $id = (int)($data['id'] ?? 0);
        $revision = (int)($data['revision'] ?? 0);
        $action = $data['action'] ?? '';
        $actor = (int)$_SESSION['admin_id'];
        if ($action==='operator') {
            $data['needs']=is_array($_POST['needs'] ?? null) ? array_values(array_filter($_POST['needs'],'is_string')) : [];
            try {
                Operators::save(Database::connection(),$data,$actor);
                Flash::set('offers.notice','Operatore aggiornato. Stato attuale · '.Operators::STATES[$data['operator_action']]);
                $this->redirect(self::PAGE.'?operators=1');
            } catch (InvalidArgumentException $e) {
                http_response_code(422);
                $this->operatorPage((int)($data['operator_revision'] ?? 0) ? ($data['slug'] ?? '') : '',$data,$e->getMessage());
            }
            return;
        }
        $service = new Offers(Database::connection());
        try {
            if ($action === 'draft') {
                $values = $data;
                $values['monthly_cents'] = self::cents($data['monthly'] ?? '');
                $values['upfront_cents'] = self::cents($data['upfront'] ?? '');
                $values['months'] = filter_var($data['months'] ?? '', FILTER_VALIDATE_INT);
                $id = $service->draft($values, $actor, $id, $revision);
                $notice = 'Bozza salvata. Verifica costi, fonte e vendibilità prima di approvarla.';
            } else {
                $service->decide($id,$revision,$actor,$action,$data);
                $notice = $action === 'approve' ? 'Offerta approvata per il periodo indicato.' : 'Offerta ritirata dal sito.';
            }
            Flash::set('offers.notice', $notice);
        } catch (InvalidArgumentException $e) {
            if ($action === 'draft') {
                http_response_code(422);
                $this->renderPage($id,true,$data,$e->getMessage());
                return;
            }
            Flash::set('offers.error',$e->getMessage());
        }
        $this->redirect(self::PAGE.($id ? '?id='.$id : ''));
    }
}
