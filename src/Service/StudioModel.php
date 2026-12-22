<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Zapisany model drzewka ze Studia: punkty na zdjęciu (`sketch`), model odczytany ze zdjęcia (`base`) i po formowaniu (`now`).
 * Liczy go przeglądarka (`studio-vision.js`, `studio-workshop.js`), więc serwer przepuszcza tylko znane pola i liczby w granicach.
 */
final class StudioModel
{
    public const MAX_BYTES = 160_000;
    public const MAX_BRANCHES = 60; // drzewko bez liści ma osobno każdą gałązkę
    public const LEAVES = ['pine', 'scale', 'broad', 'maple'];
    private const MAX_POINTS = 10;

    /** @return array<string, mixed>|null `null`, gdy dane nie opisują drzewka */
    public static function normalize(mixed $data): ?array
    {
        if (!is_array($data) || !is_string($data['photo'] ?? null) || preg_match('#^/(media|images)/[A-Za-z0-9_-]+\.[a-z0-9]{2,5}$#', $data['photo']) !== 1) {
            return null;
        }

        $sketch = self::sketch($data['sketch'] ?? null);
        $base = self::model($data['base'] ?? null);
        $now = self::model($data['now'] ?? null);
        if ($sketch === null || $base === null || $now === null || array_column($base['branches'], 'n') !== array_column($now['branches'], 'n')) {
            return null;
        }

        return ['photo' => $data['photo'], 'sketch' => $sketch, 'base' => $base, 'now' => $now];
    }

    /** @return array<string, mixed>|null */
    private static function sketch(mixed $data): ?array
    {
        $trunk = is_array($data) ? self::points($data['trunk'] ?? null, 2, -1.0, 2.0) : null;
        $pot = is_array($data) ? self::numbers($data['pot'] ?? null, ['x' => [-1, 2], 'y' => [-1, 2], 'w' => [0.01, 2], 'h' => [0.01, 2]]) : null;
        $width = is_array($data) ? self::number($data['width'] ?? null, 0.002, 1) : null;
        if ($trunk === null || $pot === null || $width === null || !is_array($data['pads'] ?? null) || count($data['pads']) > self::MAX_BRANCHES) {
            return null;
        }

        $shoots = self::shoots($data['shoots'] ?? null);
        if ($shoots === null || ($shoots === [] && $data['pads'] === [])) {
            return null;
        }

        $pads = [];
        foreach ($data['pads'] as $pad) {
            $clean = self::numbers($pad, ['x' => [-1, 2], 'y' => [-1, 2], 'rx' => [0.005, 1], 'ry' => [0.005, 1]]);
            if ($clean === null) {
                return null;
            }
            $pads[] = $clean;
        }

        $sketch = ['trunk' => $trunk, 'width' => $width, 'pads' => $pads, 'pot' => $pot];
        if ($shoots === []) {
            return $sketch;
        }
        // Promień pnia w jego punktach; bez niego model użyje domyślnego zwężania.
        $girths = is_array($data['girths'] ?? null) ? array_map(static fn (mixed $value): ?float => self::number($value, 0, 0.3), array_values($data['girths'])) : [];
        if (count($girths) === count($trunk) && !in_array(null, $girths, true)) {
            $sketch['girths'] = $girths;
        }

        return $sketch + ['shoots' => $shoots];
    }

    /**
     * Gałązki drzewka bez liści: linia punktów [x, y, promień] i numer wcześniejszej gałązki, z której wyrastają (-1 = z pnia).
     *
     * @return list<array{parent: int, line: list<list<float>>}>|null
     */
    private static function shoots(mixed $data): ?array
    {
        if ($data === null) {
            return [];
        }
        if (!is_array($data) || count($data) > self::MAX_BRANCHES) {
            return null;
        }

        $shoots = [];
        foreach (array_values($data) as $index => $shoot) {
            $line = is_array($shoot) ? self::points($shoot['line'] ?? null, 3, 0.0, 1.0) : null;
            $parent = is_array($shoot) ? ($shoot['parent'] ?? null) : null;
            if ($line === null || !is_int($parent) || $parent < -1 || $parent >= $index) {
                return null;
            }
            $shoots[] = ['parent' => $parent, 'line' => $line];
        }

        return $shoots;
    }

