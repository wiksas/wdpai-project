<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UserStateRepository;
use App\Support\PolishDate;

/**
 * Powiadomienia pod dzwonkiem wyliczane z kolekcji i harmonogramu; w stanie użytkownika są tylko id przeczytanych.
 * Id zawiera datę lub status, więc ta sama sytuacja zgłasza się ponownie następnego dnia.
 */
final class NotificationService
{
    public function __construct(
        private readonly CollectionService $collection,
        private readonly ScheduleService $schedule,
        private readonly UserStateRepository $states,
        private readonly Translator $translator = new Translator(),
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, unread: int}
     */
    public function forUser(int $userId): array
    {
        $state = $this->states->get($userId);
        $read = $state['notificationsRead'];
        $today = PolishDate::today();
        $todayKey = $today->format('Y-m-d');
        $items = [];

        foreach ($this->collection->all($userId) as $tree) {
            if ($tree['status'] === 'critical') {
                $items[] = $this->item("critical-{$tree['id']}-{$todayKey}", 'critical', 'water_drop', $this->t('critical.title', ['name' => $tree['name']]), $this->t('critical.text', ['moisture' => $tree['moisture'], 'alert' => mb_strtolower((string) $tree['alert']['title'])]), $this->t('when.urgent'), '/collection/' . $tree['id'], $read, 1);
            } elseif ($tree['status'] === 'attention') {
                $items[] = $this->item("attention-{$tree['id']}-{$todayKey}", 'warning', 'humidity_low', $this->t('attention.title', ['name' => $tree['name']]), $this->t('attention.text', ['alert' => (string) $tree['alert']['title'], 'moisture' => $tree['moisture']]), $this->t('when.today'), '/collection/' . $tree['id'], $read, 2);
            }

            if ($tree['care'] !== null) {
                $items[] = $this->item("wire-{$tree['id']}-{$todayKey}", 'info', 'cable', $this->t('wire.title', ['name' => $tree['name']]), $this->t('wire.text', ['care' => (string) $tree['care']['title']]), $this->t('when.thisWeek'), '/collection/' . $tree['id'], $read, 4);
            }
        }

        $tasks = $this->schedule->tasksFor($userId, $today, $state);
        $open = array_values(array_filter($tasks, static fn (array $t): bool => !$t['done']));
        if ($open !== []) {
            $count = count($open);
            $items[] = $this->item("tasks-{$todayKey}-{$count}", 'task', 'event_available', $this->t('tasks.title', ['count' => $count]), $this->t('tasks.text', ['task' => $open[0]['title']]), $this->t('when.today'), '/schedule', $read, 3);
        } elseif ($tasks !== []) {
            $items[] = $this->item("tasks-done-{$todayKey}", 'success', 'task_alt', $this->t('tasksDone.title'), $this->t('tasksDone.text'), $this->t('when.today'), '/schedule', $read, 6);
        }

        $window = $this->schedule->window($today);
        // Klucz okna nie zależy od języka, więc przeczytane powiadomienie zostaje przeczytane po zmianie języka.
        $windowKey = md5((string) $window['key']);
        $items[] = $this->item("window-{$windowKey}-{$window['state']}", 'info', 'hourglass_bottom', $window['title'], $window['text'], $this->t($window['days'] <= 7 ? 'when.soon' : 'when.season'), '/studio', $read, 5);

        $sekki = $this->schedule->sekki($today);
        $items[] = $this->item('sekki-' . $sekki['number'] . '-' . $today->format('Y'), 'info', 'wb_twilight', $this->t('sekki.title', ['romaji' => $sekki['romaji'], 'kanji' => $sekki['kanji']]), $this->t('sekki.text', ['name' => $sekki['name'], 'blurb' => $sekki['blurb']]), $this->t('when.season'), '/schedule', $read, 7);

        usort($items, static fn (array $a, array $b): int => [$a['read'], $a['order']] <=> [$b['read'], $b['order']]);

        return [
            'items' => $items,
            'unread' => count(array_filter($items, static fn (array $i): bool => !$i['read'])),
        ];
    }

    /**
     * Oznacza jako przeczytane jedno powiadomienie (`$id`) albo wszystkie bieżące (`$id === null`).
     */
    public function markRead(int $userId, ?string $id): void
    {
        $ids = $id !== null ? [$id] : array_column($this->forUser($userId)['items'], 'id');

        $this->states->update($userId, static function (array $state) use ($ids): array {
            // Lista nie rośnie bez końca: zostawiamy ostatnie 200 identyfikatorów.
            $state['notificationsRead'] = array_slice(array_values(array_unique([...$state['notificationsRead'], ...$ids])), -200);

            return $state;
        });
    }

    /**
     * @param array<string, string|int|float> $params
     */
    private function t(string $key, array $params = []): string
    {
        return $this->translator->t('app.notifications.' . $key, $params);
    }

    /**
     * @param list<string> $read
     * @return array<string, mixed>
     */
    private function item(string $id, string $tone, string $icon, string $title, string $text, string $when, string $href, array $read, int $order): array
    {
        return [
            'id' => $id,
            'tone' => $tone,
            'icon' => $icon,
            'title' => $title,
            'text' => $text,
            'when' => $when,
            'href' => $href,
            'read' => in_array($id, $read, true),
            'order' => $order,
        ];
    }
}
