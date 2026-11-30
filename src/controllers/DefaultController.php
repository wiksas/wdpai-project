<?php

namespace App\Controllers;

class DefaultController extends AppController
{
    public function index(): void
    {
        $this->render('home', [
            'pageTitle' => 'Pielęgnacja bonsai: dziennik i kalendarz zabiegów | KOMOREBI',
            'pageDescription' => 'Dziennik i kalendarz Twoich bonsai: karta każdego drzewka, zadania na dziś i podpowiedź, gdy liście więdną. Skaner zdjęć wskaże przyczynę i pierwsze kroki.',
            'canonicalPath' => '/',
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony | KOMOREBI',
            'errorMessage' => 'Strona o podanym adresie nie istnieje.',
        ]);
    }
}
