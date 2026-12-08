<?php
$layout = 'app';
$mainClass = 'admin';
$pageStyles = ['admin'];
$pageScripts = ['admin'];
$activeNav = 'admin';

/**
 * @var string $query
 * @var string $roleFilter all|user|admin
 * @var bool $filtered
 * @var list<array<string, mixed>> $accounts
 * @var list<array<string, mixed>> $actions
 */
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusBadges = ['active' => 'badge--green', 'unverified' => 'badge--neutral', 'blocked' => 'badge--terra'];
$roleOptions = ['all' => 'Wszystkie role', 'user' => 'Użytkownicy', 'admin' => 'Administratorzy'];
$back = (string) ($currentPath ?? '/admin/users');
$adminCount = count(array_filter($accounts, static fn (array $account): bool => $account['role'] === 'admin'));
?>
<header class="admin-head">
    <p class="eyebrow">Administracja</p>
    <h1 class="admin-head__title">Konta hodowców</h1>
    <p class="admin-head__lead">Znajdź konto, zmień jego rolę, zablokuj logowanie albo usuń je razem z drzewkami. Każda zmiana trafia do dziennika poniżej.</p>
</header>

<form class="admin-filter" action="/admin/users" method="get" role="search" aria-label="Szukaj kont">
    <div class="field admin-filter__query">
        <label class="field__label" for="admin-q">Login, imię albo e-mail</label>
        <input class="input" type="search" id="admin-q" name="q" value="<?= $e($query) ?>" maxlength="120" autocomplete="off" placeholder="np. hodowca">
    </div>
    <div class="field admin-filter__role">
        <label class="field__label" for="admin-role">Rola</label>
        <select class="select" id="admin-role" name="role">
            <?php foreach ($roleOptions as $value => $label): ?>
                <option value="<?= $e($value) ?>"<?= $value === $roleFilter ? ' selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="admin-filter__actions">
        <button type="submit" class="btn btn--primary">
            <span class="ms" aria-hidden="true">search</span>
            Szukaj
        </button>
        <?php if ($filtered): ?>
            <a class="btn btn--ghost" href="/admin/users">Wyczyść filtr</a>
        <?php endif; ?>
    </div>
</form>

