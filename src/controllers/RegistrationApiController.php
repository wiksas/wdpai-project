<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\RegistrationRules;

/**
 * Sprawdzanie loginu i adresu e-mail na żywo w formularzu rejestracji (`fetch`), tymi samymi regułami co POST /register.
 */
class RegistrationApiController extends AppController
{
    /** Najwięcej sprawdzeń na sesję w oknie RATE_WINDOW sekund, żeby nie dało się masowo sprawdzać, które loginy i adresy mają konto. */
    private const RATE_LIMIT = 20;
    private const RATE_WINDOW = 60;
    private const RATE_KEY = 'register_check_rate';
    /** Dłuższa wartość i tak nie przejdzie reguł (login 30, e-mail 120 znaków); granica tylko odcina śmieci. */
    private const MAX_INPUT = 254;

    // Obsługa trasy: GET /api/register/check?login=&email= (gość lub zalogowany; co najmniej jeden parametr)
    public function check(): void
    {
        $this->throttle();

        $login = $this->input('login');
        $email = $this->input('email');
        if ($login === null && $email === null) {
            $this->json(['ok' => false, 'message' => $this->t('validation.check.missing')], 400);
        }

        $rules = new RegistrationRules($this->auth(), $this->translator());

        $this->json([
            'ok' => true,
            'login' => $login === null ? null : ['value' => $login] + $rules->checkLogin($login),
            'email' => $email === null ? null : ['value' => $email] + $rules->checkEmail($email),
        ]);
    }

    /**
     * Znormalizowana wartość parametru albo `null`, gdy go nie podano (lub jest pusty).
     */
    private function input(string $name): ?string
    {
        $value = $_GET[$name] ?? null;
        if ($value === null) {
            return null;
        }

        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > self::MAX_INPUT) {
            $this->json(['ok' => false, 'message' => $this->t('validation.check.invalid')], 400);
        }

        $value = RegistrationRules::normalize($value);

        return $value === '' ? null : $value;
    }

    /**
     * Licznik sprawdzeń w sesji (okno stałe od pierwszego sprawdzenia); po przekroczeniu 429 z `Retry-After`.
     */
    private function throttle(): void
    {
        $now = time();
        $rate = $this->session()->get(self::RATE_KEY);
        if (!is_array($rate) || !is_int($rate['start'] ?? null) || !is_int($rate['count'] ?? null) || $now - $rate['start'] >= self::RATE_WINDOW) {
            $rate = ['start' => $now, 'count' => 0];
        }

        if ($rate['count'] >= self::RATE_LIMIT) {
            header('Retry-After: ' . max(1, self::RATE_WINDOW - ($now - $rate['start'])));
            $this->json(['ok' => false, 'message' => $this->t('validation.check.tooMany')], 429);
        }

        $rate['count']++;
        $this->session()->set(self::RATE_KEY, $rate);
    }
}
