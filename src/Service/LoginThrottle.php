<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\LoginAttemptRepository;

/**
 * Ograniczenie zgadywania haseł: po 5 nieudanych próbach dla jednego loginu (albo e-maila) w ciągu 15 minut
 * logowanie odpowiada 429, aż najstarsza z tych prób wyjdzie z okna. Limit na adres IP (100 prób) to tylko
 * zgrubna ochrona przed zalewem zapytań: za Docker Desktop lub proxy wszyscy klienci mogą mieć ten sam adres,
 * więc niski limit na IP zablokowałby logowanie wszystkim.
 *
 * Liczą się tylko złe hasła i nieistniejące konta (AuthService::LOGIN_INVALID), więc blokada wygląda tak samo
 * dla istniejących i nieistniejących loginów. Poprawne logowanie czyści licznik tego loginu. Login i e-mail
 * jednego konta mają osobne liczniki (najwyżej 10 prób na konto w oknie). Sprawdzenie i zapis nie są atomowe:
 * równoległe żądania mogą przekroczyć limit o liczbę procesów PHP-FPM, co przyjmujemy.
 */
final class LoginThrottle
{
    public const MAX_PER_LOGIN = 5;
    public const MAX_PER_IP = 100;
    public const WINDOW = 15 * 60;

    /** Próby starsze niż doba są zbędne; co ~100. zapis usuwa je przy okazji (docelowo zadanie CRON). */
    private const RETENTION = 24 * 60 * 60;
    private const PURGE_CHANCE = 100;

    private const LOGIN_MAX_LENGTH = 120;

    public function __construct(private readonly LoginAttemptRepository $attempts)
    {
    }

    /**
     * Adres z REMOTE_ADDR przekazany przez nginx (`fastcgi_params`). To adres połączenia z nginx, nie zawsze klienta:
     * w Docker Desktop jest to brama sieci kontenerów. Prawdziwy adres wymaga hosta Linux bez userland-proxy albo
     * modułu realip w nginx za zaufanym proxy (`set_real_ip_from`). X-Forwarded-For nie czytamy: ustawia go klient.
     */
    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }

    /**
     * Ile sekund klient musi odczekać (null: może próbować). Sprawdza limit na login i na IP, zwraca dłuższy czas.
     */
    public function check(string $login, string $ip): ?int
    {
        $wait = max(
            $this->waitFor($this->attempts->ageOfNthLatestForLogin(self::normalize($login), self::MAX_PER_LOGIN, self::WINDOW)),
            $this->waitFor($this->attempts->ageOfNthLatestForIp($ip, self::MAX_PER_IP, self::WINDOW)),
        );

        return $wait > 0 ? $wait : null;
    }

    public function recordFailure(string $login, string $ip): void
    {
        $this->attempts->record(self::normalize($login), $ip);

        if (random_int(1, self::PURGE_CHANCE) === 1) {
            $this->attempts->purgeOlderThan(self::RETENTION);
        }
    }

    public function clear(string $login): void
    {
        $this->attempts->deleteForLogin(self::normalize($login));
    }

    /** Login lub e-mail tak, jak wpisany, bez wielkości liter; przycięty do długości kolumny. */
    private static function normalize(string $login): string
    {
        return mb_substr(mb_strtolower(trim($login)), 0, self::LOGIN_MAX_LENGTH);
    }

    private function waitFor(?int $age): int
    {
        return $age === null ? 0 : max(1, self::WINDOW - $age);
    }
}
