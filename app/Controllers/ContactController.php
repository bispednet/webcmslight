<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Commercial\Campaigns;
use App\Services\Catalog\PcQuoteService;
use App\Services\Contact\PublicForm;
use App\Services\Contact\Submissions;
use App\Support\Flash;
use App\Support\I18n;
use App\Support\Sanitizer;
use App\Support\Validator;

final class ContactController extends Controller
{
    public function submit(): void
    {
        $this->save(PublicForm::input('form_kind') === 'support' ? 'support' : 'contact');
    }

    public function withdrawal(): void
    {
        $this->save('withdrawal');
    }

    private function save(string $kind): void
    {
        $withdrawal = $kind === 'withdrawal';
        $support = $kind === 'support';
        $locale = I18n::currentLocale();
        $path = match ($kind) {
            'withdrawal' => PublicForm::text('/recesso', '/en/withdrawal'),
            'support' => PublicForm::text('/teleassistenza#richiesta', '/en/remote-support#richiesta'),
            default => PublicForm::text('/contatti', '/en/contact'),
        };
        $quote = $kind === 'contact' ? PublicForm::input('pc_quote') : '';
        $prefix = $withdrawal ? 'withdrawal' : $kind;
        if ($receipt = PublicForm::receipt($kind)) {
            Flash::set($prefix . '_success', $receipt);
            $this->redirect($path);
        }
        $map = ['name'=>'string', 'email'=>'string', 'message'=>'text'] + ($withdrawal
            ? ['contract_ref'=>'string']
            : ['phone'=>'string', 'topic'=>'string', 'operating_system'=>'string']);
        $campaign = $withdrawal ? 'ND' : Campaigns::fromUtm($_POST);
        $fail = function (string $error) use ($kind, $prefix, $map, $path, $quote, $campaign): void {
            PublicForm::remember($kind, array_keys($map));
            Flash::set($prefix . '_error', $error);
            $retry = $path . ($quote !== '' ? '?pc_quote=' . rawurlencode(mb_substr($quote, 0, 64)) : '');
            $this->redirect(Campaigns::url($retry, $campaign));
        };
        if ($error = PublicForm::check($kind)) {
            $fail($error);
        }
        $fields = Sanitizer::clean($_POST, $map);
        $fields['email'] = PublicForm::input('email');
        $fields['message'] = PublicForm::input('message');
        $errors = Validator::validate($fields, [
            'name'=>['required'=>true, 'max'=>120],
            'email'=>['required'=>true, 'email'=>true, 'max'=>150],
            'phone'=>['max'=>80], 'topic'=>['max'=>120], 'operating_system'=>['max'=>80],
            'contract_ref'=>['required'=>$withdrawal, 'max'=>180],
            'message'=>['required'=>!$withdrawal, 'max'=>$withdrawal ? 1200 : 2000],
        ]);
        if ($errors) {
            $fail(PublicForm::text('Controlla i campi obbligatori, l’email e la lunghezza del testo.',
                'Check the required fields, email address and message length.'));
        }

        if ($withdrawal) {
            $submitted = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Rome')))->format('Y-m-d H:i:s T');
            $message = "DICHIARAZIONE DI RECESSO ONLINE\nData e ora trasmissione: {$submitted}\n"
                . "Nome consumatore: {$fields['name']}\nEmail per conferma: {$fields['email']}\n"
                . "Contratto/ordine/prodotto: {$fields['contract_ref']}\n\n"
                . "Il consumatore comunica la decisione di recedere dal contratto indicato.\n\n"
                . "Note del consumatore:\n{$fields['message']}";
        } else {
            $topic = $support ? 'Teleassistenza' : $fields['topic'];
            $message = ($fields['phone'] !== '' ? "Telefono: {$fields['phone']}\n" : '')
                . ($topic !== '' ? "Tipo richiesta: {$topic}\n" : '')
                . ($support ? "Sistema operativo: {$fields['operating_system']}\n" : '')
                . "\n{$fields['message']}";
        }

        try {
            $db = Database::connection();
            if ($quote !== '') {
                $summary = (new PcQuoteService($db))->verify($quote);
                $message .= "\n\n{$summary}";
            }
            $reference = (new Submissions($db))->create($kind, PublicForm::key($kind), $locale, [
                'name'=>$fields['name'], 'email'=>$fields['email'], 'message'=>$message,
                'topic'=>$withdrawal ? 'Altro' : $topic,
                'ip'=>@inet_pton($_SERVER['REMOTE_ADDR'] ?? '') ?: null,
                'agent'=>mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250),
            ], $campaign);
        } catch (\DomainException $e) {
            $fail(PublicForm::text('Il preventivo PC è cambiato o è scaduto. Verifica di nuovo la configurazione prima di inviare.',
                'The quote changed or expired. Review your PC configuration before submitting.'));
        } catch (\Throwable $e) {
            $fail(PublicForm::text('Impossibile confermare la registrazione. Riprova o chiamaci allo 0565 31136.',
                'We could not confirm your request. Please try again or call +39 0565 31136.'));
        }
        $receipt = $withdrawal
            ? PublicForm::text("Recesso registrato. Pratica #{$reference}. Ricevuta in coda per l’invio.",
                "Withdrawal recorded. Reference #{$reference}. Your receipt is queued for delivery.")
            : PublicForm::text("Richiesta ricevuta. Pratica #{$reference}. Ti risponderemo appena possibile.",
                "Request received. Reference #{$reference}. We will contact you as soon as possible.");
        PublicForm::completed($kind, $receipt);
        Flash::set($prefix . '_success', $receipt);
        $this->redirect($path);
    }
}
