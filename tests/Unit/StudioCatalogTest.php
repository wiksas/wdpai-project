<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\StudioCatalog;
use DateTimeImmutable;
use Tests\TestCase;

final class StudioCatalogTest extends TestCase
{
    public function testNextDateStaysTodayInGoodMonth(): void
    {
        $catalog = new StudioCatalog();
        $today = new DateTimeImmutable('2026-01-18');

        $this->assertSame('2026-01-18', $catalog->nextDate('pine', 'prune', $today)->format('Y-m-d'));
    }

    public function testNextDateMovesToFirstDayOfNextGoodMonth(): void
    {
        $catalog = new StudioCatalog();

        $this->assertSame('2026-05-01', $catalog->nextDate('maple', 'wire', new DateTimeImmutable('2026-01-31'))->format('Y-m-d'));
        $this->assertSame('2027-03-01', $catalog->nextDate('pine', 'repot', new DateTimeImmutable('2026-12-15'))->format('Y-m-d'));
    }

    public function testEveryOperationHasAMonthForEverySpecies(): void
    {
        $catalog = new StudioCatalog();
        foreach (['pine', 'maple', 'juniper', 'azalea'] as $species) {
            foreach (StudioCatalog::OPERATIONS as $operation) {
                $this->assertSame(true, count($catalog->months($species)[$operation]) > 0);
            }
        }
    }

    public function testMatchesCollectionTreeToCalendarAndLeaf(): void
    {
        $catalog = new StudioCatalog();
        $tree = static fn (string $species, string $category): array => ['species' => $species, 'commonName' => '', 'category' => $category];

        $this->assertSame('pine', $catalog->speciesFor($tree('Picea abies', 'conifer')));
        $this->assertSame('juniper', $catalog->speciesFor($tree('Taxus baccata', 'conifer')));
        $this->assertSame('azalea', $catalog->speciesFor($tree('Rhododendron indicum', 'deciduous')));
        $this->assertSame('maple', $catalog->speciesFor($tree('Ulmus parvifolia', 'deciduous')));
        $this->assertSame('scale', $catalog->leafFor($tree('Juniperus chinensis', 'conifer')));
        $this->assertSame('broad', $catalog->leafFor($tree('Ulmus parvifolia', 'deciduous')));
        $this->assertSame('maple', $catalog->leafFor($tree('Acer palmatum', 'deciduous')));
    }
}
