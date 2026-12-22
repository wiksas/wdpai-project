<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;
use PDOStatement;

/** Instrukcja z FakePdo: zbiera parametry i przy execute() pyta funkcję testu o wynik. */
final class FakeStatement extends PDOStatement
{
    /** @var array<string, mixed> */
    private array $params = [];
    private mixed $result = false;

    public function __construct(private readonly FakePdo $pdo, private readonly string $sql)
    {
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->params[ltrim((string) $param, ':')] = $value;

        return true;
    }

    public function execute(?array $params = null): bool
    {
        foreach ($params ?? [] as $name => $value) {
            $this->params[ltrim((string) $name, ':')] = $value;
        }
        $this->result = $this->pdo->run($this->sql, $this->params);

        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return $this->result;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return (array) $this->result;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->result;
    }
}
