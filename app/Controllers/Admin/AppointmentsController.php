<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Auth\CmsAccess;
use App\Services\Calendar\GoogleCalendarClient;
use App\Services\Calendar\CalendarConnection;
use App\Services\Contact\Appointments;
use App\Services\Contact\Outbox;
use App\Services\Security\Csrf;
use App\Support\Flash;

final class AppointmentsController extends Controller
{
    public function index(): void
    {
        $db = Database::connection();
        [$rows,$paging] = \App\Services\Cms\IndexPage::fetch($db,'appointments',$_GET);
        $queue = !CmsAccess::isAdmin() ? [] : $db->query("SELECT id,job_type,entity_id,status,attempts,last_error,available_at FROM contact_outbox
            WHERE status IN ('failed','retry','running','pending')
            ORDER BY FIELD(status,'failed','retry','running','pending'), id LIMIT 100")->fetchAll();
        $this->view('admin/appointments/index', [
            'title' => 'Appuntamenti',
            'appointments' => $rows,
            'paging' => $paging,
            'queue' => $queue,
            'canConnect' => (new CalendarConnection())->canConnect(),
            'calendarReady' => CmsAccess::isAdmin() && GoogleCalendarClient::configuredClient()->isConfigured(),
            'notice' => Flash::pull('admin.appointments.notice'),
            'error' => Flash::pull('admin.appointments.error'),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function accept(string $id): void
    {
        $this->change((int)$id, true);
    }

    public function reject(string $id): void
    {
        $this->change((int)$id, false);
    }

    public function retry(string $id): void
    {
        $this->checkCsrf();
        $queued = Outbox::retry(Database::connection(), (int)$id);
        Flash::set('admin.appointments.notice', $queued ? 'Notifica rimessa in coda.' : 'Notifica non più in errore.');
        $this->redirect('/admin/appointments');
    }

    private function change(int $id, bool $accept): void
    {
        $this->checkCsrf();
        try {
            $service = new Appointments(Database::connection(), GoogleCalendarClient::configuredClient());
            Flash::set('admin.appointments.notice', $service->decide($id, $accept));
        } catch (\DomainException $e) {
            Flash::set('admin.appointments.error', $e->getMessage());
        } catch (\Throwable $e) {
            Flash::set('admin.appointments.error', 'Aggiornamento non confermato. Verifica lo stato e riprova.');
        }
        $this->redirect('/admin/appointments');
    }

    private function checkCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            Flash::set('admin.appointments.error', 'Sessione scaduta, riprova.');
            $this->redirect('/admin/appointments');
        }
    }
}
