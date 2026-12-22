<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\AppController;
use App\Routing;
use App\Service\SecurityHeaders;
use App\Service\Translator;

$path = trim($_SERVER['REQUEST_URI'], '/');
$path = (string) parse_url($path, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Sesja logowania: własna nazwa ciasteczka, identyfikator tylko z ciasteczka (bez `?PHPSESSID=` w adresie),
// tryb ścisły (serwer nie przyjmie identyfikatora, którego sam nie wydał), ciasteczko niedostępne dla JS
// i niewysyłane w żądaniach między witrynami, a przez HTTPS tylko po szyfrowanym połączeniu.
// Czujniki (`api/sensor/…`) uwierzytelnia token urządzenia, a robots.txt i mapę witryny czytają roboty, więc nie zakładamy im sesji,
// które by tylko zalegały na dysku. Pozostałe adresy `api/…` woła przeglądarka i potrzebują sesji (logowanie, limit sprawdzeń).
if (!str_starts_with($path, 'api/sensor/') && !in_array($path, ['robots.txt', 'sitemap.xml'], true)) {
    $https = str_starts_with((string) getenv('APP_URL'), 'https://')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    // Pliki sesji żyją co najmniej tyle, ile limit bezczynności w AuthService (2 h); wygaśnięcie pilnuje AuthService.
    ini_set('session.gc_maxlifetime', '7200');
    session_name('KOMOREBI_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Content Security Policy z nonce dla stron HTML; JSON dla `fetch`, zdjęcia z /media i pliki dla robotów dostają politykę,
// która niczego nie wpuszcza. Gdy taki adres mimo to wyrenderuje stronę HTML (np. błąd), render() przełącza politykę na pełną.
if (str_starts_with($path, 'api/') || str_starts_with($path, 'media/') || in_array($path, ['robots.txt', 'sitemap.xml'], true)) {
    SecurityHeaders::sendMinimal();
} else {
    SecurityHeaders::send();
}

Routing::get('', 'DefaultController', 'index');

// Pliki dla wyszukiwarek i botów AI (adresy bezwzględne z APP_URL)
Routing::get('robots.txt', 'SeoController', 'robots');
Routing::get('sitemap.xml', 'SeoController', 'sitemap');

// Konto: logowanie, rejestracja, wylogowanie i potwierdzenie adresu e-mail
Routing::get('login', 'AuthController', 'login');
Routing::post('login', 'AuthController', 'authenticate');
Routing::get('register', 'AuthController', 'register');
Routing::post('register', 'AuthController', 'store');
Routing::post('logout', 'AuthController', 'logout');
Routing::get('verify-email', 'VerificationController', 'show');
Routing::post('verify-email/resend', 'VerificationController', 'resend');

Routing::get('profile', 'ProfileController', 'show');
Routing::get('profile/edit', 'ProfileController', 'edit');
Routing::post('profile/edit', 'ProfileController', 'update');
Routing::get('keepers', 'KeeperController', 'index');
Routing::get('keepers/{id}', 'KeeperController', 'show');
Routing::get('keepers/{id}/photo', 'KeeperController', 'photo');
Routing::get('keepers/{id}/trees/{tree}/photo', 'KeeperController', 'treePhoto');

Routing::get('collection', 'CollectionController', 'index');
Routing::get('collection/new', 'CollectionController', 'create');
Routing::post('collection', 'CollectionController', 'store');
Routing::get('collection/{id}', 'CollectionController', 'show');
Routing::get('collection/{id}/edit', 'CollectionController', 'edit');
Routing::post('collection/{id}/edit', 'CollectionController', 'update');
Routing::post('collection/{id}/care', 'CollectionController', 'care');
Routing::post('collection/{id}/delete', 'CollectionController', 'destroy');
Routing::post('collection/{id}/scan', 'CollectionController', 'scan');
Routing::post('collection/{id}/sensor', 'SensorController', 'issue');
Routing::post('collection/{id}/sensor/delete', 'SensorController', 'remove');
Routing::post('collection/{id}/sensor/calibrate', 'SensorController', 'calibrate');
Routing::post('api/sensor/readings', 'SensorController', 'ingest');
Routing::post('collection/{id}/photos', 'CollectionController', 'addPhoto');
Routing::post('collection/{id}/photos/delete', 'CollectionController', 'deletePhoto');
Routing::get('media/{name}', 'MediaController', 'show');
Routing::post('journal', 'CollectionController', 'journal');

Routing::get('studio', 'StudioController', 'index');
Routing::post('studio/trees/{id}/model', 'StudioController', 'save');
Routing::post('studio/trees/{id}/plan', 'StudioController', 'plan');
Routing::get('clinic', 'ClinicController', 'index');
Routing::post('clinic/analyze', 'ClinicController', 'analyze');
Routing::post('clinic/scans', 'ClinicController', 'scan');
Routing::get('clinic/scans/{id}', 'ClinicController', 'show');
Routing::post('clinic/scans/{id}/reassess', 'ClinicController', 'reassess');
Routing::post('clinic/scans/{id}/delete', 'ClinicController', 'delete');
Routing::post('clinic/ask', 'ClinicController', 'ask');
Routing::post('clinic/protocol', 'ClinicController', 'protocol');
Routing::get('schedule', 'ScheduleController', 'index');
Routing::post('schedule/tasks', 'ScheduleController', 'store');
Routing::post('schedule/tasks/done', 'ScheduleController', 'done');
Routing::post('schedule/tasks/delete', 'ScheduleController', 'delete');

Routing::get('notifications', 'NotificationController', 'index');
Routing::post('notifications/read', 'NotificationController', 'read');

Routing::post('theme', 'ThemeController', 'update');
Routing::post('lang', 'LanguageController', 'update');

// JSON dla `fetch`: wyszukiwarka okazów, podgląd okazu, sprawdzanie loginu i e-maila przy rejestracji
Routing::get('api/collection', 'CollectionApiController', 'index');
Routing::get('api/collection/{id}', 'CollectionApiController', 'show');
Routing::get('api/register/check', 'RegistrationApiController', 'check');

// Panel administratora (rola admin): konta, role, blokady i dziennik zmian
Routing::get('admin/users', 'AdminController', 'users');
Routing::post('admin/users/{id}/role', 'AdminController', 'role');
Routing::post('admin/users/{id}/block', 'AdminController', 'block');
Routing::post('admin/users/{id}/delete', 'AdminController', 'destroy');

try {
    Routing::run($path, $method);
} catch (PDOException $exception) {
    // Baza nie odpowiada (np. kontener `db` nie działa): czytelna strona 503 zamiast błędu PHP.
    error_log('KOMOREBI: baza danych niedostępna: ' . $exception->getMessage());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        http_response_code(503);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'message' => Translator::fromCookie($_COOKIE[Translator::COOKIE] ?? null)->t('app.errors.database')], JSON_UNESCAPED_UNICODE);
    } else {
        (new AppController())->databaseUnavailable();
    }
} catch (Throwable $exception) {
    // Nieobsłużony błąd: do logu trafia przyczyna, a przeglądarka (także `fetch`) dostaje czytelną odpowiedź.
    error_log('KOMOREBI: ' . $exception::class . ': ' . $exception->getMessage() . ' @ ' . $exception->getFile() . ':' . $exception->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'message' => Translator::fromCookie($_COOKIE[Translator::COOKIE] ?? null)->t('app.errors.server')], JSON_UNESCAPED_UNICODE);
    } else {
        (new AppController())->serverError();
    }
}
