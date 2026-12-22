<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\EmailVerification;
use App\Service\MailerException;

class VerificationController extends AppController
{
    /** Adres z ostatniej rejestracji w tej sesji (strona „Sprawdź skrzynkę” i domyślna wartość ponownej wysyłki). */
    public const PENDING_EMAIL = 'pending_verification_email';

    // Obsługa trasy: GET /verify-email (bez parametru: „Sprawdź skrzynkę”; ?token=…: link z e-maila)
    public function show(): void
    {
        $token = $_GET['token'] ?? null;

        if (is_string($token) && $token !== '') {
            $this->confirm($token);
            return;
        }

        $pending = $this->session()->get(self::PENDING_EMAIL);

        $this->renderPage(is_string($pending) ? 'sent' : 'resend', is_string($pending) ? $pending : '');
    }

    // Obsługa trasy: POST /verify-email/resend (pole `identifier`: login albo adres e-mail)
    public function resend(): void
    {
        $this->requireCsrf();

        $identifier = mb_substr(trim((string) ($_POST['identifier'] ?? '')), 0, 120);
        if ($identifier === '') {
            $this->flash('error', $this->t('verify.resendMissing'));
            $this->redirect('/verify-email');
        }

        try {
            $this->emailVerification()->resend($identifier);
        } catch (MailerException $exception) {
            error_log('KOMOREBI: nie wysłano e-maila weryfikacyjnego: ' . $exception->getMessage());
            $this->flash('error', $this->t('verify.resendFailed'));
            $this->redirect('/verify-email');
        }

        // Ta sama odpowiedź bez względu na to, czy konto istnieje: formularz nie zdradza, kto ma konto.
        // Dlatego nie przechodzimy do stanu „Sprawdź skrzynkę” (on zostaje tylko po własnej rejestracji w tej sesji).
        $this->flash('info', $this->t('verify.resendDone'));
        $this->redirect('/verify-email');
    }

    private function confirm(string $token): void
    {
        $result = $this->emailVerification()->verify($token);
        $user = $result['user'];

        $confirmed = $result['status'] === EmailVerification::STATUS_VERIFIED;
        if (($confirmed || $result['status'] === EmailVerification::STATUS_ALREADY) && $user !== null) {
            $this->session()->forget(self::PENDING_EMAIL);
            $this->flash($confirmed ? 'success' : 'info', $this->t($confirmed ? 'verify.confirmed' : 'verify.alreadyConfirmed'));
            $this->redirect('/login?login=' . rawurlencode($user->login));
        }

        if ($result['status'] === EmailVerification::STATUS_EXPIRED && $user !== null) {
            http_response_code(410);
            $this->renderPage('expired', $user->email);
            return;
        }

        http_response_code(404);
        $this->renderPage('invalid', '');
    }

    private function renderPage(string $state, string $email): void
    {
        $this->render('verify-email', [
            'pageTitle' => $this->t('verify.' . $state . '.title') . ' | KOMOREBI',
            'state' => $state,
            'email' => $email,
            // Podgląd skrzynki deweloperskiej (Mailpit); pusty poza środowiskiem Docker.
            'mailPreviewUrl' => (string) (getenv('MAIL_PREVIEW_URL') ?: ''),
        ]);
    }
}
