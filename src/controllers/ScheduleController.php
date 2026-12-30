<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\ScheduleService;
use App\Support\PolishDate;

class ScheduleController extends AppController
{
    /** Limit własnych zadań konta; obowiązuje też kroki dodawane z Kliniki i Studia. */
    public const MAX_CUSTOM_TASKS = 100;

    // Obsługa trasy: GET /schedule?date=YYYY-MM-DD, harmonogram zabiegów i zadań
    public function index(): void
    {
        $user = $this->requireLogin();
        $today = PolishDate::today();
        $selected = PolishDate::parse((string) ($_GET['date'] ?? '')) ?? $today;

        $state = $this->states()->get($user['id']);
        $tasks = $this->schedule()->tasksFor($user['id'], $selected, $state);
        $progress = $this->progress($selected, $tasks);

        $this->render('schedule', [
            'pageTitle' => $this->t('schedule.page_title'),
            'activeNav' => 'schedule',
            'today' => $today,
            'selected' => $selected,
            'isToday' => $selected->format('Y-m-d') === $today->format('Y-m-d'),
            'week' => $this->schedule()->week($user['id'], $selected, $state),
            'tasks' => $tasks,
            'summary' => $progress['summary'],
            'urgentCount' => $progress['urgent'],
            'sekki' => $this->schedule()->sekki($selected),
            'window' => $this->schedule()->window($today),
            'upcoming' => $this->schedule()->upcoming($user['id'], $state),
            'tip' => $this->schedule()->tip($selected),
            'legend' => $this->schedule()->typeLabels(),
            'trees' => $this->collection()->all($user['id']),
        ]);
    }

    // Obsługa trasy: POST /schedule/tasks/done — oznacz zadanie jako wykonane / niewykonane
    public function done(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $id = (string) ($_POST['id'] ?? '');
        $date = PolishDate::parse((string) ($_POST['date'] ?? ''));
        $done = ($_POST['done'] ?? '') === '1';

        if ($date === null || !str_starts_with($id, $date->format('Y-m-d') . ':')) {
            $this->respond($this->t('schedule.messages.invalid_task'), '/schedule', [], false, 422);
        }

        // Przyjmujemy tylko zadania, które naprawdę istnieją tego dnia (id nie może być dowolnym tekstem).
        $known = array_column($this->schedule()->tasksFor($user['id'], $date, $this->states()->get($user['id'])), 'id');
        if (!in_array($id, $known, true)) {
            $this->respond($this->t('schedule.messages.task_not_found'), '/schedule', [], false, 404);
        }

        $state = $this->states()->update($user['id'], static function (array $state) use ($id, $done): array {
            $list = array_values(array_diff($state['tasksDone'], [$id]));
            if ($done) {
                $list[] = $id;
            }
            $state['tasksDone'] = array_slice($list, -500);

            return $state;
        });

        $this->respond(
            $done ? $this->t('schedule.messages.task_done') : $this->t('schedule.messages.task_restored'),
            '/schedule?date=' . $date->format('Y-m-d'),
            [
                'done' => $done,
                ...$this->progress($date, $this->schedule()->tasksFor($user['id'], $date, $state)),
                'week' => $this->schedule()->week($user['id'], $date, $state)['days'],
                'unread' => $this->notifications()->forUser($user['id'])['unread'],
            ],
        );
    }

    // Obsługa trasy: POST /schedule/tasks — dodaj własny zabieg lub przypomnienie (`tree`: opcjonalny okaz z kolekcji)
    public function store(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $title = trim((string) ($_POST['title'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));
        $time = trim((string) ($_POST['time'] ?? ''));
        $type = (string) ($_POST['type'] ?? ScheduleService::TYPE_CARE);
        $date = PolishDate::parse(is_string($_POST['date'] ?? null) ? $_POST['date'] : null);
        if ($date === null) {
            $this->respond($this->t('schedule.messages.date'), '/schedule', [], false, 422);
        }
        $back = '/schedule?date=' . $date->format('Y-m-d');

        if (mb_strlen($title) < 3 || mb_strlen($title) > 80) {
            $this->respond($this->t('schedule.messages.title_length'), $back, [], false, 422);
        }

        if (mb_strlen($note) > 240 || !isset(ScheduleService::TYPE_TONES[$type])) {
            $this->respond($this->t('schedule.messages.note_type'), $back, [], false, 422);
        }

        $treeId = null;
        $treeField = $_POST['tree'] ?? '';
        if ($treeField !== '') {
            $treeId = is_string($treeField) && ctype_digit($treeField) ? $this->collection()->find($user['id'], (int) $treeField)['id'] ?? null : null;
            if ($treeId === null) {
                $this->respond($this->t('schedule.messages.tree'), $back, [], false, 422);
            }
        }

        if ($time !== '' && preg_match(ScheduleService::TIME_PATTERN, $time) !== 1) {
            $this->respond($this->t('schedule.add.time_bad'), $back, [], false, 422);
        }
        $time = $time !== '' ? $time : 'Cały dzień';

        if (count($this->states()->get($user['id'])['customTasks']) >= self::MAX_CUSTOM_TASKS) {
            $this->respond($this->t('schedule.messages.limit'), $back, [], false, 422);
        }

        $id = bin2hex(random_bytes(6));
        $this->states()->update($user['id'], static function (array $state) use ($id, $title, $note, $time, $type, $date, $treeId): array {
            $state['customTasks'][] = [
                'id' => $id,
                'title' => $title,
                'note' => $note,
                'time' => $time,
                'type' => $type,
                'date' => $date->format('Y-m-d'),
                'treeId' => $treeId,
            ];

            return $state;
        });

        $this->respond($this->t('schedule.messages.added', ['title' => $title]), $back, ['reload' => true, 'task' => $date->format('Y-m-d') . ':custom-' . $id]);
    }

    // Obsługa trasy: POST /schedule/tasks/delete — usuń własny zabieg
    public function delete(): void
    {
        $user = $this->requireLogin();
        $this->requireCsrf();

        $taskId = (string) ($_POST['task'] ?? '');
        $date = PolishDate::parse((string) ($_POST['date'] ?? '')) ?? PolishDate::today();
        $back = '/schedule?date=' . $date->format('Y-m-d');

        $removed = false;
        $this->states()->update($user['id'], static function (array $state) use ($taskId, &$removed): array {
            $before = count($state['customTasks']);
            $state['customTasks'] = array_values(array_filter($state['customTasks'], static fn (array $t): bool => ($t['id'] ?? '') !== $taskId));
            $removed = count($state['customTasks']) < $before;

            return $state;
        });

        $this->respond($removed ? $this->t('schedule.messages.deleted') : $this->t('schedule.messages.not_found'), $back, ['reload' => true], $removed, 404);
    }

    /**
     * @param list<array<string, mixed>> $tasks zadania dnia
     * @return array{open: int, total: int, urgent: int, summary: string}
     */
    private function progress(\DateTimeImmutable $date, array $tasks): array
    {
        $open = array_filter($tasks, static fn (array $t): bool => !$t['done']);
        $total = count($tasks);
        $done = $total - count($open);

        return [
            'open' => count($open),
            'total' => $total,
            'urgent' => count(array_filter($open, static fn (array $t): bool => $t['urgent'])),
            'summary' => $this->t('schedule.summary.total', ['date' => PolishDate::full($date), 'count' => $total])
                . ($done > 0 ? $this->t('schedule.summary.done', ['done' => $done]) : ''),
        ];
    }
}
