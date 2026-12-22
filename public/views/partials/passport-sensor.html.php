<?php
/**
 * Czujnik wilgotności okazu: dodawanie, token (pokazywany raz), ostatnie odczyty, kalibracja, wskazówka zakupowa.
 * Wymaga: $tree, $treeUrl, $sensor (albo null), $sensorToken (albo null), $sensorEndpoint, $e.
 */
use App\Support\PolishDate;

$sensorAgo = static function (int $timestamp) use ($translator): string {
    $seconds = max(0, PolishDate::now()->getTimestamp() - $timestamp);

    return match (true) {
        $seconds < 90 => $translator->t('collection.sensor.ago.now'),
        $seconds < 3600 => $translator->t('collection.sensor.ago.minutes', ['count' => (int) round($seconds / 60)]),
        $seconds < 86400 => $translator->t('collection.sensor.ago.hours', ['count' => (int) round($seconds / 3600)]),
        default => PolishDate::dayMonthYear(PolishDate::now()->setTimestamp($timestamp)),
    };
};
$readings = $sensor['readings'] ?? [];
$latest = $readings[0] ?? null;
$calibrated = $sensor !== null && $sensor['dryRaw'] !== null && $sensor['wetRaw'] !== null;
?>
<section class="passport-sensor<?= $sensor === null ? ' passport-sensor--new' : '' ?>" id="passport-sensor" aria-labelledby="passport-sensor-title">
    <header class="passport-section-header">
        <h2 class="passport-section-header__title" id="passport-sensor-title"><?= $t('collection.sensor.title') ?></h2>
        <?php if ($sensor !== null): ?>
            <span class="passport-section-header__count"><?= $sensor['name'] !== '' ? $e($sensor['name']) : $t('collection.sensor.connected') ?></span>
        <?php endif; ?>
    </header>

    <?php if ($sensor === null): ?>
        <p class="passport-sensor__lead"><?= $t('collection.sensor.lead') ?></p>
        <form action="<?= $treeUrl ?>/sensor" method="POST" class="passport-sensor__add">
            <?php include __DIR__ . '/csrf.html.php'; ?>
            <div class="field">
                <label class="field__label" for="sensor-name"><?= $t('collection.sensor.nameLabel') ?> <span class="passport-sensor__optional"><?= $t('collection.optional') ?></span></label>
                <input class="input" type="text" id="sensor-name" name="name" maxlength="40" placeholder="<?= $t('collection.sensor.namePlaceholder') ?>">
            </div>
            <button type="submit" class="btn btn--tonal">
                <span class="ms" aria-hidden="true">sensors</span>
                <?= $t('collection.sensor.add') ?>
            </button>
        </form>
    <?php else: ?>
        <?php if ($sensorToken !== null): ?>
            <div class="passport-sensor__token" role="status">
                <p class="passport-sensor__token-title"><?= $t('collection.sensor.tokenTitle') ?></p>
                <code class="passport-sensor__code"><?= $e($sensorToken) ?></code>
                <p class="passport-sensor__hint"><?= $t('collection.sensor.tokenHint') ?></p>
                <p class="passport-sensor__hint"><?= $translator->html('collection.sensor.endpoint', ['endpoint' => '<code>' . $e($sensorEndpoint) . '</code>', 'localhost' => '<code>localhost</code>', 'example' => '<code>http://192.168.0.12:8080/api/sensor/readings</code>']) ?></p>
                <pre class="passport-sensor__curl">curl -X POST <?= $e($sensorEndpoint) ?> \
  -H "Authorization: Bearer <?= $e($sensorToken) ?>" \
  -H "Content-Type: application/json" \
  -d '{"raw": 1850}'</pre>
            </div>
        <?php endif; ?>

        <?php if ($latest === null): ?>
            <p class="passport-sensor__status"><?= $translator->html('collection.sensor.waiting', ['curl' => '<code>curl</code>']) ?></p>
        <?php else: ?>
            <p class="passport-sensor__status">
                <?= $t('collection.sensor.last', ['ago' => $sensorAgo($latest['at'])]) ?>
                <strong><?= $latest['percent'] !== null ? (int) $latest['percent'] . '%' : $t('collection.sensor.raw', ['raw' => (int) $latest['raw']]) ?></strong>
            </p>
            <?php if (!$calibrated): ?>
                <p class="passport-sensor__hint"><?= $t('collection.sensor.uncalibrated') ?></p>
            <?php else: ?>
                <p class="passport-sensor__hint"><?= $t('collection.sensor.calibration', ['dry' => (int) $sensor['dryRaw'], 'wet' => (int) $sensor['wetRaw']]) ?></p>
            <?php endif; ?>

            <form action="<?= $treeUrl ?>/sensor/calibrate" method="POST" class="passport-sensor__calibrate">
                <?php include __DIR__ . '/csrf.html.php'; ?>
                <button type="submit" name="point" value="dry" class="btn btn--tonal btn--sm"><?= $t('collection.sensor.dry') ?></button>
                <button type="submit" name="point" value="wet" class="btn btn--tonal btn--sm"><?= $t('collection.sensor.wet') ?></button>
            </form>

            <ul class="passport-sensor__readings" aria-label="<?= $t('collection.sensor.readings') ?>">
                <?php foreach ($readings as $reading): ?>
                    <li>
                        <span><?= $e($sensorAgo($reading['at'])) ?></span>
                        <span><?= $reading['percent'] !== null ? (int) $reading['percent'] . '%' : (int) $reading['raw'] ?></span>
                        <?php if ($reading['percent'] !== null): ?><span class="passport-sensor__raw"><?= $t('collection.sensor.rawShort', ['raw' => (int) $reading['raw']]) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="passport-sensor__manage">
            <form action="<?= $treeUrl ?>/sensor" method="POST">
                <?php include __DIR__ . '/csrf.html.php'; ?>
                <button type="submit" class="btn btn--ghost btn--sm"><?= $t('collection.sensor.newToken') ?></button>
            </form>
            <details class="passport-sensor__remove">
                <summary class="btn btn--ghost btn--sm"><?= $t('collection.sensor.remove') ?></summary>
                <form action="<?= $treeUrl ?>/sensor/delete" method="POST">
                    <?php include __DIR__ . '/csrf.html.php'; ?>
                    <p class="passport-sensor__hint"><?= $t('collection.sensor.removeHint') ?></p>
                    <button type="submit" class="btn btn--tertiary btn--sm"><?= $t('collection.sensor.removeConfirm') ?></button>
                </form>
            </details>
        </div>
    <?php endif; ?>

    <details class="passport-sensor__buy">
        <summary><?= $t('collection.sensor.buy.title') ?></summary>
        <ul>
            <?php foreach ($translator->group('collection.sensor.buy.items') as $item): ?>
                <li><strong><?= $e($item['strong']) ?></strong> <?= strtr($e($item['text']), ['{file}' => '<code>docs/czujnik-wilgotnosci.md</code>']) ?></li>
            <?php endforeach; ?>
        </ul>
    </details>
</section>
