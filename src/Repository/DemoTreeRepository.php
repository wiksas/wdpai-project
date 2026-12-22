<?php

declare(strict_types=1);

namespace App\Repository;

use App\Service\Translator;

/**
 * Przykładowe okazy 1-4 zapisane w kodzie (nie w bazie): każde konto widzi je w kolekcji, dopóki ich nie ukryje
 * (`removedTrees` w stanie użytkownika). Drzewka dodane przez użytkownika są w tabeli `trees` (`TreeRepository`).
 * Teksty są tu po polsku; inne języki nakładają na nie gałąź `collection.demo.<id>` katalogu (te same klucze i pozycje list).
 */
final class DemoTreeRepository
{
    private const TREES = [
        1 => [
            'id' => 1,
            'name' => 'Matsu',
            'kanji' => '松',
            'species' => 'Pinus thunbergii',
            'commonName' => 'Sosna czarna japońska',
            'category' => 'conifer',
            'ageLabel' => '24 lata',
            'style' => 'Moyogi',
            'styleDescription' => 'Swobodny pion',
            'substrate' => 'Akadama',
            'substrateMix' => '+ Kiryu (70/30)',
            'pot' => 'Tokoname',
            'potDescription' => 'Ceramika nieszkliwiona',
            'moisture' => 65,
            'moistureLabel' => 'Optymalna',
            'status' => 'ideal',
            'statusLabel' => 'Idealny',
            'lastWatering' => 'wczoraj, 07:15',
            'image' => '/images/black-pine.webp',
            // Punkty na zdjęciu przykładowym dla modelu w Studiu (ułamki szerokości i wysokości zdjęcia).
            'sketch' => [
                'trunk' => [[0.53, 0.6], [0.525, 0.52], [0.5, 0.44], [0.49, 0.37], [0.5, 0.3], [0.485, 0.21], [0.48, 0.12]],
                'width' => 0.085,
                'pads' => [
                    ['x' => 0.48, 'y' => 0.1, 'rx' => 0.13, 'ry' => 0.08],
                    ['x' => 0.6, 'y' => 0.22, 'rx' => 0.14, 'ry' => 0.085],
                    ['x' => 0.38, 'y' => 0.28, 'rx' => 0.125, 'ry' => 0.09],
                    ['x' => 0.5, 'y' => 0.3, 'rx' => 0.12, 'ry' => 0.075],
                    ['x' => 0.665, 'y' => 0.38, 'rx' => 0.12, 'ry' => 0.07],
                    ['x' => 0.29, 'y' => 0.49, 'rx' => 0.155, 'ry' => 0.085],
                    ['x' => 0.73, 'y' => 0.5, 'rx' => 0.13, 'ry' => 0.075],
                ],
                'pot' => ['x' => 0.51, 'y' => 0.6, 'w' => 0.36, 'h' => 0.17],
            ],
            'inCollectionSince' => 2018,
            'alert' => null,
            'care' => null,
            'reminder' => 'Uszczykiwanie świeczek za 3 dni',
            'action' => null,
            'actionType' => null,
            'phenology' => [
                'phase' => 'Wiosna – faza pękania świeczek szczytowych',
                'description' => 'Intensywny przepływ soków, wysokie zapotrzebowanie na światło.',
            ],
            'vitality' => [
                'label' => 'Turgor igieł',
                'value' => 'Prawidłowy',
                'description' => 'Barwa soczyście zielona, brak oznak szkodników.',
            ],
            'recommendation' => [
                'month' => 'Kwiecień',
                'text' => 'Nie dopuszczaj do przesuszenia wierzchniej warstwy mchu. Zapewnij pełną ekspozycję południową do południa.',
                'nextStep' => 'Następne nawożenie Biogold: za 12 dni',
            ],
            'history' => [
                [
                    'date' => 'Kwiecień 2024',
                    'type' => 'Prace wiosenne',
                    'title' => 'Mekiri (uszczyknięcie świeczek o 50%)',
                    'description' => 'Selektywne skrócenie pędów szczytowych w celu zbalansowania energii i stymulacji pąków śpiących. Widoczne zagęszczenie poduszek igłowych.',
                    'images' => [],
                ],
                [
                    'date' => 'Październik 2023',
                    'type' => 'Formowanie',
                    'title' => 'Drutowanie miedzią gałęzi pierwszorzędnej',
                    'description' => 'Założenie wyżarzonego drutu miedzianego (3,5 mm). Obniżenie kąta pierwszej prawej gałęzi (Sashi-eda) o 30° dla uzyskania dojrzałego, naturalnego układu.',
                    'images' => [
                        ['src' => '/images/wiring-copper-branch.jpg', 'label' => 'Drut 3,5 mm', 'caption' => null],
                    ],
                ],
                [
                    'date' => 'Kwiecień 2022',
                    'type' => 'Przesadzanie',
                    'title' => 'Przesadzenie i redukcja bryły korzeniowej',
                    'description' => 'Redukcja bryły o 25%, zachowanie zdrowych pasm mikoryzy. Wymiana podłoża na świeżą mieszankę gruboziarnistej Akadamy i Kiryu.',
                    'images' => [],
                ],
            ],
        ],
        2 => [
            'id' => 2,
            'name' => 'Momiji',
            'kanji' => '紅葉',
            'species' => 'Acer palmatum',
            'commonName' => 'Klon palmowy',
            'category' => 'deciduous',
            'ageLabel' => '12 lat',
            'style' => 'Chokkan',
            'styleDescription' => 'Formalny pion',
            'substrate' => 'Akadama',
            'substrateMix' => '+ Kanuma (50/50)',
            'pot' => 'Shudei',
            'potDescription' => 'Glina szkliwiona',
            'moisture' => 28,
            'moistureLabel' => 'Niska',
            'status' => 'attention',
            'statusLabel' => 'Wymaga działania',
            'lastWatering' => '48 godzin temu',
            'image' => '/images/japanese-maple.webp',
            // Punkty na zdjęciu przykładowym dla modelu w Studiu (ułamki szerokości i wysokości zdjęcia).
            'sketch' => [
                'trunk' => [[0.53, 0.7], [0.545, 0.6], [0.565, 0.52], [0.565, 0.43], [0.575, 0.33], [0.59, 0.23], [0.61, 0.13]],
                'width' => 0.09,
                'pads' => [
                    ['x' => 0.61, 'y' => 0.115, 'rx' => 0.16, 'ry' => 0.1],
                    ['x' => 0.45, 'y' => 0.29, 'rx' => 0.16, 'ry' => 0.085],
                    ['x' => 0.74, 'y' => 0.28, 'rx' => 0.145, 'ry' => 0.09],
                    ['x' => 0.3, 'y' => 0.455, 'rx' => 0.185, 'ry' => 0.085],
                    ['x' => 0.84, 'y' => 0.46, 'rx' => 0.135, 'ry' => 0.09],
                    ['x' => 0.56, 'y' => 0.47, 'rx' => 0.15, 'ry' => 0.08],
                    ['x' => 0.75, 'y' => 0.55, 'rx' => 0.14, 'ry' => 0.06],
                    ['x' => 0.42, 'y' => 0.53, 'rx' => 0.12, 'ry' => 0.052],
                ],
                'pot' => ['x' => 0.575, 'y' => 0.722, 'w' => 0.5, 'h' => 0.14],
            ],
            'inCollectionSince' => 2021,
            'alert' => [
                'title' => 'Lekkie przesuszenie końcówek liści',
                'text' => 'Zalecane natychmiastowe zraszanie miękką wodą zebraną z deszczówki oraz przestawienie z ostrego słońca.',
            ],
            'care' => null,
            'reminder' => 'Nawożenie Biogold: za 4 dni • Przygotuj koszyczki nawozowe',
            'action' => 'Zapisz podlanie',
            'actionType' => 'water',
            'phenology' => [
                'phase' => 'Wiosna – rozwijanie pierwszych liści',
                'description' => 'Młode liście są wrażliwe na wiatr i ostre słońce południowe.',
            ],
            'vitality' => [
                'label' => 'Turgor liści',
                'value' => 'Obniżony',
                'description' => 'Zasychające brzegi blaszek na wierzchołku korony.',
            ],
            'recommendation' => [
                'month' => 'Kwiecień',
                'text' => 'Podlewaj zanurzeniowo przy każdym przeschnięciu wierzchniej warstwy. Ustaw drzewko w półcieniu do czasu stwardnienia liści.',
                'nextStep' => 'Następne nawożenie Biogold: za 4 dni',
            ],
            'history' => [
                [
                    'date' => 'Czerwiec 2024',
                    'type' => 'Defoliacja',
                    'title' => 'Częściowa defoliacja (Ha-kiri)',
                    'description' => 'Usunięcie największych liści z zewnętrznej partii korony w celu zmniejszenia blaszek i doświetlenia wnętrza.',
                    'images' => [],
                ],
                [
                    'date' => 'Marzec 2023',
                    'type' => 'Przesadzanie',
                    'title' => 'Przesadzenie do donicy Shudei',
                    'description' => 'Wymiana podłoża na mieszankę Akadamy i Kanumy. Rozczesanie korzeni i poprawa nebari.',
                    'images' => [],
                ],
            ],
        ],
        3 => [
            'id' => 3,
            'name' => 'Shimpaku',
            'kanji' => '真柏',
            'species' => 'Juniperus chinensis',
            'commonName' => 'Jałowiec chiński',
            'category' => 'conifer',
            'ageLabel' => '45 lat',
            'style' => 'Kengai',
            'styleDescription' => 'Kaskada',
            'substrate' => 'Akadama',
            'substrateMix' => '+ Pumeks (60/40)',
            'pot' => 'Kaskadowa',
            'potDescription' => 'Wysoka donica ceramiczna',
            'moisture' => 58,
            'moistureLabel' => 'Optymalna',
            'status' => 'shaping',
            'statusLabel' => 'Formowanie',
            'lastWatering' => 'dzisiaj, 06:40',
            'image' => '/images/shimpaku-kengai.webp',
            // Punkty na zdjęciu przykładowym dla modelu w Studiu (ułamki szerokości i wysokości zdjęcia).
            'sketch' => [
                'trunk' => [[0.55, 0.555], [0.575, 0.47], [0.6, 0.41], [0.53, 0.41], [0.44, 0.48], [0.35, 0.56], [0.28, 0.74]],
                'width' => 0.055,
                'pads' => [
                    ['x' => 0.51, 'y' => 0.1, 'rx' => 0.145, 'ry' => 0.085],
                    ['x' => 0.4, 'y' => 0.2, 'rx' => 0.11, 'ry' => 0.09],
                    ['x' => 0.58, 'y' => 0.25, 'rx' => 0.11, 'ry' => 0.1],
                    ['x' => 0.42, 'y' => 0.38, 'rx' => 0.13, 'ry' => 0.09],
                    ['x' => 0.26, 'y' => 0.46, 'rx' => 0.095, 'ry' => 0.1],
                    ['x' => 0.2, 'y' => 0.63, 'rx' => 0.105, 'ry' => 0.085],
                    ['x' => 0.26, 'y' => 0.78, 'rx' => 0.165, 'ry' => 0.085],
                ],
                'pot' => ['x' => 0.59, 'y' => 0.555, 'w' => 0.31, 'h' => 0.31],
            ],
            'inCollectionSince' => 2015,
            'alert' => null,
            'care' => [
                'title' => 'Formowanie pędów bocznych',
                'meta' => 'Drut miedziany #2.5',
                'text' => '14. tydzień po założeniu. Sprawdź, czy drut nie wrasta w kambium na dolnym załamaniu shari.',
            ],
            'reminder' => null,
            'action' => 'Zapisz korektę drutu',
            'actionType' => 'adjust',
            'phenology' => [
                'phase' => 'Wiosna – wybijanie nowych łusek',
                'description' => 'Aktywny wzrost pędów; kontroluj napięcie drutu co tydzień.',
            ],
            'vitality' => [
                'label' => 'Kondycja łusek',
                'value' => 'Prawidłowa',
                'description' => 'Zwarte, jasnozielone przyrosty na końcach pędów.',
            ],
            'recommendation' => [
                'month' => 'Kwiecień',
                'text' => 'Uszczykuj wydłużone pędy palcami, nie nożyczkami. Zabezpiecz martwe drewno płynem do jin przed sezonem deszczowym.',
                'nextStep' => 'Kontrola drutu: za 6 dni',
            ],
            'history' => [
                [
                    'date' => 'Styczeń 2024',
                    'type' => 'Formowanie',
                    'title' => 'Drutowanie kaskady głównej',
                    'description' => 'Założenie drutu miedzianego #2.5 na pędach bocznych i korekta linii kaskady poniżej krawędzi donicy.',
                    'images' => [
                        ['src' => '/images/wiring-copper-branch-2.jpg', 'label' => 'Drut #2.5', 'caption' => null],
                    ],
                ],
                [
                    'date' => 'Sierpień 2022',
                    'type' => 'Martwe drewno',
                    'title' => 'Odświeżenie shari i jin',
                    'description' => 'Oczyszczenie martwego drewna i konserwacja roztworem polisiarczku wapnia.',
                    'images' => [],
                ],
            ],
        ],
        4 => [
            'id' => 4,
            'name' => 'Zelkova',
            'kanji' => '欅',
            'species' => 'Zelkova serrata',
            'commonName' => 'Wiąz japoński',
            'category' => 'deciduous',
            'ageLabel' => '8 lat',
            'style' => 'Yose-ue',
            'styleDescription' => 'Las z kilku drzewek',
            'substrate' => 'Kiryu',
            'substrateMix' => '+ Akadama (50/50)',
            'pot' => 'Owalna',
            'potDescription' => 'Płytka donica nieszkliwiona',
            'moisture' => 18,
            'moistureLabel' => 'Krytyczna',
            'status' => 'critical',
            'statusLabel' => 'Wymaga kąpieli',
            'lastWatering' => '3 dni temu',
            'image' => '/images/zelkova-grove.webp',
            // Punkty na zdjęciu przykładowym dla modelu w Studiu (ułamki szerokości i wysokości zdjęcia).
            'sketch' => [
                'trunk' => [[0.455, 0.77], [0.45, 0.67], [0.44, 0.57], [0.455, 0.47], [0.47, 0.36], [0.5, 0.26], [0.53, 0.16]],
                'width' => 0.045,
                'pads' => [
                    ['x' => 0.53, 'y' => 0.14, 'rx' => 0.13, 'ry' => 0.1],
                    ['x' => 0.3, 'y' => 0.27, 'rx' => 0.15, 'ry' => 0.1],
                    ['x' => 0.68, 'y' => 0.27, 'rx' => 0.13, 'ry' => 0.1],
                    ['x' => 0.22, 'y' => 0.41, 'rx' => 0.12, 'ry' => 0.09],
                    ['x' => 0.58, 'y' => 0.44, 'rx' => 0.13, 'ry' => 0.11],
                    ['x' => 0.78, 'y' => 0.43, 'rx' => 0.12, 'ry' => 0.09],
                    ['x' => 0.28, 'y' => 0.57, 'rx' => 0.14, 'ry' => 0.09],
                ],
                'pot' => ['x' => 0.49, 'y' => 0.8, 'w' => 0.52, 'h' => 0.13],
            ],
            'inCollectionSince' => 2022,
            'alert' => [
                'title' => 'Zalecana kąpiel korzeniowa',
                'text' => 'Przeschnięty rdzeń podłoża Kiryu. Zanurzyć donicę w wodzie po brzeg na 12 minut.',
            ],
            'care' => null,
            'reminder' => null,
            'action' => 'Zapisz kąpiel korzeni',
            'actionType' => 'water',
            'phenology' => [
                'phase' => 'Wiosna – pękanie pąków liściowych',
                'description' => 'Najwyższe zapotrzebowanie na wodę w całym sezonie.',
            ],
            'vitality' => [
                'label' => 'Turgor pędów',
                'value' => 'Krytyczny',
                'description' => 'Wiotkie młode pędy, podłoże przeschnięte w rdzeniu.',
            ],
            'recommendation' => [
                'month' => 'Kwiecień',
                'text' => 'Wykonaj kąpiel zanurzeniową, a przez kolejne dni kontroluj wilgotność patyczkiem bambusowym rano i wieczorem.',
                'nextStep' => 'Kontrola wilgotności: dzisiaj wieczorem',
            ],
            'history' => [
                [
                    'date' => 'Luty 2024',
                    'type' => 'Cięcie',
                    'title' => 'Cięcie strukturalne całej grupy',
                    'description' => 'Skrócenie konarów do dwóch międzywęźli i wyrównanie wspólnego zarysu koron.',
                    'images' => [],
                ],
            ],
        ],
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(Translator $translator = new Translator()): array
    {
        $overlay = $this->overlay($translator);

        return array_values(array_map(static fn (array $tree): array => array_replace_recursive($tree, $overlay[$tree['id']] ?? []), self::TREES));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id, Translator $translator = new Translator()): ?array
    {
        return isset(self::TREES[$id]) ? array_replace_recursive(self::TREES[$id], $this->overlay($translator)[$id] ?? []) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function overlay(Translator $translator): array
    {
        return $translator->language() === Translator::DEFAULT_LANGUAGE ? [] : $translator->group('collection.demo');
    }
}
