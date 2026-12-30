<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Agent;
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\Media;
use App\Support\Uploads;
use PDO;

final class AgentsController extends Controller
{
    private Agent $agents;
    private PDO $db;

    public function __construct()
    {
        $this->agents = new Agent();
        $this->db = Database::connection();
    }

    public function index(): void
    {
        $stmt = $this->db->query('SELECT * FROM agents ORDER BY featured_order ASC, name ASC');
        $this->view('admin/agents/index', [
            'title' => 'Agenti',
            'agents' => $stmt->fetchAll() ?: [],
            'notice' => Flash::pull('admin.agents.notice'),
            'error' => Flash::pull('admin.agents.error'),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function create(): void
    {
        $this->renderForm($this->defaultAgent(), [], 'Crea agente', '/admin/agents/store');
    }

    public function store(): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null, '/admin/agents/create');

        [$agent, $errors] = $this->prepareInput($_POST, $_FILES);
        if ($errors) {
            $this->renderForm($agent, $errors, 'Crea agente', '/admin/agents/store');
            return;
        }

        $this->agents->create($agent);
        Flash::set('admin.agents.notice', 'Agente creato.');
        $this->redirect('/admin/agents');
    }

    public function edit(string $id): void
    {
        $agent = $this->agents->find($id);
        if (!$agent) {
            Flash::set('admin.agents.error', 'Agente non trovato.');
            $this->redirect('/admin/agents');
        }

        $this->renderForm($agent, [], 'Modifica agente', "/admin/agents/update/{$id}");
    }

    public function update(string $id): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null, "/admin/agents/edit/{$id}");

        if (!$this->agents->find($id)) {
            Flash::set('admin.agents.error', 'Agente non trovato.');
            $this->redirect('/admin/agents');
        }

        [$agent, $errors] = $this->prepareInput($_POST, $_FILES);
        if ($errors) {
            $agent['id'] = $id;
            $this->renderForm($agent, $errors, 'Modifica agente', "/admin/agents/update/{$id}");
            return;
        }

        $this->agents->update($id, $agent);
        Flash::set('admin.agents.notice', 'Agente aggiornato.');
        $this->redirect('/admin/agents');
    }

    public function destroy(string $id): void
    {
        $this->assertValidCsrf($_POST['csrf_token'] ?? null);

        if (!$this->agents->find($id)) {
            Flash::set('admin.agents.error', 'Agente non trovato.');
            $this->redirect('/admin/agents');
        }

        $this->agents->delete($id);
        Flash::set('admin.agents.notice', 'Agente eliminato.');
        $this->redirect('/admin/agents');
    }

    private function renderForm(array $agent, array $errors, string $title, string $action): void
    {
        $this->view('admin/agents/form', [
            'title' => $title,
            'agent' => $agent,
            'errors' => $errors,
            'formAction' => $action,
            'submitLabel' => str_contains($action, '/update/') ? 'Salva modifiche' : 'Crea agente',
            'csrfToken' => Csrf::token(),
        ]);
    }

    /**
     * @return array{0: array, 1: array}
     */
    private function prepareInput(array $source, array $files = []): array
    {
        $imageUrl = trim((string)($source['image_url'] ?? ''));
        $agent = [
            'name' => trim((string)($source['name'] ?? '')),
            'chain' => trim((string)($source['chain'] ?? '')),
            'status' => trim((string)($source['status'] ?? 'Live')),
            'summary' => trim((string)($source['summary'] ?? '')),
            'site_url' => trim((string)($source['site_url'] ?? '')),
            'image_url' => $imageUrl,
            'badge' => trim((string)($source['badge'] ?? '')),
            'featured_order' => max(0, (int)($source['featured_order'] ?? 0)),
        ];

        $uploadError = null;
        $hasUpload = $this->hasFileUpload($files['image_upload'] ?? null);
        if ($hasUpload) {
            try {
                $agent['image_url'] = $this->storeUploadedFile($files['image_upload'], $agent['name'] ?: 'agent-image');
            } catch (\Throwable $e) {
                $uploadError = $e->getMessage();
                $agent['image_url'] = $imageUrl;
            }
        }

        $agent['image_url'] = $this->normalizeImageValue($agent['image_url']);

        $isUploadValid = $hasUpload && $uploadError === null;

        $errors = $this->validate($agent, $isUploadValid);
        if ($uploadError !== null) {
            $errors[] = $uploadError;
        }

        return [$agent, $errors];
    }

    private function validate(array $agent, bool $hasUpload): array
    {
        $errors = [];

        if ($agent['name'] === '') {
            $errors[] = 'Inserisci il nome.';
        }

        if ($agent['chain'] === '') {
            $errors[] = 'Indica la rete.';
        }

        if (!in_array($agent['status'], ['Live', 'In Development'], true)) {
            $errors[] = 'Scegli uno stato tra Attivo e In sviluppo.';
        }

        if ($agent['summary'] === '') {
            $errors[] = 'Scrivi una breve descrizione.';
        }

        if ($agent['site_url'] === '') {
            $errors[] = 'Inserisci l’indirizzo del sito.';
        }

        if ($agent['image_url'] === '' && !$hasUpload) {
            $errors[] = 'Carica o scegli un’immagine dalla mediateca.';
        }

        return $errors;
    }

    private function defaultAgent(): array
    {
        return [
            'name' => '',
            'chain' => '',
            'status' => 'Live',
            'summary' => '',
            'site_url' => '',
            'image_url' => '',
            'badge' => '',
            'featured_order' => 0,
        ];
    }

    private function hasFileUpload(mixed $file): bool
    {
        return is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    private function storeUploadedFile(array $file, string $nameHint): string
    {
        $stored = Uploads::store($file, $nameHint);
        return Media::normalizeMediaPath($stored['path']);
    }

    private function assertValidCsrf(?string $token, ?string $redirect = null): void
    {
        if (Csrf::verify($token)) {
            return;
        }

        Flash::set('admin.agents.error', 'Sessione scaduta. Ricarica la pagina e riprova.');
        $this->redirect($redirect ?? '/admin/agents');
    }

    private function normalizeImageValue(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return Media::normalizeMediaPath($value);
    }
}
