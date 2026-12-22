<?php
$layout = 'app';
$mainClass = 'dash';
$pageStyles = ['dashboard'];
$pageScripts = ['collection'];

/**
 * @var list<array<string, mixed>> $trees          drzewka po filtrach
 * @var int $treeCount                              wszystkie drzewka
 * @var array<string, int> $counts                  liczniki zakładek filtrów
 * @var list<array<string, mixed>> $dueTrees        drzewka z zabiegiem do wykonania, od najpilniejszego
 * @var array<string, mixed>|null $restTree         drzewko na zdjęciu, gdy nic nie czeka na zabieg
 * @var int $doneToday                              drzewka z zabiegiem zapisanym dzisiaj
 * @var list<array<string, mixed>> $upcoming        najbliższe zabiegi z harmonogramu
 * @var array<string, mixed> $sekki                 bieżąca pora roku (24 sekki)
 * @var array{category: string, status: string, q: string} $criteria
 * @var list<array<string, mixed>> $journal
 * @var int $tasksToday                             otwarte zadania harmonogramu na dziś
 */
use App\Service\ScheduleService;
use App\Support\PolishDate;

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$alertStatuses = ['attention', 'critical'];

$journalWhen = static function (int $timestamp) use ($translator): string {
    $moment = PolishDate::now()->setTimestamp($timestamp);
    $isToday = $moment->format('Y-m-d') === PolishDate::today()->format('Y-m-d');

    return $translator->t('collection.index.when', ['day' => $isToday ? $translator->t('collection.index.today') : PolishDate::dayMonth($moment), 'time' => $moment->format('H:i')]);
};

$waterDue = count(array_filter($dueTrees, static fn (array $t): bool => $t['actionType'] === 'water'));
$adjustDue = count($dueTrees) - $waterDue;

$activeFilter = $criteria['status'] === 'attention' ? 'attention' : ($criteria['category'] !== '' ? $criteria['category'] : 'all');
$hasFilters = $criteria['category'] !== '' || $criteria['status'] !== '';
$query = static fn (array $params): string => '/collection' . ($params === [] ? '' : '?' . http_build_query($params));
$keepQ = $criteria['q'] !== '' ? ['q' => $criteria['q']] : [];
$keepFilters = array_filter(['category' => $criteria['category'], 'status' => $criteria['status']]);
$filters = [
    'all' => ['label' => $t('collection.list.filters.all'), 'params' => []],
    'conifer' => ['label' => $t('collection.list.filters.conifer'), 'params' => ['category' => 'conifer']],
    'deciduous' => ['label' => $t('collection.list.filters.deciduous'), 'params' => ['category' => 'deciduous']],
    'attention' => ['label' => $t('collection.list.filters.attention'), 'params' => ['status' => 'attention']],
];
?>
<header class="dash-head">
    <h1 class="dash-head__title"><?= $t('collection.index.title') ?></h1>
    <p class="dash-head__summary" data-summary>
        <?= $t('collection.index.inCollection', ['trees' => $translator->t('collection.trees', ['count' => (int) $treeCount])]) ?>
        <?php if ($dueTrees === []): ?>
            <?= $t('collection.index.nothingDue') ?>
        <?php else: ?>
            <?= $t('collection.index.now', ['items' => implode(', ', array_filter([
                $waterDue > 0 ? $translator->t('collection.index.toWater', ['count' => $waterDue]) : '',
                $adjustDue > 0 ? $translator->t('collection.index.toAdjust', ['count' => $adjustDue]) : '',
            ]))]) ?>
        <?php endif; ?>
        <a href="/schedule"><?= $t('collection.index.tasksToday', ['count' => (int) $tasksToday]) ?></a>
    </p>
    <a href="/collection/new" class="btn btn--primary dash-head__add">
        <span class="ms" aria-hidden="true">add</span>
        <?= $t('collection.index.add') ?>
    </a>
</header>