    /** @return array<string, mixed>|null */
    private static function model(mixed $data): ?array
    {
        if (!is_array($data) || !in_array($data['leaf'] ?? null, self::LEAVES, true) || !is_array($data['branches'] ?? null) || !is_array($data['colors'] ?? null)) {
            return null;
        }

        $numbers = self::numbers($data, ['lean' => [-45, 45], 'width' => [0.005, 0.4]]);
        $trunk = self::points($data['trunk'] ?? null, 3, -4.0, 4.0);
        $pot = self::numbers($data['pot'] ?? null, ['x' => [-4, 4], 'y' => [-4, 4], 'w' => [0.01, 4], 'h' => [0.01, 4]]);
        $foliage = self::points($data['colors']['foliage'] ?? null, 3, 0.0, 255.0);
        $wood = self::points([$data['colors']['bark'] ?? null, $data['colors']['pot'] ?? null], 3, 0.0, 255.0);
        $count = count($data['branches']);
        if ($numbers === null || $trunk === null || $pot === null || $foliage === null || count($foliage) !== 3 || $wood === null || $count === 0 || $count > self::MAX_BRANCHES) {
            return null;
        }

        $branches = [];
        foreach ($data['branches'] as $branch) {
            $clean = self::numbers($branch, [
                'n' => [1, self::MAX_BRANCHES], 'at' => [0, 1], 'x' => [-4, 4], 'y' => [-4, 4], 'z' => [-4, 4],
                'rx' => [0.005, 2], 'ry' => [0.005, 2], 'rz' => [0.005, 2], 'density' => [0.1, 1],
            ]);
            if ($clean === null || isset($branches[(int) $clean['n']])) {
                return null;
            }
            $n = (int) $clean['n'];
            $branches[$n] = ['n' => $n] + $clean + [
                'apex' => ($branch['apex'] ?? false) === true,
                'jin' => ($branch['jin'] ?? false) === true,
                'cut' => ($branch['cut'] ?? false) === true,
            ];
            if (isset($branch['line'])) {
                $line = self::points($branch['line'], 4, -4.0, 4.0);
                $parent = $branch['parent'] ?? 0;
                if ($line === null || !is_int($parent) || $parent < 0 || $parent >= $n) {
                    return null;
                }
                $branches[$n] += ['parent' => $parent, 'line' => $line, 'keep' => self::number($branch['keep'] ?? 1, 0.2, 1) ?? 1.0,
                    'tilt' => self::number($branch['tilt'] ?? 0, -90, 90) ?? 0.0, 'spin' => self::number($branch['spin'] ?? 0, -90, 90) ?? 0.0];
            }
        }

        return ['v' => 1, 'leaf' => $data['leaf'], 'bare' => ($data['bare'] ?? false) === true] + $numbers + [
            'colors' => ['foliage' => $foliage, 'bark' => $wood[0], 'pot' => $wood[1]],
            'trunk' => $trunk,
            'pot' => $pot + ['oval' => ($data['pot']['oval'] ?? false) === true],
            'branches' => array_values($branches),
        ];
    }

    private static function number(mixed $value, float $min, float $max): ?float
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value) ? round(min($max, max($min, (float) $value)), 4) : null;
    }

    /**
     * @param array<string, array{0: int|float, 1: int|float}> $limits
     * @return array<string, float>|null
     */
    private static function numbers(mixed $data, array $limits): ?array
    {
        $clean = [];
        foreach ($limits as $key => [$min, $max]) {
            $value = is_array($data) ? self::number($data[$key] ?? null, $min, $max) : null;
            if ($value === null) {
                return null;
            }
            $clean[$key] = $value;
        }

        return $clean;
    }

    /** @return list<list<float>>|null */
    private static function points(mixed $data, int $axes, float $min, float $max): ?array
    {
        if (!is_array($data) || count($data) < 2 || count($data) > self::MAX_POINTS) {
            return null;
        }

        $points = [];
        foreach (array_values($data) as $point) {
            $clean = is_array($point) ? self::numbers(array_values($point), array_fill(0, $axes, [$min, $max])) : null;
            if ($clean === null) {
                return null;
            }
            $points[] = array_values($clean);
        }

        return $points;
    }
}
