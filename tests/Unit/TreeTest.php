<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Tree;
use DateTimeImmutable;
use Tests\TestCase;

final class TreeTest extends TestCase
{
    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private static function row(array $overrides = []): array
    {
        return $overrides + [
            'id' => '12',
            'user_id' => '3',
            'name' => 'Stary klon',
            'common_name' => 'Klon palmowy',
            'species' => 'Acer palmatum',
            'category' => 'deciduous',
            'style' => 'Moyogi',
            'pot' => 'Tokoname',
            'age' => '3',
            'photo_file' => 'a1b2c3.jpg',
            'created_at' => '2024-03-15 09:30:00',
            'latitude' => '50.0614',
            'longitude' => '19.9366',
        ];
    }

    public function testFromRowCastsDatabaseValues(): void
    {
        $tree = Tree::fromRow(self::row());

        $this->assertSame(12, $tree->id);
        $this->assertSame(3, $tree->userId);
        $this->assertSame(3, $tree->age);
        $this->assertSame('a1b2c3.jpg', $tree->photoFile);
        $this->assertSame('2024-03-15', $tree->createdAt->format('Y-m-d'));
        $this->assertSame(50.0614, $tree->latitude);
        $this->assertSame(19.9366, $tree->longitude);
    }

    public function testFromRowWithoutLocationAndPhoto(): void
    {
        $tree = Tree::fromRow(self::row(['latitude' => null, 'longitude' => null, 'photo_file' => null]));

        $this->assertNull($tree->latitude);
        $this->assertNull($tree->longitude);
        $this->assertNull($tree->photoFile);
    }

    public function testToRecordWithLocationAndPhoto(): void
    {
        $record = Tree::fromRow(self::row())->toRecord();

        $this->assertSame(12, $record['id']);
        $this->assertSame(['latitude' => 50.0614, 'longitude' => 19.9366], $record['location']);
        $this->assertSame('/media/a1b2c3.jpg', $record['image']);
        $this->assertSame(2024, $record['inCollectionSince']);
        $this->assertSame('Moyogi', $record['style']);
        $this->assertTrue($record['editable']);
    }

    public function testToRecordWithoutPhotoUsesDefaultImage(): void
    {
        $record = Tree::fromRow(self::row(['photo_file' => null]))->toRecord();

        $this->assertNull($record['photoFile']);
        $this->assertStringNotContains('/media/', $record['image']);
        $this->assertMatches('~^/images/.+\.(jpe?g|png|webp)$~', $record['image']);
    }

    public function testToRecordNeedsBothCoordinatesForLocation(): void
    {
        $tree = new Tree(null, 3, 'Sosna', '', '', 'conifer', 'Chokkan', '', 1, null, new DateTimeImmutable(), 50.0, null);

        $this->assertNull($tree->toRecord()['location']);
        $this->assertNull($tree->toRecord()['id'], 'okaz przed zapisem nie ma numeru');
    }

    public function testWithDetailsKeepsIdentityAndPhotoUnlessReplaced(): void
    {
        $tree = Tree::fromRow(self::row());
        $data = [
            'name' => 'Nowa nazwa', 'commonName' => 'Klon', 'species' => 'Acer', 'category' => 'deciduous',
            'style' => 'Chokkan', 'pot' => '', 'age' => 5, 'latitude' => null, 'longitude' => null,
        ];

        $kept = $tree->withDetails($data);
        $this->assertSame(12, $kept->id);
        $this->assertSame('Nowa nazwa', $kept->name);
        $this->assertSame('a1b2c3.jpg', $kept->photoFile);
        $this->assertSame($tree->createdAt, $kept->createdAt);
        $this->assertNull($kept->toRecord()['location'], 'usunięte stanowisko');

        $this->assertSame('nowe.webp', $tree->withDetails($data, 'nowe.webp')->photoFile);
    }
}
