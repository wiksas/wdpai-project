<?php
/** Mały awatar zalogowanego użytkownika: zdjęcie z profilu albo inicjały. Nazwę podaje element obok. Wymaga: $currentUser. */
?>
<span class="avatar" aria-hidden="true"><?php if (($currentUser['avatar'] ?? null) !== null): ?><img src="<?= htmlspecialchars((string) $currentUser['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" width="40" height="40"><?php else: ?><?= htmlspecialchars((string) $currentUser['initials'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></span>
