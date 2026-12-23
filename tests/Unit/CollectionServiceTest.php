<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\CollectionService;
use Tests\TestCase;

final class CollectionServiceTest extends TestCase
{
    public function testDetachTasksKeepsCustomTasksWithoutTree(): void
    {
        $state = CollectionService::detachTasks([
            'customTasks' => [
                ['id' => 'a', 'title' => 'Klon: przesadź', 'treeId' => 101],
                ['id' => 'b', 'title' => 'Sosna: drut', 'treeId' => 100],
                ['id' => 'c', 'title' => 'Kup ziemię'],
            ],
            'tasksDone' => [],
        ], 101);

        $this->assertSame([
            ['id' => 'a', 'title' => 'Klon: przesadź', 'treeId' => null],
            ['id' => 'b', 'title' => 'Sosna: drut', 'treeId' => 100],
            ['id' => 'c', 'title' => 'Kup ziemię'],
        ], $state['customTasks']);
    }

    public function testDetachTasksForgetsOnlyDoneTasksOfTheTree(): void
    {
        $state = CollectionService::detachTasks([
            'customTasks' => [],
            'tasksDone' => [
                '2026-05-04:water-101',
                '2026-05-04:mist-101',
                '2026-05-04:water-1',
                '2026-05-04:water-1101',
                '2026-05-04:feed',
                '2026-05-04:custom-0a1b2c3d4101',
            ],
        ], 101);

        $this->assertSame([
            '2026-05-04:water-1',
            '2026-05-04:water-1101',
            '2026-05-04:feed',
            '2026-05-04:custom-0a1b2c3d4101',
        ], $state['tasksDone']);
    }
}
