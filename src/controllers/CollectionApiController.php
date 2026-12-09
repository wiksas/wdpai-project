<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Kolekcja zalogowanego użytkownika jako JSON dla `fetch` (wyszukiwarka okazów, podgląd okazu).
 * Tylko odczyt, więc bez CSRF; json() wysyła `Cache-Control: no-store`, bo dane należą do sesji.
 */
class CollectionApiController extends AppController
{
    private const MAX_QUERY = 60;
    private const DEFAULT_LIMIT = 6;
    private const MAX_LIMIT = 12;

    // Obsługa trasy: GET /api/collection?q=&limit=, okazy pasujące do frazy (to samo dopasowanie co filtr /collection)
    public function index(): void
    {
        $user = $this->apiUser();

        $query = $_GET['q'] ?? '';
        if (!is_string($query) || !mb_check_encoding($query, 'UTF-8')) {
            $this->json(['ok' => false, 'message' => 'Nieprawidłowa fraza wyszukiwania.'], 400);
        }
        $query = trim($query);
        if (mb_strlen($query) > self::MAX_QUERY) {
            $this->json(['ok' => false, 'message' => 'Fraza wyszukiwania może mieć najwyżej ' . self::MAX_QUERY . ' znaków.'], 400);
        }

        $limit = $_GET['limit'] ?? '';
        if ($limit === '') {
            $limit = self::DEFAULT_LIMIT;
        } elseif (is_string($limit) && ctype_digit($limit) && (int) $limit >= 1 && (int) $limit <= self::MAX_LIMIT) {
            $limit = (int) $limit;
        } else {
            $this->json(['ok' => false, 'message' => 'Limit wyników musi być liczbą od 1 do ' . self::MAX_LIMIT . '.'], 400);
        }

        $matches = $this->collection()->filter($this->collection()->all($user['id']), ['q' => $query]);

        $this->json([
            'ok' => true,
            'query' => $query,
            'total' => count($matches),
            'items' => array_map($this->item(...), array_slice($matches, 0, $limit)),
        ]);
    }

    // Obsługa trasy: GET /api/collection/{id}, jeden okaz z wilgotnością
    public function show(string $id): void
    {
        $user = $this->apiUser();

        if (!ctype_digit($id)) {
            $this->json(['ok' => false, 'message' => 'Nieprawidłowy identyfikator okazu.'], 400);
        }

        $tree = $this->collection()->find($user['id'], (int) $id);
        if ($tree === null) {
            $this->json(['ok' => false, 'message' => 'Okaz o podanym identyfikatorze nie istnieje w kolekcji.'], 404);
        }

        $this->json([
            'ok' => true,
            'item' => $this->item($tree),
            'moisture' => is_numeric($tree['moisture'] ?? null) ? (int) $tree['moisture'] : null,
        ]);
    }

    /**
     * Zalogowany użytkownik; gość dostaje JSON 401 także bez nagłówka `X-Requested-With` (to adres API, nie strona).
     *
     * @return array<string, mixed>
     */
    private function apiUser(): array
    {
        return $this->auth()->currentUser()
            ?? $this->json(['ok' => false, 'message' => 'Sesja wygasła. Zaloguj się ponownie.', 'redirect' => '/login'], 401);
    }

    /**
     * Pola okazu potrzebne listom w przeglądarce; bez alertów, historii i danych czujnika.
     *
     * @param array<string, mixed> $tree
     * @return array<string, mixed>
     */
    private function item(array $tree): array
    {
        return [
            'id' => (int) $tree['id'],
            'name' => (string) $tree['name'],
            'commonName' => (string) $tree['commonName'],
            'species' => (string) $tree['species'],
            'style' => (string) $tree['style'],
            'status' => (string) $tree['status'],
            'statusLabel' => (string) $tree['statusLabel'],
            // Czeka podlanie: ten sam warunek co przycisk „Zapisz podlanie” na karcie okazu.
            'thirsty' => $tree['action'] !== null && $tree['actionType'] === 'water',
            'url' => '/collection/' . (int) $tree['id'],
            'photo' => is_string($tree['image'] ?? null) && $tree['image'] !== '' ? $tree['image'] : null,
        ];
    }
}
