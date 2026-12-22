<?php
/** Mały awatar zalogowanego użytkownika: zdjęcie z profilu albo inicjały. Nazwę podaje element obok. Wymaga: $currentUser, $e. */
?>
<span class="avatar" aria-hidden="true"><?php if ($currentUser['avatar'] !== null): ?><img src="<?= $e($currentUser['avatar']) ?>" alt="" width="40" height="40"><?php else: ?><?= $e($currentUser['initials']) ?><?php endif; ?></span>
