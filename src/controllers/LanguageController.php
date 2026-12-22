<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\Translator;

class LanguageController extends AppController
{
    // Obsługa trasy: POST /lang — pole `lang` (pl|en) zapisuje wybór w ciasteczku na rok, `_back` to strona powrotu.
    // Zwykły formularz bez JS: po przekierowaniu cała strona renderuje się w nowym języku.
    public function update(): void
    {
        $this->requireCsrf();

        $language = $_POST['lang'] ?? '';
        if (!is_string($language) || !in_array($language, Translator::LANGUAGES, true)) {
            $this->respond($this->t('chrome.language.unknown'), '/', [], false, 422);
        }

        setcookie(Translator::COOKIE, $language, [
            'expires' => time() + 365 * 24 * 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $this->auth()->rememberLanguage($language);

        $back = $_POST['_back'] ?? '/';
        $this->redirect(is_string($back) ? $back : '/');
    }
}
