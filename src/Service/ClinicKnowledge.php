<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Baza porad Kliniki dopasowywana po słowach kluczowych: podstawa dla modelu w `ClinicConsultant`
 * i zapasowa odpowiedź, gdy model jest niedostępny. Bez dopasowania mówi to wprost i podpowiada tematy.
 */
final class ClinicKnowledge
{
    /**
     * Słowa kluczowe porad po polsku (bez znaków diakrytycznych) i po angielsku; pasują w obu językach interfejsu,
     * a tekst porady pochodzi z katalogu `clinic.knowledge.answers.<id>` w języku interfejsu.
     *
     * @var list<array{id: string, keys: list<string>, en: list<string>}>
     */
    private const ENTRIES = [
        [
            'id' => 'cambium',
            'keys' => ['zyje', 'zywa', 'zywy', 'pod kora', 'cambium', 'kambium', 'martwa', 'martwy', 'galazk'],
            'en' => ['alive', 'still alive', 'dead', 'under the bark', 'branch', 'twig', 'scratch test'],
        ],
        [
            'id' => 'po-kapieli',
            'keys' => ['po kapieli', 'kapiel', 'zanurzeniow', 'kiedy podlac', 'podlac po'],
            'en' => ['after soak', 'after a soak', 'soaking', 'soak', 'immersion', 'when to water', 'water after'],
        ],
        [
            'id' => 'stare-igly',
            'keys' => ['igly', 'zzolkn', 'zolkn', 'zeszlego roku', 'stare igly', 'usunac', 'opadaj'],
            'en' => ['needles', 'yellowed', 'yellowing', 'last year', 'old needles', 'remove', 'dropping', 'shedding'],
        ],
        [
            'id' => 'chelat',
            'keys' => ['chelat', 'zelaz', 'eddha', 'chloroz', 'dawk'],
            'en' => ['chelate', 'iron', 'eddha', 'chlorosis', 'dose', 'dosage', 'how much'],
        ],
        [
            'id' => 'przelanie',
            'keys' => ['gnic', 'przelan', 'za mokro', 'gnije', 'zgnil', 'czarne korzenie', 'root rot'],
            'en' => ['rot', 'overwater', 'too wet', 'rotting', 'black roots', 'soggy', 'waterlogged'],
        ],
        [
            'id' => 'przesuszenie',
            'keys' => ['przesusz', 'sucho', 'wiotk', 'wiedn', 'turgor', 'zwiedl'],
            'en' => ['dried out', 'drought', 'too dry', 'wilting', 'wilted', 'droop', 'underwater'],
        ],
        [
            'id' => 'szkodniki',
            'keys' => ['przedziork', 'mszyc', 'szkodnik', 'pajeczyn', 'neem', 'wrog'],
            'en' => ['spider mite', 'mites', 'aphid', 'pest', 'webbing', 'insect', 'scale'],
        ],
        [
            'id' => 'przesadzanie',
            'keys' => ['przesadz', 'donic', 'podloze', 'akadam', 'kiryu'],
            'en' => ['repot', 'pot', 'soil', 'substrate', 'akadama', 'kiryu'],
        ],
        [
            'id' => 'drut',
            'keys' => ['drut', 'wrasta', 'wcina', 'miedz', 'aluminium', 'formowan'],
            'en' => ['wire', 'wiring', 'biting', 'copper', 'aluminium', 'aluminum', 'styling'],
        ],
        [
            'id' => 'nawozenie',
            'keys' => ['nawoz', 'biogold', 'azot', 'nawozen'],
            'en' => ['fertili', 'feed', 'biogold', 'nitrogen'],
        ],
        [
            'id' => 'zimowanie',
            'keys' => ['zim', 'mroz', 'przymrozk', 'spoczyn', 'chlod'],
            'en' => ['winter', 'frost', 'freez', 'dorman', 'cold'],
        ],
        [
            'id' => 'swiatlo',
            'keys' => ['swiatl', 'slonc', 'okno', 'parapet', 'polcien', 'ekspozycj', 'cien'],
            'en' => ['light', 'sun', 'window', 'windowsill', 'shade', 'exposure'],
        ],
        [
            'id' => 'podlewanie',
            'keys' => ['podlew', 'jak czesto', 'woda', 'nawodni', 'wilgotnosc'],
            'en' => ['watering', 'how often', 'water', 'moisture', 'humidity'],
        ],
        [
            'id' => 'oparzenia',
            'keys' => ['oparz', 'poparz', 'brazow', 'plamy', 'sloneczne'],
            'en' => ['burn', 'scorch', 'brown', 'spots', 'patches'],
        ],
    ];

    public function __construct(private readonly Translator $translator = new Translator())
    {
    }

    /**
     * @return array{answer: string, matched: bool, topics: list<string>}
     */
    public function answer(string $question): array
    {
        $best = $this->related($question, 1);

        if ($best === []) {
            return [
                'answer' => $this->translator->t('clinic.knowledge.unknown'),
                'matched' => false,
                'topics' => array_values($this->translator->group('clinic.knowledge.topics')),
            ];
        }

        return ['answer' => $best[0], 'matched' => true, 'topics' => []];
    }

    /**
     * Porady pasujące do pytania, od najlepiej dopasowanej (puste, gdy żadna nie pasuje).
     *
     * @return list<string>
     */
    public function related(string $question, int $limit): array
    {
        $normalized = $this->normalize($question);
        $english = $this->translator->language() === 'en';
        $scored = [];

        foreach (self::ENTRIES as $entry) {
            $score = 0;
            // Angielskie słowa tylko w angielskim interfejsie: krótkie rdzenie („pot”, „rot”) trafiałyby w polskie słowa.
            foreach ($english ? [...$entry['keys'], ...$entry['en']] : $entry['keys'] as $key) {
                if (str_contains($normalized, $key)) {
                    // Dłuższe, bardziej szczegółowe frazy ważą więcej niż krótkie rdzenie słów.
                    $score += 1 + (int) (strlen($key) / 6);
                }
            }
            if ($score > 0) {
                $scored[] = ['answer' => $this->translator->t('clinic.knowledge.answers.' . $entry['id']), 'score' => $score];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice(array_column($scored, 'answer'), 0, $limit);
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);

        return strtr($text, [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
        ]);
    }
}
