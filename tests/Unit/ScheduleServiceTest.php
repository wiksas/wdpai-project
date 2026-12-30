<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\CollectionService;
use App\Service\ScheduleService;
use App\Support\PolishDate;
use Tests\TestCase;

final class ScheduleServiceTest extends TestCase
{
    /** Harmonogram bez bazy: kolekcję podajemy w parametrze, więc serwis kolekcji nie jest używany. */
    private function schedule(): ScheduleService
    {
        return new ScheduleService((new \ReflectionClass(CollectionService::class))->newInstanceWithoutConstructor());
    }

    /** @return array<string, mixed> */
    private function tree(int $id, string $name): array
    {
        return [
            'id' => $id, 'name' => $name, 'commonName' => 'Klon', 'species' => 'Acer palmatum', 'category' => 'deciduous',
            'status' => 'healthy', 'actionType' => 'water', 'ageLabel' => '10 lat', 'moisture' => 60, 'image' => '/images/' . $id . '.webp',
        ];
    }

    /** @return array<string, mixed> */
    private function task(string $id, ?int $treeId, string $date): array
    {
        return ['id' => $id, 'title' => 'Zabieg ' . $id, 'note' => '', 'time' => '10:00', 'type' => 'care', 'date' => $date, 'treeId' => $treeId];
    }

    public function testCustomTasksOfOneDayAreOrderedByHourThenAllDay(): void
    {
        $date = PolishDate::today()->modify('+3 days');
        $iso = $date->format('Y-m-d');
        $state = ['customTasks' => [
            ['time' => 'Cały dzień'] + $this->task('a', null, $iso),
            ['time' => '18:00'] + $this->task('b', null, $iso),
            ['time' => '08:00'] + $this->task('d', null, $iso),
            ['time' => '08:00'] + $this->task('c', null, $iso),
        ], 'tasksDone' => []];

        $custom = array_filter($this->schedule()->tasksFor(1, $date, $state, []), static fn (array $task): bool => !empty($task['custom']));

        $this->assertSame(['custom-c', 'custom-d', 'custom-b', 'custom-a'], array_column($custom, 'key'));
    }

    public function testImpossibleHourIsShownAsAllDay(): void
    {
        $date = PolishDate::today()->modify('+3 days');
        $shown = [];
        foreach (['00:00', '23:59', '24:00', '25:99', '12:60'] as $time) {
            $state = ['customTasks' => [['time' => $time] + $this->task('a', null, $date->format('Y-m-d'))], 'tasksDone' => []];
            $shown[$time] = array_column($this->schedule()->tasksFor(1, $date, $state, []), 'time', 'key')['custom-a'];
        }

        $this->assertSame(['00:00' => '00:00', '23:59' => '23:59', '24:00' => 'Cały dzień', '25:99' => 'Cały dzień', '12:60' => 'Cały dzień'], $shown);
    }

    public function testCustomTaskShowsPhotoAndNameOfItsTree(): void
    {
        $date = PolishDate::today()->modify('+3 days');
        $state = ['customTasks' => [$this->task('a', 101, $date->format('Y-m-d')), $this->task('b', null, $date->format('Y-m-d')), $this->task('c', 999, $date->format('Y-m-d'))], 'tasksDone' => []];

        $tasks = array_column($this->schedule()->tasksFor(1, $date, $state, [$this->tree(101, 'Momiji')]), null, 'key');

        $this->assertSame('/images/101.webp', $tasks['custom-a']['image']);
        $this->assertSame('Własny zabieg, Momiji', $tasks['custom-a']['meta']);
        // Bez drzewka albo z drzewkiem spoza kolekcji: sam zabieg, bez zdjęcia.
        $this->assertSame(null, $tasks['custom-b']['image']);
        $this->assertSame('Własny zabieg', $tasks['custom-b']['meta']);
        $this->assertSame('Własny zabieg', $tasks['custom-c']['meta']);
    }

    public function testUpcomingSkipsTasksAlreadyDone(): void
    {
        $iso = PolishDate::today()->modify('+3 days')->format('Y-m-d');
        $state = ['customTasks' => [$this->task('a', null, $iso), $this->task('b', null, $iso)], 'tasksDone' => []];
        $titles = fn (array $state): array => array_values(array_intersect(['Zabieg a', 'Zabieg b'], array_column($this->schedule()->upcoming(1, $state, 10, []), 'title')));

        $this->assertSame(['Zabieg a', 'Zabieg b'], $titles($state));
        $this->assertSame(['Zabieg b'], $titles(['tasksDone' => [$iso . ':custom-a']] + $state));
    }

    public function testUpcomingShowsNextDateOfRecurringTaskAlreadyDone(): void
    {
        $conifer = ['category' => 'conifer'] + $this->tree(102, 'Matsu');
        $mistDate = fn (array $done): string => array_column($this->schedule()->upcoming(1, ['customTasks' => [], 'tasksDone' => $done], 10, [$conifer]), 'iso', 'title')['Zraszanie korony: Matsu'] ?? '';

        $first = $mistDate([]);
        $this->assertTrue($first !== '');
        $this->assertTrue($mistDate([$first . ':mist-102']) > $first);
    }

    public function testForTreeAddsOnlyItsOwnLaterTasks(): void
    {
        $later = PolishDate::today()->modify('+40 days')->format('Y-m-d');
        $latest = PolishDate::today()->modify('+90 days')->format('Y-m-d');
        $state = [
            'customTasks' => [
                $this->task('latest', 101, $latest),
                $this->task('later', 101, $later),
                $this->task('other', 102, $later),
                $this->task('none', null, $later),
                $this->task('broken', 101, '2026-13-99'),
                $this->task('today', 101, PolishDate::today()->format('Y-m-d')),
            ],
            'tasksDone' => [],
        ];

        $days = $this->schedule()->forTree(1, 101, $state, trees: [$this->tree(101, 'Momiji'), $this->tree(102, 'Matsu')]);
        $laterDays = array_values(array_filter($days, static fn (array $day): bool => $day['isLater']));

        $this->assertSame([$later, $latest], array_column($laterDays, 'date'));
        $this->assertSame(['custom-later'], array_column($laterDays[0]['tasks'], 'key'));
        $this->assertTrue($days[0]['isToday'] && !$days[0]['isLater']);
        $this->assertTrue(in_array('custom-today', array_column($days[0]['tasks'], 'key'), true));
    }
}
