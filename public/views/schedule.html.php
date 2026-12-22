<?php
$layout = 'app';
$mainClass = 'schedule';
$pageStyles = ['schedule'];
$pageScripts = ['form-validation', 'schedule'];

/**
 * @var DateTimeImmutable $selected
 * @var DateTimeImmutable $today
 * @var bool $isToday
 * @var array<string, mixed> $week
 * @var list<array<string, mixed>> $tasks
 * @var int $urgentCount
 * @var string $summary
 * @var array<string, mixed> $sekki
 * @var array<string, mixed> $window
 * @var list<array<string, mixed>> $upcoming
 * @var array<string, string> $tip
 * @var array<string, string> $legend
 */
use App\Service\ScheduleService;
use App\Support\PolishDate;

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$typeIcons = ScheduleService::TYPE_ICONS;
$doneCount = count(array_filter($tasks, static fn (array $task): bool => $task['done']));
$taskCount = count($tasks);
$selectedIso = $selected->format('Y-m-d');
$self = '/schedule?date=' . $selectedIso;
?>
<header class="schedule-head">
    <h1 class="schedule-head__title"><?= $t('schedule.title') ?></h1>
    <div class="schedule-season">
        <div class="schedule-season__info">
            <p class="schedule-season__name">
                <span class="term schedule-season__term"><?= $e($sekki['romaji']) ?> <span lang="ja"><?= $e($sekki['kanji']) ?></span></span>
                <span class="schedule-season__pl"><?= $e($sekki['name']) ?></span>
            </p>
            <p class="schedule-season__text"><?= $e($sekki['blurb']) ?></p>
            <p class="schedule-season__meta"><?= $t('schedule.season.meta', ['number' => (int) $sekki['number'], 'day' => (int) $sekki['dayNumber'], 'length' => (int) $sekki['length'], 'next' => $sekki['next']]) ?></p>
        </div>
        <?php include __DIR__ . '/partials/season-arc.html.php'; ?>
    </div>
</header>

