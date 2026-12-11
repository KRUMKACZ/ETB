<?php

// Границы интервалов соответствуют подписям графиков в tmp_statistic.php.
function etbTimeBin(float $seconds): int
{
    foreach ([0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1, 1.5, 2] as $i => $limit) {
        if ($seconds < $limit) {
            return $i + 1;
        }
    }
    return 12;
}

function etbStatistics(iterable $lines): array
{
    $counts = $rounded = array_fill(1, 12, 0);
    $n = 0;
    $mean = $sumSquares = 0.0;
    foreach ($lines as $line) {
        if (!is_numeric($line) || !is_finite((float) $line) || $line < 0) {
            continue;
        }
        $seconds = (float) $line;
        $counts[etbTimeBin($seconds)]++;
        $rounded[etbTimeBin(round($seconds, 1))]++;
        // Однопроходная выборочная дисперсия без хранения всего лога.
        $delta = $seconds - $mean;
        $mean += $delta / ++$n;
        $sumSquares += $delta * ($seconds - $mean);
    }
    $result = ['averageValue' => round($mean, 2), 'standardDeviation' =>
        $n > 1 ? round(sqrt(max(0, $sumSquares / ($n - 1))), 2) : 0, 'resultCount' => $n];
    foreach ($counts as $i => $count) {
        $result[sprintf('workingTime_%02d', $i)] = $count;
        $result[sprintf('frequencyRange_%02d', $i)] = $n ? round(100 * $rounded[$i] / $n, 2) : 0;
    }
    return $result;
}
