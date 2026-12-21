<?php
declare(strict_types=1);
require_once __DIR__.'/TaskFormatter.php';

final class TelegramSender
{
    private static function signature(string $chat, int $offset, string $fingerprint): string
    {
        return substr(hash_hmac('sha256',"$chat/$offset/$fingerprint",BOT_TOKEN),0,24);
    }

    private static function keyboard(string $url, string $chat, array $images, int $offset, string $context): string
    {
        $rows = [];
        if ($url !== '') $rows[] = [['text'=>'Открыть в Encounter','url'=>$url]];
        if ($offset < count($images) && $context !== '' && defined('BOT_TOKEN')) {
            $count = min(5,count($images)-$offset);
            $id = substr(hash('sha256',json_encode([$context,$images],JSON_THROW_ON_ERROR)),0,20);
            $mac = self::signature($chat,$offset,$id);
            $rows[] = [['text'=>"Ещё фото · $count",'callback_data'=>"etb:$offset:$id:$mac"]];
        }
        return json_encode(['inline_keyboard'=>$rows],JSON_THROW_ON_ERROR);
    }

    public static function photos(string $chat, array $images, int $offset = 0): bool
    {
        $batch = array_slice($images,$offset,5);
        if (!$batch) return true;
        if (count($batch) === 1) return requestToTelegram(['chat_id'=>$chat,'photo'=>$batch[0]],'sendPhoto');
        $media = array_map(static fn($url)=>['type'=>'photo','media'=>$url],$batch);
        return requestToTelegram(['chat_id'=>$chat,'media'=>json_encode($media,JSON_THROW_ON_ERROR)],'sendMediaGroup');
    }

    private static function locations(string $chat, array $points): void
    {
        if (!$points) return;
        $rejected = false;
        if (count($points) === 1) {
            $buttons = [];
            foreach (CoordinateParser::maps($points[0]) as $name=>$url) $buttons[] = ['text'=>$name,'url'=>$url];
            if (requestToTelegram(['chat_id'=>$chat,'latitude'=>$points[0][0],'longitude'=>$points[0][1],
                'reply_markup'=>json_encode(['inline_keyboard'=>[$buttons]])],'sendLocation',$rejected) || !$rejected) return;
        }
        $lines = ['📍 <b>Координаты</b>'];
        foreach (array_slice($points,0,10) as $i=>$point) {
            $links = [];
            foreach (CoordinateParser::maps($point) as $name=>$url) {
                $links[] = '<a href="'.TaskFormatter::escape($url).'">'.$name.'</a>';
            }
            $lines[] = ($i+1).'. <code>'.implode(', ',$point)."</code>\n".implode(' · ',$links);
        }
        if (count($points)>10) $lines[] = 'Остальные точки смотрите в оригинале.';
        requestToTelegram(['chat_id'=>$chat,'text'=>implode("\n",$lines),'parse_mode'=>'HTML',
            'link_preview_options'=>'{"is_disabled":true}']);
    }

    // Ключ кнопки зависит от игры, уровня и набора фото. Чужой URL из callback не принимаем.
    public static function more(object $query, array $settings): void
    {
        $chat = (string)($query->message->chat->id ?? '');
        $data = $query->data ?? '';
        if (!is_string($data) || !preg_match('/^etb:([0-9]{1,6}):([a-f0-9]{20}):([a-f0-9]{24})$/D',$data,$m)
            || $chat === '' || $chat !== (string)($settings['game_chat_id'] ?? '')
            || !isset($query->id,$query->message->message_id)) return;
        $offset = (int)$m[1];
        if (!defined('BOT_TOKEN') || !hash_equals(self::signature($chat,$offset,$m[2]),$m[3])) return;
        $ack = ['callback_query_id'=>$query->id];
        $url = $settings['game_url'];
        $parser = new jsonParser($settings['json_url']);
        $parser->jsonDecode();
        if (empty($parser->json->Level->IsPassed) && empty($parser->json->Level->Dismissed)
            && is_string($parser->task) && $offset >= 5 && $offset % 5 === 0) {
            $images = TaskFormatter::format($parser->task,$url,$parser->taskLineBreaks)['images'];
            $context = $settings['revision'].'/'.$parser->LevelId.'/'.$parser->LevelNumber;
            $expected = json_decode(self::keyboard($url,$chat,$images,$offset,$context),true);
            if (hash_equals($expected['inline_keyboard'][1][0]['callback_data'] ?? '',$data)) {
                if (!requestToTelegram($ack,'answerCallbackQuery')) return;
                if (self::photos($chat,$images,$offset)) {
                    requestToTelegram(['chat_id'=>$chat,'message_id'=>$query->message->message_id,
                        'reply_markup'=>self::keyboard($url,$chat,$images,$offset+5,$context)],'editMessageReplyMarkup');
                } else {
                    sendInChat($chat,'Не удалось получить фото. Откройте оригинал задания.');
                }
                return;
            }
        }
        requestToTelegram($ack+['text'=>'Уровень сменился или фотографии недоступны.'],'answerCallbackQuery');
    }

    public static function deliver(EtbDelivery $delivery, string $chat, string $key, string $title,
        string $source, string $url, string $context = '', ?array $item = null): ?string
    {
        $item ??= TaskFormatter::format($source,$url);
        $text = $title."\n";
        if ($item['notes'] !== '') $text .= $item['notes']."\n";
        if (!$item['visiblePoint'] && count($item['points']) === 1) $text .= "📍 <code>".implode(', ',$item['points'][0])."</code>\n";
        if ($item['html'] !== '') $text .= "\n".$item['html'];
        $parts = TaskFormatter::parts($text);
        $key = hash('sha256', $chat.'/'.$key.'/'.$source);
        foreach ($parts as $i=>$part) {
            if ($delivery->partSent($key,$i)) continue;
            $body = ['chat_id'=>$chat,'text'=>$part,'parse_mode'=>'HTML','link_preview_options'=>'{"is_disabled":true}'];
            if (!$i && $url !== '') $body['reply_markup'] = self::keyboard($url,$chat,$item['images'],5,$context);
            $rejected = false;
            if (!requestToTelegram($body,'sendMessage',$rejected)) {
                if (!$rejected) return null;
                unset($body['parse_mode']);
                $body['text'] = TaskFormatter::plain($part);
                if (!requestToTelegram($body)) return null;
            }
            if (count($parts)>1 || $item['images'] || $item['points']) $delivery->confirmPart($key,$i);
        }
        if ($item['images'] && !$delivery->partSent($key,3)) {
            if (!self::photos($chat,$item['images'])) {
                error_log('ETB: фото недоступны, оригинал доступен по кнопке задания.');
            }
            $delivery->confirmPart($key,3);
        }
        self::locations($chat,$item['points']);
        if ($context === '') $delivery->finishParts($key);
        return $item['html'];
    }
}
