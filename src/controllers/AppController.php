<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repository\Database;
use App\Repository\EmailVerificationRepository;
use App\Repository\DemoTreeRepository;
use App\Repository\SensorRepository;
use App\Repository\TreeRepository;
use App\Repository\UserRepository;
use App\Repository\UserStateRepository;
use App\Service\AuthService;
use App\Service\CollectionService;
use App\Service\Csrf;
use App\Service\EmailVerification;
use App\Service\Flash;
use App\Service\Mailer;
use App\Service\NotificationService;
use App\Service\ScheduleService;
use App\Service\Session;
use App\Service\SecurityHeaders;
use App\Service\Translator;
use App\Support\PolishDate;

class AppController
{
    /** Motywy wymuszane ciasteczkiem; bez ciasteczka obowiązuje motyw systemu (prefers-color-scheme). */
    protected const THEMES = ['light', 'dark'];
    protected const THEME_COOKIE = 'theme';

    private ?Session $session = null;
    private ?AuthService $auth = null;
    private ?UserRepository $users = null;
    private ?UserStateRepository $states = null;
    private ?CollectionService $collection = null;
    private ?ScheduleService $schedule = null;
    private ?Translator $translator = null;

    /**
     * Daty (nazwy dni i miesięcy, „dziś”, „za 3 dni”) w języku interfejsu, zanim akcja zbuduje jakiekolwiek dane.
     */
    public function __construct()
    {
        PolishDate::useLanguage($this->translator()->language());
    }

    protected function session(): Session
    {
        return $this->session ??= new Session();
    }

    // Nie `users()`: tak nazywa się akcja AdminController (GET /admin/users).
    protected function userRepository(): UserRepository
    {
        return $this->users ??= new UserRepository(Database::connection());
    }

    protected function auth(): AuthService
    {
        return $this->auth ??= new AuthService($this->userRepository(), $this->session(), $this->translator());
    }

    protected function emailVerification(): EmailVerification
    {
        return new EmailVerification(
            new EmailVerificationRepository(Database::connection()),
            $this->userRepository(),
            Mailer::fromEnv(),
            $this->appUrl(),
        );
    }

    /**
     * Publiczny adres aplikacji bez końcowego `/` (APP_URL): linki w e-mailach, adres kanoniczny, mapa witryny.
     */
    protected function appUrl(): string
    {
        return rtrim((string) (getenv('APP_URL') ?: 'http://localhost:8080'), '/');
    }

    protected function csrf(): Csrf
    {
        return new Csrf($this->session());
    }

    protected function states(): UserStateRepository
    {
        return $this->states ??= new UserStateRepository();
    }

    protected function collection(): CollectionService
    {
        return $this->collection ??= new CollectionService(new DemoTreeRepository(), new TreeRepository(), $this->states(), new SensorRepository(), $this->translator());
    }

    protected function schedule(): ScheduleService
    {
        return $this->schedule ??= new ScheduleService($this->collection(), $this->translator());
    }

    protected function notifications(): NotificationService
    {
        return new NotificationService($this->collection(), $this->schedule(), $this->states(), $this->translator());
    }

    /**
     * Motyw z ciasteczka (`light`/`dark`) albo `system`, gdy użytkownik go nie wybrał.
     */
    protected function theme(): string
    {
        $theme = $_COOKIE[self::THEME_COOKIE] ?? null;

        return is_string($theme) && in_array($theme, self::THEMES, true) ? $theme : 'system';
    }

    /**
     * Język interfejsu z ciasteczka `lang` (ustawia je LanguageController); bez wyboru polski.
     */
    protected function translator(): Translator
    {
        return $this->translator ??= Translator::fromCookie($_COOKIE[Translator::COOKIE] ?? null);
    }

    /**
     * Tekst z katalogu `lang/<język>.php` (komunikaty kontrolerów: walidacja, błędy, flash).
     *
     * @param array<string, string|int|float> $params
     */
    protected function t(string $key, array $params = []): string
    {
        return $this->translator()->t($key, $params);
    }

    protected function flash(string $type, string $message): void
    {
        (new Flash($this->session()))->add($type, $message);
    }

