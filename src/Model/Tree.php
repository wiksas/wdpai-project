<?php

declare(strict_types=1);

namespace App\Model;

use App\Support\PolishDate;
use DateTimeImmutable;

/**
 * Drzewko dodane przez użytkownika: jeden wiersz tabeli `trees`. `id` jest null, dopóki okazu nie zapisano
 * (numer nadaje `TreeRepository::insert()`). Stanowisko (`latitude`, `longitude`) jest opcjonalne: obie
 * współrzędne albo żadna.
 */
final class Tree
{
    public const STYLES = [
        'Chokkan' => 'Formalny pion',
        'Moyogi' => 'Swobodny pion',
        'Shakan' => 'Pień pochylony',
        'Kengai' => 'Pełna kaskada',
        'Hokidachi' => 'Miotła',
        'Fukinagashi' => 'Smagany wiatrem',
    ];

    public const CATEGORIES = ['conifer', 'deciduous'];

    private const DEFAULT_IMAGE = '/images/bonsai-thumb.jpg';

    public function __construct(
        public readonly ?int $id,
        public readonly int $userId,
        public readonly string $name,
        public readonly string $commonName,
        public readonly string $species,
        public readonly string $category,
        public readonly string $style,
        public readonly string $pot,
        public readonly int $age,
        public readonly ?string $photoFile,
        public readonly DateTimeImmutable $createdAt = new DateTimeImmutable(),
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row wiersz z `SELECT * FROM trees`
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            name: (string) $row['name'],
            commonName: (string) $row['common_name'],
            species: (string) $row['species'],
            category: (string) $row['category'],
            style: (string) $row['style'],
            pot: (string) $row['pot'],
            age: (int) $row['age'],
            photoFile: $row['photo_file'] !== null ? (string) $row['photo_file'] : null,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            latitude: isset($row['latitude']) ? (float) $row['latitude'] : null,
            longitude: isset($row['longitude']) ? (float) $row['longitude'] : null,
        );
    }

    /**
     * Kopia z nowymi danymi z formularza; zdjęcie zostaje, gdy `$photoFile` jest null.
     *
     * @param array{name: string, commonName: string, species: string, category: string, style: string, pot: string, age: int, latitude: ?float, longitude: ?float} $data
     */
    public function withDetails(array $data, ?string $photoFile = null): self
    {
        return new self($this->id, $this->userId, $data['name'], $data['commonName'], $data['species'], $data['category'],
            $data['style'], $data['pot'], $data['age'], $photoFile ?? $this->photoFile, $this->createdAt,
            $data['latitude'], $data['longitude']);
    }

    /**
     * Rekord karty okazu w tym samym kształcie co okazy przykładowe. Wilgotność, status i faza wzrostu to wartości
     * startowe: zmieniają je dopiero zapisy użytkownika (`CollectionService::applyState()`).
     *
     * @return array<string, mixed>
     */
    public function toRecord(): array
    {
        $now = PolishDate::now();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'kanji' => '',
            'species' => $this->species !== '' ? $this->species : 'gatunek nieokreślony',
            'commonName' => $this->commonName,
            'category' => $this->category,
            'ageLabel' => $this->age . ' ' . PolishDate::plural($this->age, 'rok', 'lata', 'lat'),
            'style' => $this->style,
            'styleDescription' => self::STYLES[$this->style] ?? '',
            'substrate' => 'nieokreślone',
            'substrateMix' => '',
            'pot' => $this->pot !== '' ? $this->pot : 'nieokreślona',
            'potDescription' => '',
            'moisture' => 60,
            'moistureLabel' => 'Optymalna',
            'status' => 'ideal',
            'statusLabel' => 'Nowy okaz',
            'lastWatering' => 'brak wpisu',
            'image' => $this->photoFile !== null ? '/media/' . $this->photoFile : self::DEFAULT_IMAGE,
            'photoFile' => $this->photoFile,
            'inCollectionSince' => (int) $this->createdAt->format('Y'),
            'location' => $this->latitude !== null && $this->longitude !== null
                ? ['latitude' => $this->latitude, 'longitude' => $this->longitude]
                : null,
            'editable' => true,
            'alert' => null,
            'care' => null,
            'reminder' => null,
            'action' => null,
            'actionType' => null,
            'phenology' => [
                'phase' => 'Faza wzrostu zależy od gatunku i pory roku',
                'description' => 'Kalendarz zabiegów dla gatunków znajdziesz w Studio formowania.',
            ],
            'vitality' => [
                'label' => $this->category === 'conifer' ? 'Turgor igieł' : 'Turgor liści',
                'value' => 'Do oceny',
                'description' => 'Wgraj zdjęcie w skanerze Kliniki, żeby ocenić kondycję.',
            ],
            'recommendation' => [
                'month' => PolishDate::month($now),
                'text' => 'Podlewaj, gdy wierzch podłoża zaczyna jaśnieć, i obserwuj nowy przyrost.',
                'nextStep' => 'Skaner: zrób pierwsze zdjęcie w Klinice',
            ],
            'history' => [],
        ];
    }
}