<div class="schedule-layout">
    <div class="schedule-main">

        <section class="schedule-week" aria-labelledby="schedule-week-title" data-week>
            <header class="schedule-week__head">
                <h2 class="schedule-week__title" id="schedule-week-title">
                    <?= $t('schedule.week.title', ['number' => (int) $week['number']]) ?>
                    <span class="schedule-week__range"><?= $e($week['range']) ?></span>
                </h2>
                <div class="schedule-week__nav">
                    <a class="schedule-week__today" href="/schedule" data-week-nav="today"<?= $isToday ? ' hidden' : '' ?>><?= $t('schedule.week.today') ?></a>
                    <a class="schedule-week__arrow" href="/schedule?date=<?= $e($week['prev']) ?>" data-week-nav="prev" aria-label="<?= $t('schedule.week.prev') ?>" rel="prev">
                        <span class="ms" aria-hidden="true">chevron_left</span>
                    </a>
                    <a class="schedule-week__arrow" href="/schedule?date=<?= $e($week['next']) ?>" data-week-nav="next" aria-label="<?= $t('schedule.week.next') ?>" rel="next">
                        <span class="ms" aria-hidden="true">chevron_right</span>
                    </a>
                </div>
            </header>

            <ol class="schedule-days" data-week-days>
                <?php foreach ($week['days'] as $day): ?>
                    <?php
                    $dayTotal = (int) $day['total'];
                    $dayOpen = (int) $day['open'];
                    $dayLabel = $translator->t('schedule.js.day.label', [
                        'name' => $day['name'],
                        'day' => (int) $day['day'],
                        'today' => $day['isToday'] ? $translator->t('schedule.js.day.today') : '',
                        'tasks' => $dayTotal === 0 ? $translator->t('schedule.js.day.none') : $translator->t('schedule.js.day.tasks', ['count' => $dayTotal, 'open' => $dayOpen]),
                    ]);
                    ?>
                    <li>
                        <a class="schedule-day<?= $day['isSelected'] ? ' is-active' : '' ?><?= $day['isToday'] ? ' is-today' : '' ?>" href="/schedule?date=<?= $e($day['date']) ?>" data-day="<?= $e($day['date']) ?>"<?= $day['isSelected'] ? ' aria-current="date"' : '' ?>>
                            <span class="visually-hidden" data-day-name><?= $e($dayLabel) ?></span>
                            <span class="schedule-day__label" aria-hidden="true"><?= $e(mb_convert_case((string) $day['label'], MB_CASE_TITLE, 'UTF-8')) ?></span>
                            <span class="schedule-day__date" aria-hidden="true"><?= (int) $day['day'] ?></span>
                            <span class="schedule-day__count" aria-hidden="true" data-day-count><?php if ($dayTotal > 0 && $dayOpen === 0): ?><span class="ms">done_all</span><?php elseif ($dayOpen > 0): ?><?= $dayOpen ?><?php endif; ?></span>
                            <span class="schedule-day__types" aria-hidden="true" data-day-types><?php foreach ($day['types'] as $type): ?><span class="ms schedule-type schedule-type--<?= $e($type) ?>"><?= $e($typeIcons[$type]) ?></span><?php endforeach; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="schedule-week__foot">
                <ul class="schedule-legend">
                    <?php foreach ($legend as $type => $label): ?>
                        <li><span class="ms schedule-type schedule-type--<?= $e($type) ?>" aria-hidden="true"><?= $e($typeIcons[$type]) ?></span> <?= $e($label) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="schedule-week__hint"><?= $t('schedule.week.hint') ?></p>
            </div>
        </section>

        <section class="schedule-today" aria-labelledby="schedule-today-title" data-day-panel>
            <header class="schedule-section-head">
                <div>
                    <h2 class="schedule-section-head__title" id="schedule-today-title"><?= $isToday ? $t('schedule.day.tasks_today') : $t('schedule.day.tasks_on', ['day' => $lang === 'pl' ? mb_strtolower(PolishDate::dayName($selected)) : PolishDate::dayName($selected)]) ?></h2>
                    <p class="schedule-today__date" data-day-summary><?= $e($summary) ?></p>
                </div>
                <p class="schedule-today__urgent" data-urgent<?= $urgentCount > 0 ? '' : ' hidden' ?>><?= $t('schedule.day.urgent_count', ['count' => $urgentCount]) ?></p>
            </header>
            <div class="schedule-progress" data-day-progress<?= $taskCount === 0 ? ' hidden' : '' ?>>
                <div class="progress progress--thin" role="progressbar" aria-label="<?= $t('schedule.day.progress_label') ?>" aria-valuemin="0" aria-valuemax="<?= $taskCount ?>" aria-valuenow="<?= $doneCount ?>">
                    <span class="progress__bar progress__bar--green" style="--value: <?= $taskCount === 0 ? 0 : round($doneCount / $taskCount * 100) ?>%"></span>
                </div>
                <span class="schedule-progress__text"><?= $t('schedule.js.progress', ['done' => $doneCount, 'total' => $taskCount]) ?></span>
            </div>

            <?php if ($tasks === []): ?>
                <div class="schedule-empty">
                    <p><?= $t('schedule.day.empty') ?></p>
                    <a class="schedule-empty__action" href="#add-title" data-open-add><?= $t('schedule.day.add_custom') ?></a>
                </div>
            <?php endif; ?>

            <ul class="schedule-tasks" data-tasks>
                <?php foreach ($tasks as $task): ?>
                    <li class="schedule-task<?= $task['done'] ? ' is-done' : '' ?><?= !empty($task['custom']) ? ' is-custom' : '' ?>" data-task>
                        <form class="schedule-task__form" action="/schedule/tasks/done" method="POST" data-task-form>
                            <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                            <input type="hidden" name="id" value="<?= $e($task['id']) ?>">
                            <input type="hidden" name="date" value="<?= $e($task['date']) ?>">
                            <input type="hidden" name="_back" value="<?= $e($self) ?>">
                            <input type="hidden" name="done" value="0">
                            <label class="schedule-task__hit">
                                <input class="schedule-task__check" type="checkbox" name="done" value="1" aria-label="<?= $t('schedule.task.mark_done', ['title' => $task['title']]) ?>"<?= $task['done'] ? ' checked' : '' ?>>
                            </label>
                            <?php if ($task['image'] !== null): ?>
                                <a class="schedule-task__media" href="/collection/<?= (int) $task['treeId'] ?>" tabindex="-1" aria-hidden="true"><img src="<?= $e($task['image']) ?>" alt="" width="120" height="120" loading="lazy"></a>
                            <?php else: ?>
                                <span class="schedule-task__media schedule-task__media--icon" aria-hidden="true"><span class="ms"><?= $e($typeIcons[$task['type']]) ?></span></span>
                            <?php endif; ?>
                            <div class="schedule-task__body">
                                <p class="schedule-task__when">
                                    <span class="ms schedule-type schedule-type--<?= $e($task['type']) ?>" aria-hidden="true"><?= $e($typeIcons[$task['type']]) ?></span>
                                    <span><?= $t('schedule.task.when', ['type' => $legend[$task['type']], 'time' => $task['time']]) ?></span>
                                    <?php if ($task['urgent']): ?>
                                        <strong class="schedule-task__urgent"><?= $t('schedule.task.urgent') ?></strong>
                                    <?php endif; ?>
                                </p>
                                <h3 class="schedule-task__title">
                                    <?php if ($task['treeId'] !== null): ?>
                                        <a href="/collection/<?= (int) $task['treeId'] ?>"><?= $e($task['title']) ?></a>
                                    <?php else: ?>
                                        <span><?= $e($task['title']) ?></span>
                                    <?php endif; ?>
                                </h3>
                                <?php if ($task['text'] !== ''): ?>
                                    <p class="schedule-task__text"><?= $e($task['text']) ?></p>
                                <?php endif; ?>
                                <p class="schedule-task__meta">
                                    <span><?= $e($task['meta']) ?></span>
                                    <?php if ($task['note'] !== ''): ?>
                                        <span class="schedule-task__note"><?= $e($task['note']) ?>
                                            <?php if ($task['type'] === ScheduleService::TYPE_WATER && $task['moisture'] !== null): ?>
                                                <span class="progress progress--thin schedule-task__meter" aria-hidden="true"><span class="progress__bar <?= $task['thirsty'] ? 'progress__bar--terra' : 'progress__bar--green' ?>" style="--value: <?= (int) $task['moisture'] ?>%"></span></span>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <button type="submit" class="schedule-task__save"><?= $t('schedule.task.save') ?></button>
                        </form>
                        <?php if (!empty($task['custom'])): ?>
                            <form class="schedule-task__remove" action="/schedule/tasks/delete" method="POST" data-task-delete>
                                <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                                <input type="hidden" name="task" value="<?= $e(substr((string) $task['key'], 7)) ?>">
                                <input type="hidden" name="date" value="<?= $e($task['date']) ?>">
                                <input type="hidden" name="_back" value="<?= $e($self) ?>">
                                <button type="submit" class="schedule-task__delete" aria-label="<?= $t('schedule.task.delete_label', ['title' => $task['title']]) ?>" title="<?= $t('schedule.task.delete') ?>">
                                    <span class="ms" aria-hidden="true">delete</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <details class="schedule-add" data-add>
            <summary class="schedule-add__toggle">
                <span class="ms" aria-hidden="true">add</span>
                <?= $t('schedule.add.toggle') ?>
            </summary>
            <form class="schedule-add__form" action="/schedule/tasks" method="POST" data-add-form data-validate data-error-class="schedule-add__error">
                <?php include __DIR__ . '/partials/csrf.html.php'; ?>
                <input type="hidden" name="date" value="<?= $e($selectedIso) ?>">
                <input type="hidden" name="_back" value="<?= $e($self) ?>">
                <div class="schedule-add__summary" role="alert" tabindex="-1" data-error-summary data-lead="<?= $t('schedule.add.lead') ?>" hidden>
                    <p class="schedule-add__summary-title" data-summary-title></p>
                    <ul class="schedule-add__summary-list" data-summary-list></ul>
                </div>
                <p class="schedule-add__hint"><?= $translator->html('schedule.add.day', ['date' => '<strong>' . $e(PolishDate::full($selected)) . '</strong>']) ?></p>
                <div class="field">
                    <label class="field__label" for="add-title"><?= $t('schedule.add.title_label') ?></label>
                    <input class="input" id="add-title" name="title" type="text" maxlength="80" minlength="3" placeholder="<?= $t('schedule.add.title_placeholder') ?>" required data-msg="<?= $t('schedule.messages.title_length') ?>">
                </div>
                <div class="schedule-add__row">
                    <div class="field">
                        <label class="field__label" for="add-type"><?= $t('schedule.add.type_label') ?></label>
                        <select class="select" id="add-type" name="type">
                            <?php foreach ($legend as $type => $label): ?>
                                <option value="<?= $e($type) ?>"<?= $type === 'care' ? ' selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="field__label" for="add-time"><?= $t('schedule.add.time_label') ?></label>
                        <input class="input" id="add-time" name="time" type="time" data-label="<?= $t('schedule.add.time_field') ?>" data-msg-bad="<?= $t('schedule.add.time_bad') ?>">
                    </div>
                </div>
                <div class="field">
                    <label class="field__label" for="add-note"><?= $t('schedule.add.note_label') ?></label>
                    <textarea class="textarea" id="add-note" name="note" rows="2" maxlength="240" placeholder="<?= $t('schedule.add.note_placeholder') ?>" data-label="<?= $t('schedule.add.note_field') ?>" data-msg="<?= $t('schedule.messages.note_type') ?>"></textarea>
                </div>
                <button type="submit" class="btn btn--primary btn--block"><?= $t('schedule.add.submit') ?></button>
            </form>
        </details>
    </div>

    <div class="schedule-side">
        <section class="schedule-window" aria-labelledby="schedule-window-title">
            <p class="schedule-window__kicker"><?= $t($window['state'] === 'open' ? 'schedule.window.open' : 'schedule.window.soon') ?></p>
            <h2 class="schedule-window__title" id="schedule-window-title"><?= $e($window['title']) ?></h2>
            <p class="schedule-window__days">
                <span class="schedule-window__count"><?= (int) $window['days'] ?></span>
                <?= $t($window['state'] === 'open' ? 'schedule.window.days_left' : 'schedule.window.days_to_open', ['count' => (int) $window['days']]) ?>
            </p>
            <p class="schedule-window__text"><?= $e($window['text']) ?></p>
            <p class="schedule-window__species"><?= $t('schedule.window.species', ['species' => $window['species']]) ?></p>
            <a class="schedule-window__link" href="/studio"><?= $t('schedule.window.link') ?></a>
        </section>

        <section class="schedule-upcoming" aria-labelledby="schedule-upcoming-title">
            <h2 class="schedule-section-head__title" id="schedule-upcoming-title"><?= $t('schedule.upcoming.title') ?></h2>
            <p class="schedule-upcoming__scope"><?= $t('schedule.upcoming.scope') ?></p>

            <?php if ($upcoming === []): ?>
                <div class="schedule-empty schedule-empty--compact">
                    <p><?= $t('schedule.upcoming.empty') ?></p>
                    <a class="schedule-empty__action" href="#add-title" data-open-add><?= $t('schedule.upcoming.plan') ?></a>
                </div>
            <?php endif; ?>

            <ol class="schedule-upcoming__list">
                <?php foreach ($upcoming as $event): ?>
                    <li>
                        <a class="schedule-event" href="/schedule?date=<?= $e($event['iso']) ?>" data-jump-date="<?= $e($event['iso']) ?>">
                            <?php if ($event['image'] !== null): ?>
                                <img class="event-thumb" src="<?= $e($event['image']) ?>" alt="" width="56" height="56" loading="lazy">
                            <?php else: ?>
                                <span class="event-thumb event-thumb--icon" aria-hidden="true"><span class="ms"><?= $e($typeIcons[$event['type']]) ?></span></span>
                            <?php endif; ?>
                            <span class="schedule-event__body">
                                <span class="schedule-event__title"><?= $e($event['title']) ?></span>
                                <span class="schedule-event__when"><?= $e($event['date']) ?>, <?= $e($event['in']) ?></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <aside class="schedule-rule" aria-labelledby="schedule-rule-title">
            <p class="schedule-rule__kicker"><?= $e($tip['eyebrow']) ?></p>
            <h2 class="schedule-rule__title" id="schedule-rule-title"><?= $e($tip['title']) ?></h2>
            <p class="schedule-rule__text"><?= $e($tip['text']) ?></p>
        </aside>
    </div>
</div>
