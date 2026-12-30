<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Commercial\Campaigns;
use App\Services\Contact\PublicForm;
use App\Services\Contact\Submissions;
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\I18n;
use App\Support\Validator;

final class AppointmentController extends Controller
{
    public function show(): void
    {
        $this->view('public/appointments', [
            'title' => PublicForm::text('Prenota appuntamento', 'Request an appointment'),
            'csrfToken' => Csrf::token(),
            'success' => Flash::pull('appointments.success'),
            'error' => Flash::pull('appointments.error'),
        ]);
    }

    public function submit(): void
    {
        $path = PublicForm::text('/appuntamenti', '/en/appointments');
        $kind = 'appointment';
        if ($receipt = PublicForm::receipt($kind)) {
            Flash::set('appointments.success', $receipt);
            $this->redirect($path);
        }
        $values = [];
        foreach (['name','email','phone','service_type','meeting_type','date','time','notes'] as $field) {
            $values[$field] = PublicForm::input($field);
        }
        $campaign = Campaigns::fromUtm($_POST);
        $fail = function (string $message) use ($path, $values, $campaign): void {
            PublicForm::remember('appointment', array_keys($values));
            Flash::set('appointments.error', $message);
            $this->redirect(Campaigns::url($path, $campaign));
        };
        if ($error = PublicForm::check($kind)) {
            $fail($error);
        }
        $invalid = Validator::validate($values, [
            'name'=>['required'=>true,'max'=>150], 'email'=>['required'=>true,'email'=>true,'max'=>190],
            'phone'=>['max'=>80], 'service_type'=>['required'=>true,'max'=>120], 'notes'=>['max'=>4000],
        ]);
        if ($invalid || !in_array($values['meeting_type'], ['negozio','whatsapp','meet'], true)) {
            $fail(PublicForm::text('Controlla i dati di contatto, il servizio e la modalità.', 'Check your contact details, service and meeting type.'));
        }
        $zone = new \DateTimeZone('Europe/Rome');
        $when = $values['date'] . ' ' . $values['time'];
        $start = preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d$/D', $when)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $when, $zone) : false;
        if (!$start || $start->format('Y-m-d H:i') !== $when || $start < new \DateTimeImmutable('tomorrow', $zone)
            || $values['time'] < '09:00' || $values['time'] > '19:00' || (int)$start->format('i') % 15 !== 0) {
            $fail(PublicForm::text('Scegli una data futura e un orario valido.', 'Choose a future date and a valid time.'));
        }
        $duration = max(15, (int)config('calendar.default_duration_minutes', 30));
        try {
            $ref = (new Submissions(Database::connection()))->create($kind, PublicForm::key($kind), I18n::currentLocale(), [
                'name'=>$values['name'], 'email'=>$values['email'], 'phone'=>$values['phone'],
                'service'=>$values['service_type'], 'meeting'=>$values['meeting_type'], 'notes'=>$values['notes'],
                'starts'=>$start->format('Y-m-d H:i:s'), 'ends'=>$start->modify("+{$duration} minutes")->format('Y-m-d H:i:s'),
            ], $campaign);
        } catch (\Throwable $e) {
            $fail(PublicForm::text('Registrazione non confermata. Riprova o chiamaci allo 0565 31136.',
                'We could not confirm your request. Please try again or call +39 0565 31136.'));
        }
        $receipt = PublicForm::text("Richiesta ricevuta. Pratica #{$ref}. Ti confermeremo la disponibilità.",
            "Request received. Reference #{$ref}. We will confirm availability.");
        PublicForm::completed($kind, $receipt);
        Flash::set('appointments.success', $receipt);
        $this->redirect($path);
    }
}