<div class="dash-layout">
    <section class="dash-due" aria-labelledby="dash-due-title" data-due>
        <h2 class="dash-section-title" id="dash-due-title"><?= $t('collection.due.title') ?></h2>
        <?php if ($dueTrees === []): ?>
            <div class="dash-empty dash-empty--due">
                <?php if ($restTree !== null): ?>
                    <a class="dash-empty__media" href="/collection/<?= (int) $restTree['id'] ?>">
                        <img src="<?= $e($restTree['image']) ?>" alt="<?= $e($restTree['name'] . ', ' . $restTree['commonName']) ?>" width="640" height="480">
                    </a>
                <?php endif; ?>
                <div class="dash-empty__body">
                    <p class="dash-empty__title"><?= $t($doneToday > 0 ? 'collection.due.doneTitle' : 'collection.due.emptyTitle') ?></p>
                    <p><?= $t('collection.due.emptyText') ?></p>
                    <a href="/schedule" class="btn btn--tonal btn--sm"><?= $t('collection.due.openSchedule') ?></a>
                </div>
            </div>
        <?php else: ?>
            <ol class="dash-due__list">
                <?php foreach ($dueTrees as $index => $tree): ?>
                    <?php
                    $url = '/collection/' . (int) $tree['id'];
                    $isLead = $index === 0;
                    $isAlert = in_array($tree['status'], $alertStatuses, true);
                    $isWater = $tree['actionType'] === 'water';
                    $reason = $tree['alert']['title'] ?? ($tree['care']['title'] ?? '');
                    $detail = $tree['alert']['text'] ?? ($tree['care']['text'] ?? '');
                    ?>
                    <li class="dash-due__item<?= $isLead ? ' dash-due__item--lead' : '' ?><?= $isAlert ? ' is-alert' : '' ?>" data-tree="<?= (int) $tree['id'] ?>">
                        <a href="<?= $e($url) ?>" class="dash-due__media" tabindex="-1" aria-hidden="true" data-vt="tree-<?= (int) $tree['id'] ?>">
                            <img src="<?= $e($tree['image']) ?>" alt="" width="640" height="480">
                        </a>
                        <div class="dash-due__body">
                            <h3 class="dash-due__name">
                                <a href="<?= $e($url) ?>"><span class="term"><?= $e($tree['name']) ?> <span lang="ja"><?= $e($tree['kanji']) ?></span></span></a>
                            </h3>
                            <p class="dash-due__species"><?= $e($tree['commonName']) ?>, <i><?= $e($tree['species']) ?></i></p>
                            <p class="dash-due__reason"><?= $e($reason) ?></p>
                            <?php if ($isLead && $detail !== ''): ?>
                                <p class="dash-due__detail"><?= $e($detail) ?></p>
                            <?php endif; ?>
                            <?php if ($isWater): ?>
                                <p class="dash-due__facts"><?= $t('collection.due.facts', ['moisture' => (int) $tree['moisture'], 'label' => mb_strtolower((string) $tree['moistureLabel']), 'watered' => (string) $tree['lastWatering']]) ?></p>
                                <div class="progress progress--thin dash-due__meter" role="progressbar" aria-label="<?= $t('collection.due.meter', ['name' => (string) $tree['name']]) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $tree['moisture'] ?>">
                                    <span class="progress__bar <?= $isAlert ? 'progress__bar--terra' : 'progress__bar--green' ?>" style="--value: <?= (int) $tree['moisture'] ?>%"></span>
                                </div>
                            <?php elseif (isset($tree['care']['meta'])): ?>
                                <p class="dash-due__facts"><?= $e($tree['care']['meta']) ?></p>
                            <?php endif; ?>
                        </div>
                        <form class="dash-due__form" action="/collection/<?= (int) $tree['id'] ?>/care" method="POST" data-care-form>
                            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                            <input type="hidden" name="type" value="<?= $e($tree['actionType']) ?>">
                            <input type="hidden" name="_back" value="/collection">
                            <button type="submit" class="btn <?= $isLead && $isAlert ? 'btn--tertiary' : 'btn--tonal' ?> dash-due__btn">
                                <?= $e($tree['action']) ?><span class="visually-hidden">: <?= $e($tree['name']) ?></span>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="dash-trees" aria-labelledby="dash-trees-title">
        <div class="dash-trees__head">
            <h2 class="dash-section-title" id="dash-trees-title"><?= $t('collection.list.title') ?></h2>
            <form class="dash-search" action="/collection" method="GET" role="search">
                <label class="dash-search__label" for="dash-search"><?= $t('collection.list.searchLabel') ?></label>
                <div class="search dash-search__field">
                    <span class="ms" aria-hidden="true">search</span>
                    <input class="search__input" type="search" id="dash-search" name="q" value="<?= $e($criteria['q']) ?>" placeholder="<?= $t('collection.list.searchPlaceholder') ?>" autocomplete="off" data-search>
                </div>
                <?php foreach ($keepFilters as $name => $value): ?>
                    <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($value) ?>">
                <?php endforeach; ?>
                <button type="submit" class="btn btn--tonal dash-search__submit"><?= $t('collection.list.searchSubmit') ?></button>
            </form>
        </div>

        <div class="dash-collection" data-collection>
            <nav class="dash-filters" aria-label="<?= $t('collection.list.filtersLabel') ?>">
                <?php foreach ($filters as $key => $filter): ?>
                    <a href="<?= $e($query($keepQ + $filter['params'])) ?>" class="dash-filter<?= $activeFilter === $key ? ' is-active' : '' ?>" data-filter-link<?= $activeFilter === $key ? ' aria-current="page"' : '' ?>>
                        <?= $filter['label'] ?> <span class="dash-filter__count"><?= (int) $counts[$key] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ($criteria['q'] !== '' && $trees !== []): ?>
                <p class="dash-query" role="status">
                    <?= $t('collection.list.results', ['query' => $criteria['q'], 'trees' => $translator->t('collection.trees', ['count' => count($trees)])]) ?>
                    <a href="<?= $e($query($keepFilters)) ?>" data-filter-link><?= $t('collection.list.clearSearch') ?></a>
                </p>
            <?php endif; ?>

            <?php if ($trees === []): ?>
                <div class="dash-empty dash-empty--trees" role="status">
                    <?php if ($treeCount === 0): ?>
                        <p class="dash-empty__title"><?= $t('collection.list.emptyTitle') ?></p>
                        <p><?= $t('collection.list.emptyText') ?></p>
                        <div class="dash-empty__actions">
                            <a href="/collection/new" class="btn btn--primary btn--sm"><?= $t('collection.index.add') ?></a>
                        </div>
                    <?php elseif ($criteria['q'] !== ''): ?>
                        <p class="dash-empty__title"><?= $t($hasFilters ? 'collection.list.noMatchFiltered' : 'collection.list.noMatch', ['query' => $criteria['q']]) ?></p>
                        <p><?= $t('collection.list.noMatchText') ?></p>
                    <?php else: ?>
                        <p class="dash-empty__title"><?= $t('collection.list.emptyFilterTitle') ?></p>
                        <p><?= $t('collection.list.emptyFilterText') ?></p>
                    <?php endif; ?>
                    <?php if ($treeCount > 0): ?>
                        <div class="dash-empty__actions">
                            <?php if ($criteria['q'] !== '' && $hasFilters): ?>
                                <a href="<?= $e($query($keepFilters)) ?>" class="btn btn--tonal btn--sm" data-filter-link><?= $t('collection.list.clearSearch') ?></a>
                            <?php endif; ?>
                            <a href="/collection" class="btn btn--primary btn--sm" data-filter-link><?= $t('collection.list.showAll') ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <ul class="dash-list" data-trees>
                    <?php foreach ($trees as $tree): ?>
                        <?php
                        $url = '/collection/' . (int) $tree['id'];
                        $isAlert = in_array($tree['status'], $alertStatuses, true);
                        ?>
                        <li class="dash-row" data-tree="<?= (int) $tree['id'] ?>">
                            <a href="<?= $e($url) ?>" class="dash-row__thumb" tabindex="-1" aria-hidden="true" data-vt="tree-<?= (int) $tree['id'] ?>">
                                <img src="<?= $e($tree['image']) ?>" alt="" width="480" height="480" loading="lazy">
                            </a>
                            <div class="progress dash-row__meter" role="progressbar" aria-label="<?= $t('collection.due.meter', ['name' => (string) $tree['name']]) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $tree['moisture'] ?>">
                                <span class="progress__bar <?= $isAlert ? 'progress__bar--terra' : 'progress__bar--green' ?>" style="--value: <?= (int) $tree['moisture'] ?>%"></span>
                            </div>
                            <div class="dash-row__state">
                                <p class="dash-row__status<?= $isAlert ? ' is-alert' : '' ?>"><?= $e($tree['statusLabel']) ?></p>
                                <p class="dash-row__moisture"><?= $t('collection.list.moisture', ['moisture' => (int) $tree['moisture']]) ?></p>
                            </div>
                            <div class="dash-row__main">
                                <h3 class="dash-row__name">
                                    <a href="<?= $e($url) ?>"><span class="term"><?= $e($tree['name']) ?> <span lang="ja"><?= $e($tree['kanji']) ?></span></span></a>
                                </h3>
                                <p class="dash-row__species"><?= $e($tree['commonName']) ?>, <i><?= $e($tree['species']) ?></i></p>
                                <p class="dash-row__meta"><?= $t('collection.list.meta', ['age' => (string) $tree['ageLabel'], 'style' => (string) $tree['style'], 'description' => mb_strtolower((string) $tree['styleDescription']), 'pot' => (string) $tree['pot']]) ?></p>
                                <p class="dash-row__water"><?= $t('collection.list.watered', ['watered' => (string) $tree['lastWatering']]) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="dash-panel dash-calendar" aria-labelledby="dash-calendar-title">
        <?php include __DIR__ . '/partials/season-arc.html.php'; ?>
        <h2 class="dash-panel__title" id="dash-calendar-title"><?= $t('collection.side.upcomingTitle') ?></h2>
        <p class="dash-calendar__season">
            <?= $t('collection.side.season') ?> <span class="term"><?= $e($sekki['romaji']) ?> <span lang="ja"><?= $e($sekki['kanji']) ?></span></span>
            <span class="dash-calendar__season-name">(<?= $e($sekki['name']) ?>)</span>
        </p>
        <p class="dash-calendar__blurb"><?= $e($sekki['blurb']) ?></p>
        <?php if ($upcoming === []): ?>
            <p class="dash-empty dash-empty--inline"><?= $t('collection.side.noUpcoming') ?></p>
        <?php else: ?>
            <ol class="dash-timeline">
                <?php foreach ($upcoming as $event): ?>
                    <li class="dash-timeline__item">
                        <?php if ($event['image'] !== null): ?>
                            <img class="event-thumb" src="<?= $e($event['image']) ?>" alt="" width="56" height="56" loading="lazy">
                        <?php else: ?>
                            <span class="event-thumb event-thumb--icon" aria-hidden="true"><span class="ms"><?= $e(ScheduleService::TYPE_ICONS[$event['type']]) ?></span></span>
                        <?php endif; ?>
                        <div>
                            <a class="dash-timeline__title" href="/schedule?date=<?= $e($event['iso']) ?>"><?= $e($event['title']) ?></a>
                            <p class="dash-timeline__date"><?= $e($event['date']) ?>, <?= $e($event['in']) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <a href="/schedule" class="btn btn--tonal btn--sm btn--block"><?= $t('collection.due.openSchedule') ?></a>
    </section>

    <section class="dash-panel dash-journal" aria-labelledby="dash-journal-title">
        <h2 class="dash-panel__title" id="dash-journal-title"><?= $t('collection.side.journalTitle') ?></h2>
        <form action="/journal" method="POST" data-journal-form>
            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
            <input type="hidden" name="_back" value="/collection">
            <label class="dash-journal__label" for="dash-journal-entry"><?= $t('collection.side.newEntry') ?></label>
            <textarea class="textarea dash-journal__input" id="dash-journal-entry" name="text" rows="3" maxlength="500" minlength="3" required placeholder="<?= $t('collection.side.journalPlaceholder') ?>"></textarea>
            <div class="dash-journal__tools">
                <span class="dash-journal__status">
                    <span data-journal-counter>0 / 500</span>
                    <span class="dash-journal__draft" data-autosave aria-live="polite"></span>
                </span>
                <button type="submit" class="btn btn--primary btn--sm"><?= $t('collection.side.saveEntry') ?></button>
            </div>
        </form>
        <div class="dash-journal__list" data-journal-list>
            <?php foreach ($journal as $entry): ?>
                <article class="dash-journal__entry">
                    <p class="dash-journal__entry-time"><?= $e($journalWhen((int) $entry['at'])) ?></p>
                    <p class="dash-journal__entry-text"><?= $e($entry['text']) ?></p>
                </article>
            <?php endforeach; ?>
            <p class="dash-empty dash-empty--inline" data-journal-empty<?= $journal === [] ? '' : ' hidden' ?>><?= $t('collection.side.journalEmpty') ?></p>
        </div>
    </section>
</div>
