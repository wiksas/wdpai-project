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
$roleOptions = [];
foreach (['all', 'user', 'admin'] as $roleOption) {
    $roleOptions[$roleOption] = $translator->t('admin.filter.roles.' . $roleOption);
}
$back = (string) ($currentPath ?? '/admin/users');
$adminCount = count(array_filter($accounts, static fn (array $account): bool => $account['role'] === 'admin'));
?>
<header class="admin-head">
    <p class="eyebrow"><?= $t('admin.eyebrow') ?></p>
    <h1 class="admin-head__title"><?= $t('admin.title') ?></h1>
    <p class="admin-head__lead"><?= $t('admin.lead') ?></p>
</header>

<form class="admin-filter" action="/admin/users" method="get" role="search" aria-label="<?= $t('admin.filter.label') ?>">
    <div class="field admin-filter__query">
        <label class="field__label" for="admin-q"><?= $t('admin.filter.query') ?></label>
        <input class="input" type="search" id="admin-q" name="q" value="<?= $e($query) ?>" maxlength="120" autocomplete="off" placeholder="<?= $t('admin.filter.placeholder') ?>">
    </div>
    <div class="field admin-filter__role">
        <label class="field__label" for="admin-role"><?= $t('admin.filter.role') ?></label>
        <select class="select" id="admin-role" name="role">
            <?php foreach ($roleOptions as $value => $label): ?>
                <option value="<?= $e($value) ?>"<?= $value === $roleFilter ? ' selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="admin-filter__actions">
        <button type="submit" class="btn btn--primary">
            <span class="ms" aria-hidden="true">search</span>
            <?= $t('admin.filter.submit') ?>
        </button>
        <?php if ($filtered): ?>
            <a class="btn btn--ghost" href="/admin/users"><?= $t('admin.filter.clear') ?></a>
        <?php endif; ?>
    </div>
</form>

