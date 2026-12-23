<?php
/**
 * Harmonogram okazu: dodawanie własnego zabiegu, zadania na najbliższe 7 dni (z reguł i własne) i własne na później.
 * Wymaga: $tree, $treeUrl, $treeSchedule (`ScheduleService::forTree()`), $e. Listę ([data-tree-schedule]) podmienia
 * specimen.js; formularz jest poza nią, więc odświeżenie nie kasuje wpisanego tekstu.
 */
use App\Service\ScheduleService;
use App\Support\PolishDate;

$typeIcons = [ScheduleService::TYPE_WATER => 'water_drop', ScheduleService::TYPE_SHAPE => 'content_cut', ScheduleService::TYPE_CARE => 'spa'];
// Najbliższe dni od razu, dalsze pod przyciskiem: codzienne podlewanie powtarza się i zajęłoby pół karty.
$nearDays = 4;
$weekDays = array_values(array_filter($treeSchedule, static fn (array $day): bool => !$day['isLater']));
$laterDays = array_filter($treeSchedule, static fn (array $day): bool => $day['isLater']);
$taskCount = array_sum(array_map(static fn (array $day): int => count($day['tasks']), $weekDays));
?>
<section class="passport-schedule" id="passport-schedule" aria-labelledby="passport-schedule-title">
    <header class="passport-section-header">
        <h2 class="passport-section-header__title" id="passport-schedule-title"><?= $t('collection.schedule.title') ?></h2>
        <a href="/schedule" class="passport-schedule__all"><?= $t('collection.schedule.all') ?></a>
    </header>

    <?php
    $addTree = $tree;
    $addDate = PolishDate::today();
    $addBack = $treeUrl . '#passport-schedule';
    include __DIR__ . '/schedule-add.html.php';
    ?>

    <div class="passport-schedule__list" data-tree-schedule>
        <?php if ($weekDays === []): ?>
            <p class="passport-empty"><?= $t('collection.schedule.empty') ?></p>
        <?php else: ?>
            <p class="passport-schedule__lead"><?= $t('collection.schedule.lead', ['count' => $taskCount]) ?></p>
            <?php foreach ($weekDays as $dayIndex => $day): ?>
                <?php if ($dayIndex === $nearDays): ?>
                    <details class="passport-schedule__more">
                        <summary><?= $t('collection.schedule.more', ['count' => count($weekDays) - $nearDays]) ?></summary>
                <?php endif; ?>
                <?php include __DIR__ . '/passport-schedule-day.html.php'; ?>
            <?php endforeach; ?>
            <?= count($weekDays) > $nearDays ? '</details>' : '' ?>
        <?php endif; ?>

        <?php if ($laterDays !== []): ?>
            <p class="passport-schedule__later"><?= $t('collection.schedule.later') ?></p>
            <?php foreach ($laterDays as $day): ?>
                <?php include __DIR__ . '/passport-schedule-day.html.php'; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
