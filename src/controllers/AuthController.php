<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repository\Database;
use App\Repository\DuplicateUserException;
use App\Repository\LoginAttemptRepository;
use App\Service\AuthService;
use App\Service\LoginThrottle;
use App\Service\MailerException;
use App\Service\RegistrationRules;
use App\Service\Translator;

class AuthController extends AppController
{
    private const LEVELS = ['beginner', 'enthusiast', 'master'];
    private const SPECIES = ['pinus', 'acer', 'juniperus', 'ficus', 'ulmus'];

    // Obsługa trasy: GET /login (opcjonalnie ?login=…: wpisany login po potwierdzeniu adresu e-mail;
    // ?next=…: strona, na którą wrócić po zalogowaniu)
    public function login(): void
    {
        $this->redirectIfLoggedIn();

        $prefill = $_GET['login'] ?? '';

        $this->render('login', [
            'pageTitle' => $this->t('auth.login.pageTitle'),
            'errors' => [],
            'old' => ['login' => is_string($prefill) ? mb_substr(trim($prefill), 0, 120) : ''],
            'next' => $this->nextPath() ?? '',
        ]);
    }

    // Obsługa trasy: POST /login
    public function authenticate(): void
    {
        $this->requireCsrf();

        $this->redirectIfLoggedIn();

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($login === '' || $password === '') {
            $this->renderLoginError($this->t('auth.login.missing'), $login);
            return;
        }

        // Limit sprawdzamy przed hasłem: zablokowany klient nie dostaje odpowiedzi na żadną próbę (także poprawną),
        // a 429 wygląda tak samo dla istniejących i nieistniejących loginów.
        $throttle = new LoginThrottle(new LoginAttemptRepository(Database::connection()));
        $ip = LoginThrottle::clientIp();
        $wait = $throttle->check($login, $ip);
        if ($wait !== null) {
            $minutes = (int) ceil($wait / 60);
            header('Retry-After: ' . $wait);
            $this->renderLoginError($this->t('auth.login.throttled', ['count' => $minutes]), $login, status: 429);
            return;
        }

        $status = $this->auth()->attempt($login, $password);

        if ($status === AuthService::LOGIN_INVALID) {
            $throttle->recordFailure($login, $ip);
            $this->renderLoginError($this->t('auth.login.invalid'), $login);
            return;
        }

        if ($status === AuthService::LOGIN_BLOCKED) {
            $this->renderLoginError($this->t('auth.login.blocked'), $login, status: 403);
            return;
        }

        if ($status === AuthService::LOGIN_UNVERIFIED) {
            $this->renderLoginError($this->t('auth.login.unverified'), $login, true);
            return;
        }

        $throttle->clear($login);
        // Tylko świadomy wybór: nowa przeglądarka bez ciasteczka nie zmienia języka zapisanego na koncie.
        if (isset($_COOKIE[Translator::COOKIE])) {
            $this->auth()->rememberLanguage($this->translator()->language());
        }
        $this->redirect($this->nextPath() ?? '/collection');
    }

    // Obsługa trasy: GET /register
    public function register(): void
    {
        $this->redirectIfLoggedIn();

        $this->render('register', [
            'pageTitle' => $this->t('auth.register.pageTitle'),
            'pageDescription' => $this->t('auth.register.pageDescription'),
            'canonicalPath' => '/register',
            'errors' => [],
            'old' => $this->registerDefaults(),
        ]);
    }

