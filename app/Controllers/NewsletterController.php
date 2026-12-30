<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\Contact\Newsletter;
use App\Services\Contact\PublicForm;
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\I18n;
use App\Support\Validator;

final class NewsletterController extends Controller
{
    public function subscribe(): void
    {
        $path = PublicForm::text('/#newsletter', '/en/#newsletter');
        if ($receipt = PublicForm::receipt('newsletter')) {
            Flash::set('newsletter_success', $receipt);
            $this->redirect($path);
        }
        $email = PublicForm::input('email');
        $name = PublicForm::input('name');
        $error = PublicForm::check('newsletter');
        if (!$error && (PublicForm::input('newsletter_consent') !== '1' || Validator::validate(compact('email', 'name'), [
            'name'=>['required'=>true, 'max'=>120], 'email'=>['required'=>true, 'email'=>true, 'max'=>190],
        ]))) {
            $error = PublicForm::text('Controlla nome, email e consenso alla newsletter.',
                'Check your name, email and newsletter consent.');
        }
        if (!$error) {
            try {
                $this->newsletter()->request($email, $name, I18n::currentLocale());
            } catch (\Throwable $e) {
                $error = PublicForm::text('Iscrizione non disponibile. Riprova più tardi.', 'Sign-up is unavailable. Please try later.');
            }
        }
        if ($error) {
            PublicForm::remember('newsletter', ['email', 'name']);
            Flash::set('newsletter_error', $error);
        } else {
            $receipt = PublicForm::text('Per le nuove iscrizioni, controlla la posta e conferma entro 48 ore.',
                'For new subscriptions, check your email and confirm within 48 hours.');
            PublicForm::completed('newsletter', $receipt);
            Flash::set('newsletter_success', $receipt);
        }
        $this->redirect($path);
    }

    public function confirm(): void
    {
        $this->action('confirm');
    }

    public function unsubscribe(): void
    {
        $this->action('unsubscribe');
    }

    private function action(string $action): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
        $en = I18n::currentLocale() === 'en';
        $post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        $token = $post ? PublicForm::input('token') : (is_string($_GET['token'] ?? null) ? $_GET['token'] : '');
        $ok = null;
        if ($post) {
            try {
                $ok = Csrf::verify(PublicForm::input('csrf_token')) && $this->newsletter()->apply($action, $token);
            } catch (\Throwable $e) {
                http_response_code(503);
                $ok = false;
            }
        }
        $this->view('public/newsletter-action', compact('en', 'action', 'ok', 'token'));
    }

    private function newsletter(): Newsletter
    {
        return new Newsletter(Database::connection(), (string)config('app.key', ''));
    }
}
