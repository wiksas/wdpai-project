<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;
use PDOStatement;

/**
 * Zastępstwo bazy dla repozytoriów (klasy `final` przyjmujące PDO): zamiast PostgreSQL odpowiada funkcja testu.
 * `$answer(sql, parametry)` zwraca to, co oddałby `fetchColumn()`; każde zapytanie trafia do `$queries`.
 */
final class FakePdo extends PDO
{
    /** @var list<array{sql: string, params: array<string, mixed>}> */
    public array $queries = [];

    /** @var callable(string, array<string, mixed>): mixed */
    private $answer;

    /**
     * @param callable(string, array<string, mixed>): mixed $answer
     */
    public function __construct(callable $answer)
    {
        parent::__construct('sqlite::memory:');
        $this->answer = $answer;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new FakeStatement($this, $query);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function run(string $sql, array $params): mixed
    {
        $this->queries[] = ['sql' => $sql, 'params' => $params];

        return ($this->answer)($sql, $params);
    }
}
