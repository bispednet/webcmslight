<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Security\Csrf;
use App\Support\Flash;
use PDO;

final class MessagesController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function index(): void
    {
        [$messages,$paging] = \App\Services\Cms\IndexPage::fetch($this->db,'messages',$_GET);

        $this->view('admin/messages/index', [
            'title' => 'Messaggi di contatto',
            'messages' => $messages,
            'paging' => $paging,
            'notice' => Flash::pull('admin.messages.notice'),
            'error' => Flash::pull('admin.messages.error'),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function markRead(string $id): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);
        $this->updateStatus($id, 'read', 'Messaggio segnato come letto.');
    }

    public function archive(string $id): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);
        $this->updateStatus($id, 'archived', 'Messaggio archiviato.');
    }

    private function updateStatus(string $id, string $status, string $notice): void
    {
        $stmt = $this->db->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'id' => (int)$id,
        ]);

        Flash::set('admin.messages.notice', $notice);
        $this->redirect('/admin/messages');
    }

    private function assertValidCsrf(?string $token): void
    {
        if (Csrf::verify($token)) {
            return;
        }

        Flash::set('admin.messages.error', 'Sessione scaduta, riprova.');
        $this->redirect('/admin/messages');
    }
}
