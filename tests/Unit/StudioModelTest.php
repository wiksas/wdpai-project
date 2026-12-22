<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\StudioModel;
use Tests\TestCase;

final class StudioModelTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function data(): array
    {
        $branch = ['n' => 1, 'at' => 0.4, 'x' => -0.4, 'y' => 0.5, 'z' => 0.1, 'rx' => 0.2, 'ry' => 0.08, 'rz' => 0.16, 'density' => 1, 'apex' => false, 'jin' => false, 'cut' => false];
        $model = [
            'v' => 1,
            'leaf' => 'pine',
            'lean' => 0,
            'width' => 0.1,
            'colors' => ['foliage' => [[30, 60, 30], [60, 90, 50], [110, 140, 90]], 'bark' => [90, 70, 50], 'pot' => [80, 40, 30]],
            'trunk' => [[0, 0, 0], [0.05, 0.5, 0.01], [0, 0.9, 0]],
            'pot' => ['x' => 0, 'y' => 0, 'w' => 0.6, 'h' => 0.2],
            'branches' => [$branch, ['n' => 2, 'x' => 0.3, 'apex' => true] + $branch],
        ];

        return [
            'photo' => '/media/0a1b2c.jpg',
            'sketch' => ['trunk' => [[0.5, 0.8], [0.5, 0.2]], 'width' => 0.05, 'pads' => [['x' => 0.3, 'y' => 0.4, 'rx' => 0.1, 'ry' => 0.05]], 'pot' => ['x' => 0.5, 'y' => 0.8, 'w' => 0.4, 'h' => 0.1]],
            'base' => $model,
            'now' => $model,
        ];
    }

    public function testKeepsValidModel(): void
    {
        $data = self::data();
        $data['now']['branches'][0]['cut'] = true;
        $model = StudioModel::normalize($data);

        $this->assertSame('/media/0a1b2c.jpg', $model['photo']);
        $this->assertSame(true, $model['now']['branches'][0]['cut']);
        $this->assertSame(false, $model['base']['branches'][0]['cut']);
        $this->assertSame([0.05, 0.5, 0.01], $model['base']['trunk'][1]);
    }

    public function testDropsUnknownFieldsAndClampsNumbers(): void
    {
        $data = self::data();
        $data['extra'] = '<script>';
        $data['now']['note'] = 'x';
        $data['now']['lean'] = 900;
        $model = StudioModel::normalize($data);

        $this->assertSame(false, isset($model['extra']));
        $this->assertSame(false, isset($model['now']['note']));
        $this->assertSame(45.0, $model['now']['lean']);
    }

    public function testKeepsTwigsOfLeaflessTree(): void
    {
        $data = self::data();
        $data['sketch']['pads'] = [];
        $data['sketch']['shoots'] = [
            ['parent' => -1, 'line' => [[0.5, 0.5, 0.01], [0.3, 0.4, 0.005]]],
            ['parent' => 0, 'line' => [[0.4, 0.45, 0.005], [0.35, 0.3, 0.003]]],
        ];
        foreach (['base', 'now'] as $key) {
            $data[$key]['bare'] = true;
            $data[$key]['branches'][0] += ['parent' => 0, 'line' => [[0, 0.4, 0, 0.02], [-0.4, 0.5, 0.1, 0.01]]];
            $data[$key]['branches'][1] += ['parent' => 1, 'line' => [[-0.2, 0.45, 0, 0.01], [-0.3, 0.7, 0, 0.005]], 'keep' => 0.6];
        }
        $model = StudioModel::normalize($data);

        $this->assertSame(0, $model['sketch']['shoots'][1]['parent']);
        $this->assertSame(true, $model['now']['bare']);
        $this->assertSame(1, $model['now']['branches'][1]['parent']);
        $this->assertSame(0.6, $model['now']['branches'][1]['keep']);

        // Gałązka nie może wyrastać z samej siebie ani z późniejszej, bo model zapętliłby się przy rysowaniu.
        $loop = $data;
        $loop['now']['branches'][1]['parent'] = 2;
        $this->assertNull(StudioModel::normalize($loop));
        $loop = $data;
        $loop['sketch']['shoots'][0]['parent'] = 1;
        $this->assertNull(StudioModel::normalize($loop));
        $empty = $data;
        $empty['sketch']['shoots'] = [];
        $this->assertNull(StudioModel::normalize($empty));
    }

    public function testRejectsBrokenModels(): void
    {
        $cases = [
            'not an array' => 'model',
            'foreign photo' => ['photo' => 'https://example.com/a.jpg'] + self::data(),
            'path traversal' => ['photo' => '/media/../secret.jpg'] + self::data(),
            'missing sketch' => ['sketch' => null] + self::data(),
        ];
        $text = self::data();
        $text['now']['branches'][0]['x'] = 'left';
        $cases['text coordinate'] = $text;
        $many = self::data();
        $many['base']['branches'] = array_map(static fn (int $n): array => ['n' => $n] + $many['base']['branches'][0], range(1, 40));
        $cases['too many branches'] = $many;
        $other = self::data();
        array_pop($other['now']['branches']);
        $cases['different branches'] = $other;
        $twice = self::data();
        $twice['base']['branches'][1]['n'] = 1;
        $cases['repeated number'] = $twice;

        foreach ($cases as $case) {
            $this->assertNull(StudioModel::normalize($case));
        }
    }
}
