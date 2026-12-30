<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\Session;
use PDO;

final class IngestController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db           = Database::connection();
    }

    public function index(): void
    {
        $log     = $this->getRecentLog();
        $sources = $this->loadSources();
        $runs = $this->db->query('SELECT * FROM editorial_runs ORDER BY id DESC LIMIT 10')->fetchAll();
        $this->view('admin/ingest', compact('log', 'sources', 'runs'));
    }

    public function run(): void
    {
        Session::ensureStarted();
        $token = $_POST['csrf_token'] ?? null;
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            Flash::set('ingest_error', 'Sessione scaduta. Ricarica la pagina e riprova.');
            $this->redirect('/admin/ingest');
        }

        $category = $_POST['category'] ?? 'all';
        $allowed  = ['all', 'smartphone', 'informatica', 'gaming', 'connettivita', 'energia'];
        if (!in_array($category, $allowed, true)) {
            $category = 'all';
        }

        $query = $this->db->prepare("INSERT INTO editorial_runs(source,item_limit,created_at)
            SELECT ?,5,UTC_TIMESTAMP() WHERE NOT EXISTS (SELECT 1 FROM editorial_runs WHERE source=? AND state IN ('queued','running'))");
        $query->execute([$category,$category]);
        Flash::set('ingest_ok', $query->rowCount() ? 'Richiesta in coda. Controlla qui gli esiti e verifica le bozze nel blog.' : 'Richiesta già in coda o in lavorazione.');
        $this->redirect('/admin/ingest');
    }

    private function getRecentLog(): array
    {
        return $this->db->query(
            "SELECT * FROM ingest_log ORDER BY created_at DESC LIMIT 50"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function loadSources(): array
    {
        $file = dirname(__DIR__, 3) . '/scripts/auto-update/sources.json';
        if (!file_exists($file)) return [];
        $data = json_decode(file_get_contents($file), true) ?? [];
        $flat = [];
        foreach ($data as $cat => $items) {
            if (str_starts_with($cat, '_')) continue;
            foreach ($items as $src) {
                $flat[] = array_merge($src, ['_category' => $cat]);
            }
        }
        return $flat;
    }
}
