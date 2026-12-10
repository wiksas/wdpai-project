<?php

declare(strict_types=1);

namespace App\Controllers;

class DefaultController extends AppController
{
    public function index(): void
    {
        $this->render('home', [
            'pageTitle' => $this->t('home.meta.title'),
            'pageDescription' => $this->t('home.meta.description'),
            'canonicalPath' => '/',
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => $this->t('errors.404.pageTitle'),
            'errorMessage' => $this->t('errors.404.message'),
        ]);
    }
}
