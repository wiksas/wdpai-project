<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\AdminRepository;
use App\Repository\UserStateRepository;

/**
 * Reguły zarządzania kontami przez administratora. Kto wywołuje (rola admin) sprawdza kontroler przez
 * requireAdmin(); tutaj pilnujemy, co wolno zrobić z konkretnym kontem:
 * administrator nie zmienia roli, nie blokuje i nie usuwa własnego konta, a ostatni aktywny administrator
 * zostaje (inaczej nikt nie mógłby już zarządzać kontami). Reguły zależne od stanu bazy działają wewnątrz
 * transakcji repozytorium, na zablokowanych wierszach, więc dwie równoczesne zmiany ich nie obejdą.
 */
final class UserAdministration
{
    public const ROLES = [User::ROLE_USER, User::ROLE_ADMIN];

    private const NOT_ADMIN = 'Twoje konto nie ma już roli administratora. Odśwież stronę.';

    public function __construct(
        private readonly AdminRepository $repository,
        private readonly MediaStorage $media,
        private readonly UserStateRepository $states,
    ) {
    }

    /**
     * @return array<string, mixed> konto po zmianie (wiersz `user_overview`)
     */
    public function changeRole(int $adminId, int $targetId, string $role): array
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new AdminActionException('Nieznana rola. Wybierz użytkownika albo administratora.', 422);
        }
        $this->notSelf($adminId, $targetId, 'Nie możesz zmienić roli własnego konta.');

        $this->repository->setRole($adminId, $targetId, $role, function (array $target, array $activeAdmins) use ($adminId, $role): void {
            $this->actorActive($adminId, $activeAdmins);
            if ($target['role'] === $role) {
                throw new AdminActionException('Konto ' . $target['login'] . ' ma już tę rolę.', 409);
            }
            if ($role === User::ROLE_USER) {
                $this->keepLastAdmin($target, $activeAdmins, 'Nie można odebrać roli ostatniemu aktywnemu administratorowi.');
            }
        });

        return $this->reload($targetId);
    }

    /**
     * @return array<string, mixed> konto po zmianie
     */
    public function setBlocked(int $adminId, int $targetId, bool $blocked): array
    {
        $this->notSelf($adminId, $targetId, 'Nie możesz zablokować własnego konta.');

        $this->repository->setBlocked($adminId, $targetId, $blocked, function (array $target, array $activeAdmins) use ($adminId, $blocked): void {
            $this->actorActive($adminId, $activeAdmins);
            if ($target['blocked'] === $blocked) {
                throw new AdminActionException('Konto ' . $target['login'] . ($blocked ? ' jest już zablokowane.' : ' nie jest zablokowane.'), 409);
            }
            if ($blocked) {
                $this->keepLastAdmin($target, $activeAdmins, 'Nie można zablokować ostatniego aktywnego administratora.');
            }
        });

        return $this->reload($targetId);
    }

    /**
     * Usuwa konto razem z danymi (kaskada w bazie), katalogiem zdjęć i starszymi plikami stanu.
     *
     * @return array<string, mixed> konto sprzed usunięcia (`login`, `role`, `blocked`)
     */
    public function delete(int $adminId, int $targetId): array
    {
        $this->notSelf($adminId, $targetId, 'Nie możesz usunąć własnego konta.');

        $target = $this->repository->delete($adminId, $targetId, function (array $target, array $activeAdmins) use ($adminId): void {
            $this->actorActive($adminId, $activeAdmins);
            $this->keepLastAdmin($target, $activeAdmins, 'Nie można usunąć ostatniego aktywnego administratora.');
        });

        // Pliki dopiero po zatwierdzonym usunięciu wiersza: odrzucona akcja ich nie rusza.
        $this->media->deleteUser($targetId);
        $this->states->deleteLegacy($targetId);

        return $target;
    }

    private function notSelf(int $adminId, int $targetId, string $message): void
    {
        if ($targetId === $adminId) {
            throw new AdminActionException($message, 409);
        }
    }

    /**
     * Administrator mógł stracić rolę albo zostać zablokowany przez innego chwilę przed tym żądaniem.
     *
     * @param list<int> $activeAdmins
     */
    private function actorActive(int $adminId, array $activeAdmins): void
    {
        if (!in_array($adminId, $activeAdmins, true)) {
            throw new AdminActionException(self::NOT_ADMIN, 403);
        }
    }

    /**
     * @param array<string, mixed> $target
     * @param list<int> $activeAdmins
     */
    private function keepLastAdmin(array $target, array $activeAdmins, string $message): void
    {
        $activeAdmin = $target['role'] === User::ROLE_ADMIN && !$target['blocked'];
        if ($activeAdmin && count($activeAdmins) <= 1) {
            throw new AdminActionException($message, 409);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function reload(int $targetId): array
    {
        return $this->repository->find($targetId)
            ?? throw new AdminActionException('Nie ma takiego konta. Mogło zostać usunięte.', 404);
    }
}
