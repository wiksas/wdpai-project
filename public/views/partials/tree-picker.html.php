<?php
/**
 * Wybór drzewka ze zdjęcia: pola radio `tree` (Klinika, dodawanie zabiegu). Pierwszy kafel to brak przypisania.
 * Wstawiaj wewnątrz <fieldset> z <legend>. Style: css/pages/tree-picker.css.
 * Wymaga: $pickTrees (kolekcja), $pickNone (tekst pierwszego kafla, już escapowany), $t, $e.
 */
?>
<div class="tree-picker">
    <label class="tree-pick">
        <input class="tree-pick__input" type="radio" name="tree" value="" checked>
        <span class="tree-pick__photo tree-pick__photo--none"><span class="ms" aria-hidden="true">potted_plant</span></span>
        <span class="tree-pick__name"><?= $pickNone ?></span>
    </label>
    <?php foreach ($pickTrees as $pickTree): ?>
        <?php $isWeak = in_array($pickTree['status'], ['attention', 'critical'], true); ?>
        <label class="tree-pick">
            <input class="tree-pick__input" type="radio" name="tree" value="<?= (int) $pickTree['id'] ?>" data-name="<?= $e($pickTree['name']) ?>">
            <img class="tree-pick__photo" src="<?= $e($pickTree['image']) ?>" alt="" width="96" height="96" loading="lazy">
            <span class="tree-pick__name"><?= $e($pickTree['name']) ?></span>
            <span class="tree-pick__water<?= $isWeak ? ' is-weak' : '' ?>"><span class="ms" aria-hidden="true">water_drop</span><span class="visually-hidden"><?= $t('clinic.scanner.moisture') ?></span> <?= (int) $pickTree['moisture'] ?>%</span>
        </label>
    <?php endforeach; ?>
</div>