<section class="admin-accounts" aria-labelledby="admin-accounts-title" data-admin-accounts>
    <h2 class="admin-section-title" id="admin-accounts-title" tabindex="-1">
        <?= $filtered ? $t('admin.list.results') : $t('admin.list.all') ?>
        <span class="admin-section-title__meta"><?= $t('admin.list.accounts', ['count' => count($accounts)]) ?>, <?= $t('admin.list.admins', ['count' => $adminCount]) ?></span>
    </h2>

    <?php if ($accounts === []): ?>
        <div class="admin-empty">
            <span class="ms" aria-hidden="true">person_search</span>
            <p>
                <?= $t('admin.list.emptyStart') ?><?= $query !== '' ? $t('admin.list.emptyQuery', ['query' => $query]) : '' ?><?= $roleFilter !== 'all' ? $t('admin.list.emptyRole', ['role' => $roleOptions[$roleFilter]]) : '' ?>.
                <?= $t('admin.list.emptyHint') ?>
            </p>
            <a class="btn btn--secondary" href="/admin/users"><?= $t('admin.filter.clear') ?></a>
        </div>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col"><?= $t('admin.table.account') ?></th>
                    <th scope="col"><?= $t('admin.table.role') ?></th>
                    <th scope="col"><?= $t('admin.table.status') ?></th>
                    <th scope="col"><?= $t('admin.table.trees') ?></th>
                    <th scope="col"><?= $t('admin.table.lastLogin') ?></th>
                    <th scope="col"><span class="visually-hidden"><?= $t('admin.table.actions') ?></span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($accounts as $account): ?>
                    <?php
                    $id = (int) $account['id'];
                    $url = '/admin/users/' . $id;
                    $self = (bool) $account['isSelf'];
                    $reasonId = 'admin-self-' . $id;
                    $loginHidden = '<span class="visually-hidden">' . $t('admin.table.accountHidden', ['login' => $account['login']]) . '</span>';
                    ?>
                    <tr class="admin-row<?= $self ? ' is-self' : '' ?>" data-admin-row="<?= $id ?>">
                        <th scope="row" class="admin-row__who">
                            <div class="admin-row__identity">
                                <span class="admin-row__login"><?= $e($account['login']) ?><?php if ($self): ?> <span class="admin-row__you"><?= $t('admin.table.you') ?></span><?php endif; ?></span>
                                <span class="admin-row__name"><?= $e($account['name']) ?></span>
                                <span class="admin-row__email"><?= $e($account['email']) ?></span>
                            </div>
                        </th>
                        <td data-label="<?= $t('admin.table.role') ?>"><span data-admin-role><?= $e($account['roleLabel']) ?></span></td>
                        <td data-label="<?= $t('admin.table.status') ?>"><span class="badge <?= $statusBadges[$account['status']] ?>" data-admin-status><?= $e($account['statusLabel']) ?></span></td>
                        <td data-label="<?= $t('admin.table.trees') ?>"><?= (int) $account['trees'] ?></td>
                        <td data-label="<?= $t('admin.table.lastLogin') ?>"><?= $e($account['lastLogin']) ?></td>
                        <td class="admin-row__actions">
                            <?php if ($self): ?>
                                <p class="admin-row__reason" id="<?= $e($reasonId) ?>"><?= $t('admin.table.selfReason') ?></p>
                                <div class="admin-row__buttons">
                                    <button type="button" class="btn btn--sm btn--tonal" disabled aria-describedby="<?= $e($reasonId) ?>"><?= $t('admin.table.changeRole') ?></button>
                                    <button type="button" class="btn btn--sm btn--tonal" disabled aria-describedby="<?= $e($reasonId) ?>"><?= $t('admin.table.block') ?></button>
                                    <button type="button" class="btn btn--sm btn--tonal" disabled aria-describedby="<?= $e($reasonId) ?>"><?= $t('admin.table.delete') ?></button>
                                </div>
                            <?php else: ?>
                                <div class="admin-row__buttons">
                                    <form action="<?= $e($url) ?>/role" method="post" data-admin-form="role">
                                        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                        <input type="hidden" name="_back" value="<?= $e($back) ?>">
                                        <input type="hidden" name="role" value="<?= $account['role'] === 'admin' ? 'user' : 'admin' ?>" data-admin-next-role>
                                        <button type="submit" class="btn btn--sm btn--tonal">
                                            <span data-admin-label><?= $account['role'] === 'admin' ? $t('admin.table.revokeAdmin') : $t('admin.table.grantAdmin') ?></span><?= $loginHidden ?>
                                        </button>
                                    </form>
                                    <form action="<?= $e($url) ?>/block" method="post" data-admin-form="block">
                                        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                        <input type="hidden" name="_back" value="<?= $e($back) ?>">
                                        <input type="hidden" name="blocked" value="<?= $account['blocked'] ? '0' : '1' ?>" data-admin-next-blocked>
                                        <button type="submit" class="btn btn--sm btn--tonal">
                                            <span data-admin-label><?= $account['blocked'] ? $t('admin.table.unblock') : $t('admin.table.block') ?></span><?= $loginHidden ?>
                                        </button>
                                    </form>
                                </div>
                                <details class="admin-delete">
                                    <summary><?= $t('admin.table.delete') ?><?= $loginHidden ?></summary>
                                    <p><?= strtr($e($translator->t('admin.table.deleteWarning', ['count' => (int) $account['trees']])), ['{login}' => '<strong>' . $e($account['login']) . '</strong>']) ?></p>
                                    <form action="<?= $e($url) ?>/delete" method="post" data-admin-form="delete">
                                        <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                        <input type="hidden" name="_back" value="<?= $e($back) ?>">
                                        <button type="submit" class="btn btn--sm btn--tonal admin-delete__button">
                                            <span class="ms" aria-hidden="true">delete</span>
                                            <?= $t('admin.table.deleteConfirm', ['login' => $account['login']]) ?>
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
        <?= $t('admin.log.title') ?>
        <span class="admin-section-title__meta"><?= $t('admin.log.meta') ?></span>
    </h2>
    <?php if ($actions === []): ?>
        <p class="admin-log__empty"><?= $t('admin.log.empty') ?></p>
    <?php else: ?>
        <ol class="admin-log__list">
            <?php foreach ($actions as $action): ?>
                <li class="admin-log__item admin-log__item--<?= $e($action['action']) ?>">
                    <time class="admin-log__time" datetime="<?= $e($action['datetime']) ?>"><?= $e($action['date']) ?></time>
                    <span class="admin-log__what">
                        <strong><?= $e($action['label']) ?></strong>: <?= $e($action['target']) ?><?= $action['detail'] !== '' ? ' (' . $e($action['detail']) . ')' : '' ?>
                    </span>
                    <span class="admin-log__who"><?= $t('admin.log.by', ['admin' => $action['admin']]) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
