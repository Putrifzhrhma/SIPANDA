<?php

namespace App\Services;

/**
 * Exact Fisher-Jenks Natural Breaks classifier for 1D relative quantitative indicators (P6).
 */
class JenksClassifier
{
    /**
     * @param  array<int, float>  $values
     * @return array<int, array{kelas:int, min:float, max:float, count:int, label:string}>
     */
    public static function classify(array $values, int $numClasses = 5): array
    {
        $sorted = array_values(array_map('floatval', $values));
        sort($sorted);
        $n = count($sorted);
        if ($n === 0) {
            return [];
        }

        $k = min($numClasses, count(array_unique($sorted)));
        if ($k <= 1) {
            return [[
                'kelas' => 1,
                'min' => round($sorted[0], 2),
                'max' => round($sorted[$n - 1], 2),
                'count' => $n,
                'label' => self::fmt($sorted[0]) . ' – ' . self::fmt($sorted[$n - 1]),
            ]];
        }

        $lowerClassLimits = array_fill(0, $n + 1, array_fill(0, $k + 1, 0));
        $varianceCombinations = array_fill(0, $n + 1, array_fill(0, $k + 1, 0.0));

        for ($i = 1; $i <= $k; $i++) {
            $lowerClassLimits[1][$i] = 1;
            $varianceCombinations[1][$i] = 0.0;
            for ($j = 2; $j <= $n; $j++) {
                $varianceCombinations[$j][$i] = INF;
            }
        }

        for ($l = 2; $l <= $n; $l++) {
            $sum = 0.0;
            $sumSquares = 0.0;
            $w = 0.0;
            for ($m = 1; $m <= $l; $m++) {
                $lowerClassLimit = $l - $m + 1;
                $val = $sorted[$lowerClassLimit - 1];
                $w += 1.0;
                $sum += $val;
                $sumSquares += $val * $val;
                $variance = $sumSquares - ($sum * $sum) / $w;
                $i4 = $lowerClassLimit - 1;
                if ($i4 !== 0) {
                    for ($j = 2; $j <= $k; $j++) {
                        if ($varianceCombinations[$l][$j] >= ($variance + $varianceCombinations[$i4][$j - 1])) {
                            $lowerClassLimits[$l][$j] = $lowerClassLimit;
                            $varianceCombinations[$l][$j] = $variance + $varianceCombinations[$i4][$j - 1];
                        }
                    }
                }
            }
            $lowerClassLimits[$l][1] = 1;
            $varianceCombinations[$l][1] = $sumSquares - ($sum * $sum) / $w;
        }

        // Reconstruct 0-based start/end indices for each class
        $ranges = array_fill(1, $k, [0, 0]);
        $kClass = $n;
        for ($j = $k; $j >= 1; $j--) {
            $start1 = (int) $lowerClassLimits[$kClass][$j];
            $ranges[$j] = [$start1 - 1, $kClass - 1];
            $kClass = $start1 - 1;
        }

        $classes = [];
        for ($c = 1; $c <= $k; $c++) {
            [$iStart, $iEnd] = $ranges[$c];
            $minVal = $sorted[$iStart];
            $maxVal = $sorted[$iEnd];
            $count = $iEnd - $iStart + 1;
            $label = $count === 1
                ? self::fmt($minVal)
                : self::fmt($minVal) . ' – ' . self::fmt($maxVal);
            $classes[] = [
                'kelas' => $c,
                'min' => round($minVal, 2),
                'max' => round($maxVal, 2),
                'count' => $count,
                'label' => $label,
            ];
        }

        return $classes;
    }

    public static function assignClass(float $value, array $classes): int
    {
        foreach ($classes as $idx => $cls) {
            $isLast = ($idx === count($classes) - 1);
            if ($value <= $cls['max'] || $isLast) {
                return $cls['kelas'];
            }
        }

        return 1;
    }

    private static function fmt(float $val): string
    {
        return number_format($val, 2, ',', '.');
    }
}
