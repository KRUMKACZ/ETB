<?php
declare(strict_types=1);
require_once __DIR__.'/CoordinateParser.php';

final class TaskFormatter
{
    private string $html = '';
    private bool $complex = false;
    private array $images = [];
    private CoordinateParser $coordinates;
    private array $active = [];
    private int $nodes = 0;
    private array $hidden = [];
    private array $listNumbers = [];
    private const HIDDEN = '~(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*(?:hidden|collapse)|opacity\s*:\s*0(?:\.0+)?|font-size\s*:\s*0(?:px|em|%)?)\s*(?:!important\s*)?(?:;|$)~i';

    public function __construct(private string $original)
    {
        $this->coordinates = new CoordinateParser();
    }

    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function plain(string $html): string
    {
        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5,'UTF-8');
    }

    public static function format(string $source, string $url): array
    {
        $self = new self($url);
        $dom = new DOMDocument();
        $html = '<!doctype html><html><head><meta charset="utf-8"></head><body>'.$source.'</body></html>';
        if (strlen($source) > 2000000 ||
            !$dom->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            $self->complex = true;
        } else {
            // Обрабатываем только простые селекторы классов и ID, без выполнения CSS.
            foreach ($dom->getElementsByTagName('style') as $style) {
                preg_match_all('~([^{}]+)\{([^{}]*)\}~',$style->textContent,$rules,PREG_SET_ORDER);
                foreach ($rules as [, $selectors, $body]) {
                    if (!preg_match(self::HIDDEN,$body)) continue;
                    foreach (explode(',',$selectors) as $selector) {
                        $selector = trim($selector);
                        if (preg_match('/^[.#][\w-]+$/uD',$selector)) $self->hidden[$selector] = true;
                    }
                }
            }
            $self->walk($dom,0);
        }
        $body = self::compactLines($self->html);
        $self->coordinates->scan(self::plain($body));
        $images = array_keys($self->images);
        $notes = [];
        if ($self->complex) $notes[] = '⚠️ В оригинале есть особое оформление. Проверьте задание в движке.';
        if ($images) $notes[] = '🖼 Изображений — '.count($images).(count($images)>5 ? '. В альбоме первые 5.' : '');
        if ($body === '' && !$notes) $notes[] = 'Откройте оригинал в движке.';
        return ['html'=>$body,'notes'=>implode("\n",$notes),'images'=>$images,'points'=>$self->coordinates->points()];
    }

    // Пустые абзацы, отступы HTML и серии <br> не должны раздвигать текст.
    private static function compactLines(string $html): string
    {
        $result = '';
        $hasText = false;
        foreach (preg_split('/\R/u', $html) as $line) {
            if (preg_match('/^\h*$/uD', strip_tags($line))) {
                // На пустой строке могут открываться или закрываться теги форматирования.
                preg_match_all('/<[^>]+>/', $line, $tags);
                $result .= implode('', $tags[0]);
                continue;
            }
            if ($hasText) $result .= "\n";
            $result .= $line;
            $hasText = true;
        }
        return trim($result);
    }

    private function url(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url)>1800 || $url[0]==='#' || preg_match('~[\x00-\x20<>"\\\\]~',$url)) return null;
        if (str_starts_with($url,'//')) $url = 'https:'.$url;
        if (!preg_match('~^[a-z][a-z0-9+.-]*:~i',$url)) {
            $host = parse_url($this->original,PHP_URL_HOST);
            if (!$host) return null;
            $base = dirname((string)parse_url($this->original,PHP_URL_PATH));
            $path = $url[0]==='/' ? $url : rtrim($base,'/').'/'.$url;
            $segments = [];
            foreach (explode('/',$path) as $segment) {
                if ($segment === '..') array_pop($segments);
                elseif ($segment !== '.' && $segment !== '') $segments[] = $segment;
            }
            $url = 'https://'.$host.'/'.implode('/',$segments);
        }
        $p = parse_url($url);
        if (!in_array(strtolower($p['scheme'] ?? ''),['http','https'],true) || empty($p['host'])
            || isset($p['user']) || isset($p['pass']) || !filter_var($url,FILTER_VALIDATE_URL)) return null;
        return $url;
    }

    private function line(): void
    {
        if ($this->html !== '' && !str_ends_with($this->html,"\n")) $this->html .= "\n";
    }

    private function walk(DOMNode $node, int $depth): void
    {
        if (++$this->nodes > 30000 || $depth > 100) {
            $this->complex = true;
            return;
        }
        if ($node instanceof DOMText) {
            $this->html .= self::escape($node->data);
            return;
        }
        $name = strtolower($node->nodeName);
        if (in_array($name,['style','script','iframe','object','canvas','svg','video','audio','embed','template','noscript'],true)) {
            $this->complex = true;
            return;
        }
        if (!($node instanceof DOMElement) && !($node instanceof DOMDocument)) return;
        if ($name === 'head') {
            if ($node->getElementsByTagName('style')->length || $node->getElementsByTagName('link')->length) $this->complex = true;
            return;
        }
        if ($node instanceof DOMElement) {
            $style = $node->getAttribute('style');
            if ($style !== '' || $node->hasAttribute('class') || $name === 'table') $this->complex = true;
            foreach (preg_split('/\s+/', $node->getAttribute('class')) as $class) {
                if (isset($this->hidden['.'.$class])) return;
            }
            if ($node->hasAttribute('hidden') || isset($this->hidden['#'.$node->getAttribute('id')])
                || preg_match(self::HIDDEN,$style)) {
                $this->complex = true;
                return;
            }
        }
        if ($name === 'br') { $this->html .= "\n"; return; }
        if ($name === 'img') {
            $src = $this->url($node->getAttribute('data-src')) ?? $this->url($node->getAttribute('src'));
            if (!$src) { $this->complex = true; return; }
            $this->images[$src] ??= count($this->images)+1;
            $id = $this->images[$src];
            $label = trim($node->getAttribute('alt') ?: $node->getAttribute('title'));
            if ($label || $id <= 5) $this->html .= ' [Фото '.$id.($label ? ' · '.self::escape($label) : '').'] ';
            return;
        }
        $block = in_array($name,['p','div','li','ul','ol','tr','pre','blockquote','section','article','hr','h1','h2','h3','h4','h5','h6'],true);
        if ($block) $this->line();
        if ($name === 'ol') $this->listNumbers[$depth] = 0;
        if ($name === 'li') {
            if ($node->parentNode->nodeName === 'ol') {
                $this->html .= (++$this->listNumbers[$depth-1]).'. ';
            } else $this->html .= '• ';
        }
        if (($name === 'td' || $name === 'th') && !str_ends_with($this->html,"\n") && $this->html !== '') $this->html .= ' | ';
        $tag = match ($name) {
            'b','strong','th','h1','h2','h3','h4','h5','h6'=>'b',
            'i','em'=>'i','ins','u'=>'u','s','strike','del'=>'s','code','pre','a'=>$name,
            default=>'',
        };
        $attr = '';
        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            $this->coordinates->link($href);
            $link = $this->url($href);
            if (!$link) $tag = '';
            else $attr = ' href="'.htmlspecialchars($link,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'"';
        }
        if (isset($this->active[$tag]) || isset($this->active['pre']) || isset($this->active['code'])
            || ($this->active && in_array($tag,['pre','code'],true))) $tag = '';
        if ($tag !== '') {
            $this->active[$tag] = true;
            $this->html .= "<$tag$attr>";
        }
        foreach ($node->childNodes as $child) $this->walk($child,$depth+1);
        if ($tag !== '') {
            $this->html .= "</$tag>";
            unset($this->active[$tag]);
        }
        if ($block) $this->line();
    }

    // Переносим только сгенерированные теги. Сущности и символы UTF-8 неделимы.
    public static function parts(string $html): array
    {
        $out = $open = [];
        $part = '';
        $size = 0;
        $close = static fn(array $tags) => implode('',array_reverse(array_keys($tags)));
        preg_match_all('~<[^>]+>|&(?:amp|lt|gt);|\s|[^\s<&]{1,256}~u',$html,$matches);
        foreach ($matches[0] as $token) {
            if ($token[0] === '<') {
                if ($token[1] === '/') array_pop($open);
                else $open['</'.strtok(substr($token,1),' >').'>'] = $token;
                $part .= $token;
                continue;
            }
            $width = $token[0] === '&' ? 1 : strlen(mb_convert_encoding($token,'UTF-16LE','UTF-8'))/2;
            if ($size+$width > 3800 || ($size >= 3300 && $token === "\n")) {
                if (count($out) === 2) {
                    $part .= $close($open)."\n… Продолжение в оригинале.";
                    $open = [];
                    break;
                }
                $out[] = $part.$close($open);
                $part = implode('',$open);
                $size = 0;
                if ($token === "\n") continue;
            }
            $part .= $token;
            $size += $width;
        }
        if (trim(self::plain($part)) !== '') $out[] = $part;
        return $out;
    }
}
