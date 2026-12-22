<?php

declare(strict_types=1);

namespace App\Model;

use App\Service\Translator;
use App\Support\PolishDate;
use DateTimeImmutable;

/**
 * Drzewko dodane przez użytkownika: jeden wiersz tabeli `trees`. `id` jest null, dopóki okazu nie zapisano
 * (numer nadaje `TreeRepository::insert()`). Stanowisko (`latitude`, `longitude`) jest opcjonalne: obie
 * współrzędne albo żadna.
 */
final class Tree
{
    /** Style korony; opisy są w katalogu `collection.styles` (styles()). */
    public const STYLES = ['Chokkan', 'Moyogi', 'Shakan', 'Kengai', 'Hokidachi', 'Fukinagashi'];

    public const CATEGORIES = ['conifer', 'deciduous'];

    /**
     * Style z opisami w języku tłumacza (katalog `collection.styles`).
     *
     * @return array<string, string>
     */
    public static function styles(Translator $translator): array
    {
        $styles = [];
        foreach (self::STYLES as $style) {
            $styles[$style] = $translator->t('collection.styles.' . $style);
        }

        return $styles;
    }

    private const DEFAULT_IMAGE = '/images/tree-default.webp';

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
     * startowe: zmieniają je dopiero zapisy użytkownika (`CollectionService::applyState()`). Teksty w języku tłumacza.
     *
     * @return array<string, mixed>
     */
    public function toRecord(Translator $translator = new Translator()): array
    {
        $t = static fn (string $key, array $params = []): string => $translator->t('collection.' . $key, $params);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'kanji' => '',
            'species' => $this->species !== '' ? $this->species : $t('tree.unknownSpecies'),
            'commonName' => $this->commonName,
            'category' => $this->category,
            'ageLabel' => $t('tree.age', ['count' => $this->age]),
            'style' => $this->style,
            'styleDescription' => in_array($this->style, self::STYLES, true) ? $t('styles.' . $this->style) : '',
            'substrate' => $t('tree.unknownSubstrate'),
            'substrateMix' => '',
            'pot' => $this->pot !== '' ? $this->pot : $t('tree.unknownPot'),
            'potDescription' => '',
            'moisture' => 60,
            'moistureLabel' => $t('state.moisture.optimal'),
            'status' => 'ideal',
            'statusLabel' => $t('tree.statusNew'),
            'lastWatering' => $t('tree.noWatering'),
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
            'vitality' => [
                'label' => $t($this->category === 'conifer' ? 'tree.turgorNeedles' : 'tree.turgorLeaves'),
                'value' => $t('tree.toAssess'),
                'description' => $t('tree.vitalityText'),
            ],
            // Zawsze jest pierwszy wpis: dzień, w którym drzewko trafiło do kolekcji.
            'history' => [[
                'date' => PolishDate::month($this->createdAt) . ' ' . $this->createdAt->format('Y'),
                'type' => $t('tree.addedType'),
                'title' => $t('tree.addedTitle'),
                'description' => $t('tree.addedText'),
                'images' => [],
            ]],
        ];
    }
}