    // Obsługa trasy: POST /register
    public function store(): void
    {
        $this->requireCsrf();

        $this->redirectIfLoggedIn();

        $login = RegistrationRules::normalize((string) ($_POST['login'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = RegistrationRules::normalize((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordRepeat = (string) ($_POST['password_repeat'] ?? '');
        $level = (string) ($_POST['experience'] ?? '');
        $species = array_values(array_intersect(self::SPECIES, (array) ($_POST['species'] ?? [])));
        $termsAccepted = ($_POST['terms'] ?? '') === '1';

        $errors = [];
        $rules = new RegistrationRules($this->auth(), $this->translator());

        $loginCheck = $rules->checkLogin($login);
        if ($loginCheck['message'] !== '') {
            $errors['login'] = $loginCheck['message'];
        }

        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors['name'] = $this->t('validation.name');
        }

        $emailCheck = $rules->checkEmail($email);
        if ($emailCheck['message'] !== '') {
            $errors['email'] = $emailCheck['message'];
        }

        if (mb_strlen($password) < 8 || mb_strlen($password) > 128) {
            $errors['password'] = $this->t('validation.password');
        } elseif (!hash_equals($password, $passwordRepeat)) {
            $errors['password_repeat'] = $this->t('validation.passwordRepeat');
        }

        if (!in_array($level, self::LEVELS, true)) {
            $level = 'beginner';
        }

        if (!$termsAccepted) {
            $errors['terms'] = $this->t('validation.terms');
        }

        // Unikalne indeksy w bazie łapią też wyścig dwóch rejestracji tym samym loginem lub adresem.
        $user = null;
        if ($errors === []) {
            try {
                $user = $this->auth()->register($login, $name, $email, $password, $level, $species);
            } catch (DuplicateUserException $duplicate) {
                $errors[$duplicate->field] = $rules->takenMessage($duplicate->field);
            }
        }

        if ($errors !== [] || $user === null) {
            http_response_code(422);
            $this->render('register', [
                'pageTitle' => $this->t('auth.register.errorPageTitle'),
                'errors' => $errors,
                'old' => ['login' => $login, 'name' => $name, 'email' => $email, 'experience' => $level, 'species' => $species, 'terms' => $termsAccepted],
            ]);
            return;
        }

        // Konto czeka na potwierdzenie adresu: link przychodzi e-mailem, logowanie dopiero po kliknięciu.
        $this->session()->set(VerificationController::PENDING_EMAIL, $email);
        try {
            $this->emailVerification()->send($user);
        } catch (MailerException $exception) {
            error_log('KOMOREBI: nie wysłano e-maila weryfikacyjnego: ' . $exception->getMessage());
            $this->flash('error', $this->t('auth.register.mailFailed'));
        }

        $this->redirect('/verify-email');
    }

    // Obsługa trasy: POST /logout
    public function logout(): void
    {
        $this->requireCsrf();

        $this->auth()->logout();
        $this->redirect('/');
    }

    private function redirectIfLoggedIn(): void
    {
        if ($this->auth()->currentUser() !== null) {
            $this->redirect($this->nextPath() ?? '/collection');
        }
    }

    /**
     * Adres powrotu po zalogowaniu (`next` z formularza lub adresu), o ile prowadzi do strony tej aplikacji:
     * ścieżka od pojedynczego `/` (bez `//` i `\`, więc bez innej domeny), bez znaków sterujących,
     * i nie do samego logowania, rejestracji ani wylogowania.
     */
    private function nextPath(): ?string
    {
        $next = $_POST['next'] ?? $_GET['next'] ?? null;
        if (!is_string($next) || strlen($next) > 2048 || !str_starts_with($next, '/') || str_starts_with($next, '//')
            || preg_match('/[\x00-\x1F\x7F\\\\]/', $next) === 1) {
            return null;
        }

        $path = parse_url($next, PHP_URL_PATH);
        if (!is_string($path) || in_array(strtolower(rtrim($path, '/')), ['/login', '/register', '/logout'], true)) {
            return null;
        }

        return $next;
    }

    private function renderLoginError(string $message, string $login, bool $unverified = false, int $status = 401): void
    {
        http_response_code($status);
        $this->render('login', [
            'pageTitle' => $this->t('auth.login.pageTitle'),
            'errors' => ['form' => $message],
            'unverified' => $unverified,
            'old' => ['login' => $login],
            'next' => $this->nextPath() ?? '',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function registerDefaults(): array
    {
        return ['login' => '', 'name' => '', 'email' => '', 'experience' => 'beginner', 'species' => [], 'terms' => false];
    }
}
