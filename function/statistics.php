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
    $counts = array_fill(1, 12, 0);
    $n = 0;
    $mean = $sumSquares = 0.0;
    foreach ($lines as $line) {
        if (!is_numeric($line) || !is_finite((float) $line) || $line < 0) {
            continue;
        }
        $seconds = (float) $line;
        $counts[etbTimeBin($seconds)]++;
        // Однопроходная выборочная дисперсия без хранения всего лога.
        $delta = $seconds - $mean;
        $mean += $delta / ++$n;
        $sumSquares += $delta * ($seconds - $mean);
    }
    $result = ['averageValue' => round($mean, 2), 'standardDeviation' =>
        $n > 1 ? round(sqrt(max(0, $sumSquares / ($n - 1))), 2) : 0, 'resultCount' => $n,
        'totalSeconds' => round($mean * $n, 3)];
    foreach ($counts as $i => $count) {
        $result[sprintf('workingTime_%02d', $i)] = $count;
        $result[sprintf('frequencyRange_%02d', $i)] = $n ? round(100 * $count / $n, 2) : 0;
    }
    return $result;
}

// Старый журнал хранит только отметки времени без типа события.
// Считаем последовательные пары, не выдавая неполный журнал за полную игру.
function etbMonitoringDuration(array $times): ?int
{
    if (!$times || count($times) % 2 !== 0) {
        return null;
    }
    $duration = 0;
    $previous = null;
    foreach ($times as $i => $value) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
        if (!$date || $date->format('Y-m-d H:i:s') !== $value) {
            return null;
        }
        $stamp = $date->getTimestamp();
        if ($previous !== null && $stamp < $previous) {
            return null;
        }
        if ($i % 2 === 1) {
            $duration += $stamp - $previous;
        }
        $previous = $stamp;
    }
    return $duration;
}