    /**
     * Zwraca zalogowanego użytkownika (z bazy, nie z danych klienta). Gość dostaje:
     * przy GET przekierowanie na logowanie z powrotem na bieżący adres (`next`), przy `fetch` JSON 401,
     * a przy innym żądaniu (np. ręcznie wysłany POST) stronę błędu 401.
     *
     * @return array<string, mixed>
     */
    protected function requireLogin(): array
    {
        $user = $this->auth()->currentUser();
        if ($user !== null) {
            return $user;
        }

        if ($this->isAjax()) {
            $this->json(['ok' => false, 'message' => $this->t('errors.sessionExpired'), 'redirect' => '/login'], 401);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $this->redirect('/login?next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '/')));
        }

        $this->abort(401, $this->t('errors.401.message'));
    }

    /**
     * Jak requireLogin(), a do tego rola administratora odczytana z bazy; inny użytkownik dostaje 403.
     *
     * @return array<string, mixed>
     */
    protected function requireAdmin(): array
    {
        $user = $this->requireLogin();
        if ($user['isAdmin'] !== true) {
            $this->abort(403, $this->t('errors.403.message'));
        }

        return $user;
    }

    /**
     * Okaz zalogowanego użytkownika z adresu `{id}`; gdy go nie ma, odpowiedź 404 z podanym komunikatem.
     *
     * @return array<string, mixed>
     */
    protected function ownTree(int $userId, string $id, string $messageKey = 'collection.messages.treeMissing', string $fallback = '/collection'): array
    {
        return (ctype_digit($id) ? $this->collection()->find($userId, (int) $id) : null)
            ?? $this->respond($this->t($messageKey), $fallback, [], false, 404);
    }

    /**
     * Strony i dane zalogowanego użytkownika nie trafiają do pamięci podręcznej przeglądarki ani pośredników,
     * więc przycisk Wstecz po wylogowaniu nie pokaże ich ponownie.
     */
    protected function preventCaching(): void
    {
        header('Cache-Control: no-store, private');
        header('Pragma: no-cache');
    }

    /**
     * Przerywa żądanie POST bez poprawnego tokenu CSRF (pole `_csrf` lub nagłówek `X-CSRF-Token`).
     */
    protected function requireCsrf(): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if ($this->csrf()->isValid(is_string($token) ? $token : null)) {
            return;
        }

        $this->abort(419, $this->t('errors.419.message'));
    }

    /**
     * Renderuje sam komponent lub partial (np. `components/notifications`) bez pełnej strony, dla endpointów odświeżających fragmenty przez `fetch`.
     *
     * @param array<string, mixed> $variables
     */
    protected function renderPartial(string $partial, array $variables = []): never
    {
        $variables += [
            'currentUser' => $this->auth()->currentUser(),
            'csrfToken' => $this->csrf()->token(),
            'cspNonce' => SecurityHeaders::nonce(),
        ] + $this->textVariables();
        extract($variables, EXTR_SKIP);

        if ($currentUser !== null) {
            $this->preventCaching();
        }
        SecurityHeaders::send();
        header('Content-Type: text/html; charset=UTF-8');
        include __DIR__ . '/../../public/views/' . $partial . '.html.php';
        exit;
    }

    /**
     * Zapytanie wysłane przez `fetch` z `public/js/app.js` (nagłówek `X-Requested-With: fetch`).
     */
    protected function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    /**
     * Odpowiedź JSON; dane są zawsze świeże i należą do sesji, więc nigdy nie trafiają do pamięci podręcznej.
     *
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        $this->preventCaching();
        SecurityHeaders::sendMinimal(force: true);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * Odpowiedź na akcję POST: JSON dla `fetch`, a dla zwykłego formularza komunikat flash i powrót na stronę.
     *
     * @param array<string, mixed> $data dodatkowe dane dla JSON
     */
    protected function respond(string $message, string $fallback, array $data = [], bool $ok = true, int $status = 200): never
    {
        if ($this->isAjax()) {
            $this->json(['ok' => $ok, 'message' => $message] + $data, $ok ? 200 : $status);
        }

        $this->flash($ok ? 'success' : 'error', $message);
        $back = $_POST['_back'] ?? $fallback;
        $this->redirect(is_string($back) ? $back : $fallback);
    }

    protected function abort(int $status, string $message): never
    {
        if ($this->isAjax()) {
            $this->json(['ok' => false, 'message' => $message], $status);
        }

        http_response_code($status);
        $this->render('not-found', [
            'pageTitle' => $this->t('errors.pageTitle', ['code' => $status]),
            'errorCode' => $status,
            'errorTitle' => $this->t('errors.generic.title'),
            'errorMessage' => $message,
        ]);
        exit;
    }