<section class="admin-accounts" aria-labelledby="admin-accounts-title" data-admin-accounts>
    <h2 class="admin-section-title" id="admin-accounts-title" tabindex="-1">
        <?= $filtered ? 'Wyniki' : 'Wszystkie konta' ?>
        <span class="admin-section-title__meta"><?= count($accounts) ?> <?= \App\Support\PolishDate::plural(count($accounts), 'konto', 'konta', 'kont') ?>, w tym <?= $adminCount ?> <?= \App\Support\PolishDate::plural($adminCount, 'administrator', 'administratorzy', 'administratorów') ?></span>
    </h2>

    <?php if ($accounts === []): ?>
        <div class="admin-empty">
            <span class="ms" aria-hidden="true">person_search</span>
            <p>
                Żadne konto nie pasuje<?= $query !== '' ? ' do „' . $e($query) . '”' : '' ?><?= $roleFilter !== 'all' ? ' w filtrze „' . $e($roleOptions[$roleFilter]) . '”' : '' ?>.
                Sprawdź pisownię albo pokaż wszystkie konta.
            </p>
            <a class="btn btn--secondary" href="/admin/users">Wyczyść filtr</a>
        </div>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Konto</th>
                    <th scope="col">Rola</th>
                    <th scope="col">Stan</th>
                    <th scope="col">Drzewka</th>
                    <th scope="col">Ostatnie logowanie</th>
                    <th scope="col"><span class="visually-hidden">Akcje</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($accounts as $account): ?>
                    <?php
                    $id = (int) $account['id'];
                    $url = '/admin/users/' . $id;
                    $self = (bool) $account['isSelf'];
                    $reasonId = 'admin-self-' . $id;
                    $loginHidden = '<span class="visually-hidden"> konto ' . $e($account['login']) . '</span>';
                    ?>
                    <tr class="admin-row<?= $self ? ' is-self' : '' ?>" data-admin-row="<?= $id ?>">
                        <th scope="row" class="admin-row__who">
                            <div class="admin-row__identity">
                                <span class="admin-row__login"><?= $e($account['login']) ?><?php if ($self): ?> <span class="admin-row__you">(Ty)</span><?php endif; ?></span>
                                <span class="admin-row__name"><?= $e($account['name']) ?></span>
                                <span class="admin-row__email"><?= $e($account['email']) ?></span>
                            </div>
                        </th>
                        <td data-label="Rola"><span data-admin-role><?= $e($account['roleLabel']) ?></span></td>
                        <td data-label="Stan"><span class="badge <?= $statusBadges[$account['status']] ?>" data-admin-status><?= $e($account['statusLabel']) ?></span></td>
                        <td data-label="Drzewka"><?= (int) $account['trees'] ?></td>
                        <td data-label="Ostatnie logowanie"><?= $e($account['lastLogin']) ?></td>
                        <td class="admin-row__actions">
                            <?php if ($self): ?>
                                <p class="admin-row__reason" id="<?= $e($reasonId) ?>">To Twoje konto: rolę, blokadę i usunięcie może zmienić tylko inny administrator.</p>
                                <div class="admin-row__buttons">
                                    <button type="button" class="btn btn--sm btn--tonal" disabled aria-describedby="<?= $e($reasonId) ?>">Zmień rolę</button>
                                    <button type="button" class="btn btn--sm btn--tonal" disabled aria-describedby="<?= $e($reasonId) ?>">Zablokuj</button>
                                    <button type="button" class="btn btn--sm btn--tonal" disabled aria-describedby="<?= $e($reasonId) ?>">Usuń</button>
                                </div>
                            <?php else: ?>
                                <div class="admin-row__buttons">
                                    <form action="<?= $e($url) ?>/role" method="post" data-admin-form="role">
                                        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                        <input type="hidden" name="_back" value="<?= $e($back) ?>">
                                        <input type="hidden" name="role" value="<?= $account['role'] === 'admin' ? 'user' : 'admin' ?>" data-admin-next-role>
                                        <button type="submit" class="btn btn--sm btn--tonal">
                                            <span data-admin-label><?= $account['role'] === 'admin' ? 'Odbierz rolę administratora' : 'Nadaj rolę administratora' ?></span><?= $loginHidden ?>
                                        </button>
                                    </form>
                                    <form action="<?= $e($url) ?>/block" method="post" data-admin-form="block">
                                        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                        <input type="hidden" name="_back" value="<?= $e($back) ?>">
                                        <input type="hidden" name="blocked" value="<?= $account['blocked'] ? '0' : '1' ?>" data-admin-next-blocked>
                                        <button type="submit" class="btn btn--sm btn--tonal">
                                            <span data-admin-label><?= $account['blocked'] ? 'Odblokuj' : 'Zablokuj' ?></span><?= $loginHidden ?>
                                        </button>
                                    </form>
                                </div>
                                <details class="admin-delete">
                                    <summary>Usuń<?= $loginHidden ?></summary>
                                    <p>
                                        Konto <strong><?= $e($account['login']) ?></strong> zniknie razem z <?= (int) $account['trees'] ?> <?= \App\Support\PolishDate::plural((int) $account['trees'], 'drzewkiem', 'drzewkami', 'drzewkami') ?>,
                                        czujnikami, zdjęciami i harmonogramem. Tej zmiany nie da się cofnąć.
                                    </p>
                                    <form action="<?= $e($url) ?>/delete" method="post" data-admin-form="delete">
                                        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                        <input type="hidden" name="_back" value="<?= $e($back) ?>">
                                        <button type="submit" class="btn btn--sm btn--tonal admin-delete__button">
                                            <span class="ms" aria-hidden="true">delete</span>
                                            Tak, usuń <?= $e($account['login']) ?>
                                        </button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="admin-log" aria-labelledby="admin-log-title" data-admin-log>
    <h2 class="admin-section-title" id="admin-log-title">
        Dziennik zmian
        <span class="admin-section-title__meta">ostatnie 20 akcji administratorów</span>
    </h2>
    <?php if ($actions === []): ?>
        <p class="admin-log__empty">Brak zmian w kontach. Każda zmiana roli, blokada i usunięcie konta pojawi się tutaj z datą i nazwą administratora.</p>
    <?php else: ?>
        <ol class="admin-log__list">
            <?php foreach ($actions as $action): ?>
                <li class="admin-log__item admin-log__item--<?= $e($action['action']) ?>">
                    <time class="admin-log__time" datetime="<?= $e($action['datetime']) ?>"><?= $e($action['date']) ?></time>
                    <span class="admin-log__what">
                        <strong><?= $e($action['label']) ?></strong>: <?= $e($action['target']) ?><?= $action['detail'] !== '' ? ' (' . $e($action['detail']) . ')' : '' ?>
                    </span>
                    <span class="admin-log__who">administrator: <?= $e($action['admin']) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
