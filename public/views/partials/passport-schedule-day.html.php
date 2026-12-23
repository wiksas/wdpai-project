<?php
/**
 * Jeden dzień harmonogramu okazu z zadaniami do odhaczenia.
 * Wymaga: $day (element `ScheduleService::forTree()`), $typeIcons, $treeUrl, $t, $e.
 */
?>
<div class="passport-schedule__day">
    <h3 class="passport-schedule__date<?= $day['isToday'] ? ' is-today' : '' ?>">
        <a href="/schedule?date=<?= $e($day['date']) ?>"><?= $e($day['label']) ?></a>
    </h3>
    <ul class="passport-schedule__tasks">
        <?php foreach ($day['tasks'] as $task): ?>
            <li class="passport-schedule__task<?= $task['done'] ? ' is-done' : '' ?>" data-task-id="<?= $e($task['id']) ?>">
                <form action="/schedule/tasks/done" method="POST" class="passport-schedule__form" data-tree-task>
                    <?php include __DIR__ . '/csrf.html.php'; ?>
                    <input type="hidden" name="id" value="<?= $e($task['id']) ?>">
                    <input type="hidden" name="date" value="<?= $e($task['date']) ?>">
                    <input type="hidden" name="_back" value="<?= $treeUrl ?>#passport-schedule">
                    <input type="hidden" name="done" value="0">
                    <label class="passport-schedule__hit">
                        <input class="passport-schedule__check" type="checkbox" name="done" value="1" aria-label="<?= $t('collection.schedule.markDone', ['title' => (string) $task['title']]) ?>"<?= $task['done'] ? ' checked' : '' ?>>
                    </label>
                    <div class="passport-schedule__body">
                        <p class="passport-schedule__when">
                            <span class="ms" aria-hidden="true"><?= $e($typeIcons[$task['type']] ?? 'spa') ?></span>
                            <?= $t('schedule.types.' . $task['type']) ?>, <?= $e($task['time']) ?>
                            <?php if ($task['urgent']): ?><strong class="passport-schedule__urgent"><?= $t('collection.schedule.urgent') ?></strong><?php endif; ?>
                        </p>
                        <p class="passport-schedule__title"><?= $e($task['title']) ?></p>
                        <?php if ($task['text'] !== ''): ?>
                            <p class="passport-schedule__text"><?= $e($task['text']) ?></p>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn--tonal btn--sm passport-schedule__save"><?= $t('collection.schedule.save') ?></button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