    /**
     * Strona 404 z własnym tytułem i komunikatem (brak okazu, skanu, profilu albo trasy).
     */
    protected function renderNotFound(string $pageTitle, string $message): never
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => $pageTitle, 'errorMessage' => $message]);
        exit;
    }

    /**
     * Przekierowanie wewnątrz aplikacji. Odrzuca adresy zewnętrzne (ochrona przed open redirect): poza `//`
     * także `\` i znaki sterujące, bo przeglądarki czytają `/\evil.com` i `/<TAB>/evil.com` jak `//evil.com`.
     */
    protected function redirect(string $location): never
    {
        if (!str_starts_with($location, '/') || str_starts_with($location, '//') || preg_match('/[\\\\\x00-\x1F\x7F]/', $location) === 1) {
            $location = '/';
        }

        header('Location: ' . $location, true, 303);
        exit;
    }

    protected function render(string $template, array $variables = []): void
    {
        // Widok może podać `currentUser` sam (np. strona 503, gdy baza nie odpowiada i nie da się go odczytać).
        $user = array_key_exists('currentUser', $variables) ? $variables['currentUser'] : $this->auth()->currentUser();
        if ($user !== null) {
            $this->preventCaching();
        }
        // Strona HTML zawsze dostaje pełną politykę z nonce (bez znaczenia, gdy index.php już ją wysłał).
        SecurityHeaders::send();

        $variables += [
            'currentUser' => $user,
            'csrfToken' => $this->csrf()->token(),
            'cspNonce' => SecurityHeaders::nonce(),
        ] + $this->textVariables() + [
            'flashes' => (new Flash($this->session()))->pull(),
            'notifications' => $user !== null ? $this->notifications()->forUser($user['id']) : ['items' => [], 'unread' => 0],
            'sidebarSummary' => $user !== null ? $this->collection()->summary($user['id']) : null,
            'theme' => $this->theme(),
            'currentPath' => (string) ($_SERVER['REQUEST_URI'] ?? '/'),
            'appUrl' => $this->appUrl(),
            'asset' => static function (string $path): string {
                $file = dirname(__DIR__, 2) . '/public' . $path;

                // Wersja z czasu modyfikacji pliku: przeglądarka pobiera CSS i JS ponownie po każdej zmianie.
                return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
            },
        ];

        extract($variables, EXTR_SKIP);

        ob_start();
        include __DIR__ . '/../../public/views/' . $template . '.html.php';
        $content = ob_get_clean();

        // Widok wybiera układ zmienną `$layout` (public/views/layouts/<nazwa>.html.php). Bufor: błąd w układzie nie wyśle połowy strony.
        ob_start();
        include __DIR__ . '/../../public/views/layouts/' . $layout . '.html.php';
        ob_end_flush();
    }

    /**
     * Strona 503 (baza danych nie odpowiada) albo 500 (nieobsłużony błąd). Nie odpytuje bazy (gość, bez powiadomień),
     * bo to ona może być przyczyną.
     */
    public function serverError(int $status): void
    {
        http_response_code($status);
        if ($status === 503) {
            header('Retry-After: 30');
        }
        $this->render('not-found', [
            'pageTitle' => $this->t('errors.' . $status . '.pageTitle'),
            'currentUser' => null,
            'errorCode' => $status,
            'errorTitle' => $this->t('errors.' . $status . '.title'),
            'errorMessage' => $this->t('errors.' . $status . '.message'),
        ]);
    }

    /**
     * Tekst w widokach: `$e(wartość)` escapuje do HTML, `$t(klucz, parametry)` zwraca tekst już escapowany do HTML (bezpieczny w treści
     * i atrybutach), `$translator` daje surowy tekst (`t()`), HTML ze wstawkami (`html()`) i gałęzie dla JS (`group()`),
     * a `$lang` to kod języka (`pl`|`en`) dla `<html lang>` i przełącznika.
     *
     * @return array<string, mixed>
     */
    private function textVariables(): array
    {
        $translator = $this->translator();

        return [
            'translator' => $translator,
            'lang' => $translator->language(),
            'e' => static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'),
            't' => static fn (string $key, array $params = []): string => htmlspecialchars($translator->t($key, $params), ENT_QUOTES, 'UTF-8'),
        ];
    }
}
