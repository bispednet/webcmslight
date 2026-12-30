<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Container;
use App\Core\Controller;
use App\Core\Response;
use App\Core\View;
use App\Services\Auth\AdminNonceService;
use App\Services\Auth\AdminRepository;
use App\Services\Auth\SessionGuard;
use App\Services\Auth\SolanaVerifier;
use App\Services\Auth\UserIdentityRepository;
use App\Services\Auth\WalletVerifier;
use App\Services\Calendar\CalendarConnection;
use App\Services\Calendar\GoogleCalendarClient;
use App\Services\Security\Csrf;
use App\Support\Flash;
use App\Support\Session;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $notice = Flash::pull('auth_notice');
        $error = Flash::pull('auth_error');
        $authViewData = $this->authViewData();

        View::render('public/login', array_merge(compact('notice', 'error'), $authViewData));
    }

    public function showRegister(): void
    {
        $notice = Flash::pull('auth_notice');
        $error = Flash::pull('auth_error');
        $authViewData = $this->authViewData();

        View::render('public/register', array_merge(compact('notice', 'error'), $authViewData));
    }

    public function passwordLogin(): void
    {
        Session::ensureStarted();

        if (!$this->verifyFormCsrf('auth_error')) {
            $this->redirect('/login');
        }
        if (!$this->throttleAuthAction('login')) {
            Flash::set('auth_error', 'Troppi tentativi ravvicinati. Attendi un minuto e riprova.');
            $this->redirect('/login');
        }

        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $configured = SessionGuard::configuredAccount($email);
        $matched = null;
        if ($password !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($configured !== null) {
                if (SessionGuard::configuredPassword($configured, $password)) {
                    $matched = $configured;
                }
            } else {
                $matched = $this->findRegisteredPasswordUser($email, $password);
            }
        }

        if (!$matched) {
            Flash::set('auth_error', 'Credenziali non valide. Controlla email e password.');
            $this->redirect('/login');
        }

        $role = (string)($matched['role'] ?? 'cliente');
        $name = (string)($matched['name'] ?? $email);

        (new SessionGuard())->login($name, $email, $role, $configured ? 'configured' : 'password', (int)($matched['id'] ?? 0));
        if (in_array($role, ['admin', 'commesso'], true)) {
            $this->redirect('/admin/dashboard');
        }

        Flash::set('auth_notice', 'Accesso effettuato. Benvenuto nella tua area Bisped.');
        $this->redirect('/area-clienti');
    }

    public function register(): void
    {
        Session::ensureStarted();

        if (!$this->verifyFormCsrf('auth_error')) {
            $this->redirect('/login');
        }
        if (!$this->throttleAuthAction('register')) {
            Flash::set('auth_error', 'Troppi tentativi ravvicinati. Attendi un minuto e riprova.');
            $this->redirect('/login');
        }

        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        if ($name === '' || mb_strlen($name)>190 || strlen($email)>190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($password) < 8 || str_contains($password, "\0")) {
            Flash::set('auth_error', 'Inserisci nome, email valida e password di almeno 8 caratteri.');
            $this->redirect('/login');
        }

        if (SessionGuard::configuredAccount($email) || SessionGuard::googleAdmin($email)
            || (new AdminRepository())->findByEmail($email)
            || !(new UserIdentityRepository())->registerCustomer($email, $name, $password)) {
            Flash::set('auth_error', 'Registrazione non disponibile. Verifica i dati o accedi al tuo account.');
            $this->redirect('/login');
        }
        (new SessionGuard())->login($name, $email, 'cliente', 'password');

        Flash::set('auth_notice', 'Registrazione completata. Benvenuto nella tua area Bisped.');
        $this->redirect('/area-clienti');
    }

    public function issueNonce(): void
    {
        header('Cache-Control: no-store');
        if (!$this->throttleAuthAction('nonce')) {
            Response::json(['error'=>'Riprova tra un minuto.'], 429);
            return;
        }
        $nonceService = new AdminNonceService();
        $nonce = $nonceService->issueNonce();
        $this->rememberNonce($nonce, 'legacy');

        Response::json([
            'nonce' => $nonce,
            'message' => "Bisped Admin Login\nNonce: {$nonce}",
        ]);
    }

    public function googleRedirect(): void
    {
        Session::ensureStarted();
        $google = Container::get('config', [])['google'] ?? [];
        $clientId = (string)($google['client_id'] ?? '');
        $redirectUri = (string)($google['redirect_uri'] ?? '');

        if ($clientId === '' || $redirectUri === '') {
            Flash::set('auth_error', 'Login Google non configurato: mancano client ID o redirect URI.');
            $this->redirect('/login');
        }

        $state = bin2hex(random_bytes(24));
        $_SESSION['google_oauth_state'] = $state;
        $_SESSION['google_oauth_expires'] = time() + 600;

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        $this->redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function calendarConnect(): void
    {
        Session::ensureStarted();
        $connection = new CalendarConnection();
        if (!$this->verifyFormCsrf('admin.appointments.error') || !$connection->canConnect()) {
            $this->redirect('/admin/appointments');
        }
        $this->redirect($connection->authorize());
    }

    private function calendarCallback(string $state, string $code): never
    {
        $connection = new CalendarConnection();
        $message = 'Richiesta Calendar scaduta o annullata. Riprova dal pannello Appuntamenti.';
        if ((new SessionGuard())->check() && $connection->consume($state) && $code !== '') {
            try {
                $google = config('google', []);
                $response = $this->exchangeGoogleCode($code, $google);
                $profile = !empty($response['id_token'])
                    ? $this->verifyGoogleToken($response['id_token'], $google['client_id']) : null;
                if (!$profile || empty($response['access_token'])) {
                    throw new \RuntimeException('Identità non confermata.');
                }
                GoogleCalendarClient::checkPrimaryAccess($response['access_token']);
                $connection->save((string)$profile['email'], $response);
                Flash::set('admin.appointments.notice', 'Accesso al calendario principale verificato. Sincronizzazione attiva.');
                $this->redirect('/admin/appointments');
            } catch (\Throwable) {
                $message = 'Collegamento non completato. Verifica account amministratore, consenso e attivazione di Google Calendar API.';
            }
        }
        Flash::set('admin.appointments.error', $message);
        $this->redirect('/admin/appointments');
        exit;
    }

    public function googleCallback(): void
    {
        Session::ensureStarted();
        $state = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
        $code = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
        if (str_starts_with($state, 'cal.')) {
            $this->calendarCallback($state, $code);
        }
        $expectedState = (string)($_SESSION['google_oauth_state'] ?? '');
        $expires = $_SESSION['google_oauth_expires'] ?? 0;
        unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_expires']);

        if ($state === '' || $code === '' || $expires <= time() || !hash_equals($expectedState, $state)) {
            Flash::set('auth_error', 'Login Google non valido o scaduto.');
            $this->redirect('/login');
        }

        $google = Container::get('config', [])['google'] ?? [];
        $token = $this->exchangeGoogleCode($code, $google);
        if (!$token || empty($token['id_token'])) {
            Flash::set('auth_error', 'Google non ha restituito un token valido.');
            $this->redirect('/login');
        }

        $profile = $this->verifyGoogleToken((string)$token['id_token'], (string)($google['client_id'] ?? ''));
        if (!$profile) {
            Flash::set('auth_error', 'Token Google non verificabile.');
            $this->redirect('/login');
        }

        $email = strtolower((string)($profile['email'] ?? ''));
        $role = SessionGuard::googleAdmin($email) ? 'admin' : 'cliente';
        $name = (string)($profile['name'] ?? $email);

        $identity = new UserIdentityRepository();
        $user = $identity->upsertGoogleUser($email, $name, (string)($profile['picture'] ?? ''), (string)$profile['sub'], 'cliente');
        if (($user['status'] ?? '') !== 'active') {
            Flash::set('auth_error', 'Accesso non disponibile.');
            $this->redirect('/login');
        }
        $identity->audit((int)$user['id'], 'google', $email, 'success', null);

        (new SessionGuard())->login($name, $email, $role, 'google', (int)$user['id']);
        $_SESSION['user_avatar'] = (string)($profile['picture'] ?? '');

        if ($role === 'admin') {
            $this->redirect('/admin/dashboard');
        }

        $this->redirect('/area-clienti');
    }

    public function issueWalletNonce(): void
    {
        header('Cache-Control: no-store');
        $chain = is_string($_GET['chain'] ?? 'evm') ? strtolower($_GET['chain'] ?? 'evm') : '';
        $address = is_string($_GET['address'] ?? null) ? trim($_GET['address']) : '';
        $provider = $chain === 'solana' ? 'solana_wallet' : 'evm_wallet';

        $valid = match ($chain) {
            'evm' => preg_match('/\A0x[a-f0-9]{40}\z/i', $address),
            'solana' => preg_match('/\A[1-9A-HJ-NP-Za-km-z]{32,44}\z/', $address),
            default => false,
        };
        if (!$valid) {
            Response::json(['error' => 'Wallet non valido.'], 422);
            return;
        }
        if (!$this->throttleAuthAction('nonce')) {
            Response::json(['error'=>'Riprova tra un minuto.'], 429);
            return;
        }

        $message = "Bisped Login\nChain: {$chain}\nAddress: {$address}\nNonce: " . bin2hex(random_bytes(16));
        $repository = new UserIdentityRepository();
        $nonce = $repository->issueWalletNonce($provider, $address, $message);
        $this->rememberNonce($nonce, $chain . ':' . $address);

        Response::json([
            'nonce' => $nonce,
            'message' => $message,
            'chain' => $chain,
        ]);
    }

    public function verifyWallet(): void
    {
        Session::ensureStarted();
        $payload = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($payload)) {
            Response::json(['error' => 'Invalid request payload.'], 400);
            return;
        }

        $chain = is_string($payload['chain'] ?? 'evm') ? strtolower($payload['chain'] ?? 'evm') : '';
        $address = is_string($payload['address'] ?? null) ? trim($payload['address']) : '';
        $signature = is_string($payload['signature'] ?? null) ? $payload['signature'] : '';
        $nonce = is_string($payload['nonce'] ?? null) ? $payload['nonce'] : '';
        if (!$this->takeNonce($nonce, $chain . ':' . $address)) {
            Response::json(['error' => 'Nonce expired or invalid.'], 400);
            return;
        }
        $provider = $chain === 'solana' ? 'solana_wallet' : 'evm_wallet';

        $identity = new UserIdentityRepository();
        $message = $identity->consumeWalletNonce($provider, $address, $nonce);
        if (!$message) {
            $identity->audit(null, $provider, $address, 'failure', 'nonce_invalid');
            Response::json(['error' => 'Nonce expired or invalid.'], 400);
            return;
        }

        try {
            $valid = $chain === 'solana'
                ? (new SolanaVerifier())->verifySignature($address, $message, $signature)
                : (new WalletVerifier())->verifyEvmSignature($address, $message, $signature);
        } catch (\Throwable) {
            $valid = false;
        }

        if (!$valid) {
            $identity->audit(null, $provider, $address, 'failure', 'signature_invalid');
            Response::json(['error' => 'Wallet signature verification failed.'], 401);
            return;
        }

        $adminAllowed = SessionGuard::walletAdmin($chain, $address);
        $user = $identity->upsertWalletUser($chain, $chain === 'evm' ? strtolower($address) : $address, $adminAllowed);
        if (($user['status'] ?? '') !== 'active') {
            Response::json(['error'=>'Accesso non disponibile.'], 403);
            return;
        }
        $identity->audit((int)$user['id'], $provider, $address, 'success', null);

        $name = (string)($user['display_name'] ?? strtoupper($chain) . ' wallet');
        (new SessionGuard())->login($name, '', $adminAllowed ? 'admin' : 'cliente', $chain, (int)$user['id'], $address);

        if ($adminAllowed) {
            Response::json(['success' => true, 'redirect' => '/admin/dashboard']);
            return;
        }

        Response::json(['success' => true, 'redirect' => '/area-clienti']);
    }

    public function verify(): void
    {
        $body = file_get_contents('php://input');
        $payload = json_decode($body, true);

        if (!is_array($payload)) {
            Response::json(['error' => 'Invalid request payload.'], 400);
            return;
        }

        $nonce = $payload['nonce'] ?? '';
        $address = $payload['address'] ?? '';
        $signature = $payload['signature'] ?? '';

        if (!is_string($nonce) || !is_string($address) || !is_string($signature)) {
            Response::json(['error' => 'Missing required fields.'], 422);
            return;
        }

        $nonceService = new AdminNonceService();

        if (!$this->takeNonce($nonce, 'legacy')) {
            Response::json(['error' => 'Nonce expired or invalid.'], 400);
            return;
        }
        $verifier = new WalletVerifier();
        $message = "Bisped Admin Login\nNonce: {$nonce}";

        try {
            $verified = $verifier->verifyEvmSignature($address, $message, $signature);
        } catch (\Throwable) {
            $verified = false;
        }
        if (!$verified) {
            Response::json(['error' => 'Signature verification failed.'], 401);
            return;
        }

        $repository = new AdminRepository();
        $admin = $repository->findByWallet($address);

        if (!$admin) {
            Response::json(['error' => 'Wallet not authorized.'], 403);
            return;
        }

        if (!$nonceService->consume($nonce, (int)$admin['id'])) {
            Response::json(['error' => 'Nonce expired or invalid.'], 400);
            return;
        }

        (new SessionGuard())->login((string)$admin['display_name'], '', 'admin', 'legacy', 0, $address);

        Response::json([
            'success' => true,
            'redirect' => '/admin/dashboard',
        ]);
    }

    public function logout(): void
    {
        Session::ensureStarted();
        $token = $_POST['csrf_token'] ?? null;
        if (!Csrf::verify(is_string($token) ? $token : null)) {
            http_response_code(403);
            echo 'Modulo scaduto. Ricarica la pagina prima di uscire.';
            return;
        }

        $guard = new SessionGuard();
        $guard->logout();

        Flash::set('auth_notice', 'Sei uscito dalla tua area riservata.');
        $this->redirect('/login');
    }

    private function rememberNonce(string $nonce, string $subject): void
    {
        $_SESSION['login_nonces'][$nonce] = $subject;
        $_SESSION['login_nonces'] = array_slice($_SESSION['login_nonces'], -8, null, true);
    }

    private function takeNonce(string $nonce, string $subject): bool
    {
        $expected = $_SESSION['login_nonces'][$nonce] ?? null;
        unset($_SESSION['login_nonces'][$nonce]);
        return is_string($expected) && hash_equals($expected, $subject);
    }

    private function verifyFormCsrf(string $flashKey): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        if (Csrf::verify(is_string($token) ? $token : null)) {
            return true;
        }

        Flash::set($flashKey, 'Sessione scaduta. Ricarica la pagina e riprova.');
        return false;
    }

    private function authViewData(): array
    {
        $config = Container::get('config');

        return [
            'projectId' => $config['wallet']['project_id'] ?? '',
            'rpcUrl' => $config['wallet']['rpc_url'] ?? '',
            'googleConfigured' => !empty($config['google']['client_id'])
                && !empty($config['google']['client_secret'])
                && !empty($config['google']['redirect_uri']),
            'googleRedirectUri' => (string)($config['google']['redirect_uri'] ?? ''),
            'csrfToken' => Csrf::token(),
        ];
    }

    private function throttleAuthAction(string $bucket): bool
    {
        $key = '_auth_rate_' . $bucket;
        $now = time();
        $attempts = $_SESSION[$key] ?? [];
        if (!is_array($attempts)) {
            $attempts = [];
        }
        $attempts = array_values(array_filter($attempts, static fn(int $ts): bool => $ts > $now - 60));
        if (count($attempts) >= 8) {
            $_SESSION[$key] = $attempts;
            return false;
        }
        $attempts[] = $now;
        $_SESSION[$key] = $attempts;
        return true;
    }

    private function findRegisteredPasswordUser(string $email, string $password): ?array
    {
        try {
            $pdo = \App\Core\Database::connection();
            $stmt = $pdo->prepare(
                'SELECT u.id, u.email, u.display_name, u.password_hash, GROUP_CONCAT(r.role_key) AS roles
                 FROM users u
                 LEFT JOIN user_roles r ON r.user_id = u.id
                 WHERE LOWER(u.email) = LOWER(:email) AND u.status = "active"
                 GROUP BY u.id, u.email, u.display_name, u.password_hash
                 LIMIT 1'
            );
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            if (!$user || empty($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
                return null;
            }

            $roles = array_filter(explode(',', (string)($user['roles'] ?? '')));
            $role = in_array('admin', $roles, true) ? 'admin' : (in_array('commesso', $roles, true) ? 'commesso' : 'cliente');

            return [
                'id' => (int)$user['id'],
                'name' => (string)($user['display_name'] ?: $email),
                'email' => $email,
                'role' => $role,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function exchangeGoogleCode(string $code, array $google): ?array
    {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => (string)($google['client_id'] ?? ''),
                'client_secret' => (string)($google['client_secret'] ?? ''),
                'redirect_uri' => (string)($google['redirect_uri'] ?? ''),
                'grant_type' => 'authorization_code',
            ]),
            CURLOPT_TIMEOUT => 12,
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if (!is_string($raw) || $status < 200 || $status >= 300) {
            return null;
        }

        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }

    private function verifyGoogleToken(string $idToken, string $clientId): ?array
    {
        $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if (!is_string($raw) || $status < 200 || $status >= 300) {
            return null;
        }

        $profile = json_decode($raw, true);
        if (!is_array($profile)) {
            return null;
        }
        if ($clientId === '' || ($profile['aud'] ?? '') !== $clientId
            || !in_array($profile['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            || (int)($profile['exp'] ?? 0) <= time() || !is_string($profile['sub'] ?? null) || $profile['sub'] === ''
            || !filter_var($profile['email'] ?? null, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        if (!in_array($profile['email_verified'] ?? null, ['true', true], true)) {
            return null;
        }

        return $profile;
    }

}
