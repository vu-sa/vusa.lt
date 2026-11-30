<?php

namespace App\Support;

class TreeOutline
{
    /** @var list<array{0: float, 1: float}>|null the drawing's outline; a shipped file that never changes while the app runs */
    private static ?array $points = null;

    public static function contains(float $x, float $y): bool
    {
        if (! is_finite($x) || ! is_finite($y) || $x < 0 || $x > 1 || $y < 0 || $y > 1) {
            return false;
        }

        $points = self::$points ??= json_decode(file_get_contents(base_path('resources/js/Features/Admin/Seasons/tree/treeOutline.json')), true, flags: JSON_THROW_ON_ERROR);
        $inside = false;

        for ($i = 0, $j = count($points) - 1; $i < count($points); $j = $i++) {
            [$xi, $yi] = $points[$i];
            [$xj, $yj] = $points[$j];
            $cross = ($x - $xi) * ($yj - $yi) - ($y - $yi) * ($xj - $xi);

            if (abs($cross) < 1e-10 && $x >= min($xi, $xj) && $x <= max($xi, $xj)
                && $y >= min($yi, $yj) && $y <= max($yi, $yj)) {
                return true;
            }

            if (($yi > $y) !== ($yj > $y) && $x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
