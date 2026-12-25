<?php
require_once __DIR__ . '/../function/gameRules.php';

require_once __DIR__.'/TelegramSender.php';

class jsonParser
{
    public $json; // Декодированный Json массив движка
    public $LevelName; // Имя уровня
    public $LevelNumber; // Номер уровня
    public $LevelId; //
    public $Event; // Состояние движка
    public $timeout; // Время на уровень
    public bool $taskLineBreaks = true;
    public $task; // Задание

    public $hasAnswerBlockRule; // Блокировка движка

    public function __construct(string $jsonUrl, ?PDO $db = null, ?int $revision = null)
    {
        // Только GET. На переходе запрашиваем новый уровень один раз за цикл.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $raw = curl_get($jsonUrl, $db, $revision);
            $this->json = is_string($raw) ? json_decode($raw) : null;
            if (!etbTransition($this->json->Event ?? null)) {
                break;
            }
        }
    }

    public function jsonDecode()
    {
        $this->Event = $this->json->Event ?? null;
        $level = $this->json->Level ?? null;
        if ($this->Event !== 0 || !is_object($level)) {
            return;
        }
        $this->LevelName = $level->Name ?? '';
        $this->LevelNumber = $level->Number ?? null;
        $this->LevelId = $level->LevelId ?? null;
        $this->timeout = is_numeric($level->Timeout ?? null) ? (int) $level->Timeout : 0;
        $this->hasAnswerBlockRule = $level->HasAnswerBlockRule ?? false;
        $task = $level->Tasks[0] ?? $level->Task ?? null;
        $raw = $task->TaskText ?? null;
        $useRaw = is_string($raw) && trim($raw) !== '';
        $this->task = $useRaw ? $raw : ($task->TaskTextFormatted ?? $raw);
        $this->taskLineBreaks = !$useRaw || ($task->ReplaceNlToBr ?? true) !== false;
    }

    public function jsonHelps(EtbDelivery $delivery, $chatId, string $url = '')
    {
        $hints = [];
        foreach ((array) ($this->json->Level->Helps ?? []) as $hint) {
            if (isset($hint->Number) && is_string($hint->HelpText ?? null) && trim($hint->HelpText) !== '') {
                $hints[(int) $hint->Number] = $hint->HelpText;
            }
        }
        ksort($hints, SORT_NUMERIC);
        foreach ($hints as $number => $body) {
            if ($delivery->sent('hint', $number)) {
                continue;
            }
            if (TelegramSender::deliver($delivery,(string)$chatId,"hint/$this->LevelNumber/$number",
                "🚑 <b>#Подсказка $number</b>",$body,$url) === null) break;
            $delivery->confirm('hint', $number);
        }
    }

    public function messagesAdmin(EtbDelivery $delivery, $chatId, string $url = '')
    {
        $messages = [];
        foreach ((array) ($this->json->Level->Messages ?? []) as $message) {
            if (isset($message->MessageId) && is_string($message->MessageText ?? null)) {
                $messages[(int) $message->MessageId] = $message;
            }
        }
        ksort($messages, SORT_NUMERIC);
        foreach ($messages as $id => $message) {
            if ($delivery->sent('message', $id)) {
                continue;
            }
            $owner = htmlspecialchars($message->OwnerLogin ?? 'Автор', ENT_QUOTES, 'UTF-8');
            if (TelegramSender::deliver($delivery,(string)$chatId,"message/$id",
                "💬 <b>Сообщение автора</b>\n<b>$owner:</b>",$message->MessageText,$url) === null) break;
            $delivery->confirm('message', $id);
        }
    }
}
