<?php
declare(strict_types=1);

final class CoordinateParser
{
    /** Координаты храним в порядке широта, долгота. */
    private array $points = [];

    public function points(): array
    {
        return array_values($this->points);
    }

    private function add(string $lat, string $lon): bool
    {
        $pair = [];
        foreach ([$lat,$lon] as $i=>$value) {
            $value = str_replace(',', '.', trim($value));
            if (!preg_match('/^[+-]?\d{1,3}(?:\.\d{1,15})?$/D', $value) ||
                abs((float)$value) > ($i ? 180 : 90)) return false;
            $value = ltrim($value, '+');
            $pair[] = (float)$value == 0 ? '0' : $value;
        }
        $key = sprintf('%.9F,%.9F', ...$pair);
        $this->points[$key] ??= $pair;
        return true;
    }

    public function link(string $url): void
    {
        $url = rawurldecode($url);
        $pair = '([+-]?\d{1,3}(?:\.\d+)?)\s*,\s*([+-]?\d{1,3}(?:\.\d+)?)(?![\d.])';
        if (preg_match('~^geo:'.$pair.'~i', $url, $m)) {
            $this->add($m[1],$m[2]);
            return;
        }
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        if (preg_match('~(?:^|\.)(?:yandex\.(?:ru|by|kz|com|uz|eu)|ya\.ru)$~D',$host)) {
            // У Яндекса pt и ll записаны в обратном порядке. Маркер важнее центра.
            foreach (['pt','whatshere\\[point\\]','ll'] as $name) {
                if (preg_match('~[?&]'.$name.'='.$pair.'~i',$url,$m)) {
                    $this->add($m[2],$m[1]);
                    return;
                }
            }
        }
        if (preg_match('~(?:^|\.)google\.(?:com|[a-z]{2}|co\.uk|com\.ua)$~D',$host)
            && preg_match('~!3d([+-]?[\d.]+)!4d([+-]?[\d.]+)~',$url,$m)) {
            $this->add($m[1],$m[2]);
        } elseif (preg_match('~(?:^|\.)(?:google\.(?:com|[a-z]{2}|co\.uk|com\.ua)|yandex\.[a-z]+)$~D',$host)
            && preg_match('~(?:[?&](?:q|query|text|destination)=|/@)'.$pair.'~i',$url,$m)) {
            $this->add($m[1],$m[2]);
        }
    }

    public function scan(string $text): bool
    {
        $visible = false;
        $text = str_replace(["\u{00a0}", "\u{202f}", '−', 'º', '′', '’', '″'], [' ',' ','-','°',"'","'",'"'], $text);
        $text = preg_replace_callback('~(?:https?://|geo:)[^\s<>"]+~iu', function ($m) {
            $this->link($m[0]);
            return ' | ';
        }, $text);
        $text = preg_replace(['~с\.\s*ш\.~iu','~ю\.\s*ш\.~iu','~в\.\s*д\.~iu','~з\.\s*д\.~iu'], ['N','S','E','W'], $text);
        // Запись навигаторов N 53 12.345 E 019 45.678 без символов минут.
        $text = preg_replace('~\b([NSEW])\h*(\d{1,3})(?:\h*°\h*|\h+)(\d{1,2}[.,]\d+)(?![\d\']|[\h]*\')~iu',
            "$1$2°$3'", $text);
        // Градусы с минутами (и секундами), либо десятичные градусы.
        $angle = <<<'RX'
[+-]?\d{1,3}\s*°\s*\d{1,2}(?:[.,]\d+)?\s*'(?:\s*\d{1,2}(?:[.,]\d+)?\s*")?
RX;
        $angle = "(?:$angle|[+-]?\\d{1,3}[.,]\\d{3,15}\\h*°?)";
        $rx = '~(?<![\pL\d.,+\-])([NS])?\h*('.$angle.')\h*([NS])?(?:\s*[,;/]\s*|\s+)([EW])?\h*('.$angle.')\h*([EW])?(?![\pL\d]|[.,]\d)~iu';
        preg_match_all($rx,$text,$matches,PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        foreach ($matches as $m) {
            $lat = self::degrees($m[2], $m[1], $m[3]);
            $lon = self::degrees($m[5], $m[4], $m[6]);
            if ($lat !== null && $lon !== null && $this->add($lat,$lon)) $visible = true;
        }
        return $visible;
    }

    private static function degrees(string $value, ?string $before, ?string $after): ?string
    {
        if ($before && $after) return null;
        $side = strtoupper($before ?? $after ?? '');
        if ($side && str_contains('+-',$value[0])) return null;
        $sign = $value[0] === '-' || in_array($side,['S','W'],true) ? '-' : '';
        $value = str_replace(',','.',ltrim($value,'+-'));
        preg_match_all('/\d+(?:\.\d+)?/', $value,$m);
        $numbers = $m[0];
        if (count($numbers) === 1) return $sign.$numbers[0];
        if ($numbers[1] >= 60 || ($numbers[2] ?? 0) >= 60 ||
            (isset($numbers[2]) && str_contains($numbers[1],'.'))) return null;
        $decimal = $numbers[0] + $numbers[1]/60 + ($numbers[2] ?? 0)/3600;
        return $sign.rtrim(rtrim(sprintf('%.10F',$decimal),'0'),'.');
    }

    public static function maps(array $point): array
    {
        [$lat,$lon] = $point;
        return [
            'Яндекс Карты'=>"https://yandex.ru/maps/?pt=$lon%2C$lat&ll=$lon%2C$lat&z=17",
            'Google Maps'=>"https://www.google.com/maps/search/?api=1&query=$lat%2C$lon",
        ];
    }
}
