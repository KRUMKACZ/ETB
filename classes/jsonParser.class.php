<?php
require_once __DIR__ . '/../function/gameRules.php';

class jsonParser
{
    public $fileDataArray; // Массив данных из файла
    public $json; // Декодированный Json массив движка
    public $LevelName; // Имя уровня
    public $LevelNumber; // Номер уровня
    public $LevelId; //
    public $Event; // Состояние движка
    public $timeout; // Время на уровень
    public $task; // Задание

    public $ownerLogin; // Имя автора
    public $messageId; // ID cообщения автора
    public $messageText; // Сообщение автора

    public $countHints; // Кол-во подсказок в уровне
    public $hasAnswerBlockRule; // Блокировка движка

    public $formatText; // Отформатированный текст задания
    public $urlImage; // Ссылки на картинки из задания (массив)
    public $countURLimage; // Ко-во картинок
    public $coordinates; // Координаты
    
    private $vowels = array("<br/>", "<br>");

    public function __construct($fileData)
    {
        $this->fileDataArray = is_file($fileData) ? (file($fileData, FILE_IGNORE_NEW_LINES) ?: []) : [];
        if (empty($this->fileDataArray[2])) {
            return;
        }
        // Только GET. На переходе запрашиваем новый уровень один раз за цикл.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $raw = curl_get($this->fileDataArray[2]);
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
        $this->task = $task->TaskTextFormatted ?? $task->TaskText ?? null;
    }

    public function jsonHelps($linkFileHelp, $chatId)
    {
        $last = is_file($linkFileHelp) ? (int) file_get_contents($linkFileHelp) : 0;
        $hints = [];
        foreach ((array) ($this->json->Level->Helps ?? []) as $hint) {
            if (isset($hint->Number) && is_string($hint->HelpText ?? null) && trim($hint->HelpText) !== '') {
                $hints[(int) $hint->Number] = $hint->HelpText;
            }
        }
        ksort($hints, SORT_NUMERIC);
        foreach ($hints as $number => $body) {
            if ($number <= $last) {
                continue;
            }
            $this->formatText($body);
            if (!sendInChat($chatId, "🚑 <b>#Подсказка $number</b>\n" . $this->formatText)) {
                break;
            }
            if (file_put_contents($linkFileHelp, (string) $number, LOCK_EX) === false) {
                break;
            }
            if (!empty($this->coordinates[0])) {
                sendInChat($chatId, $this->coordinates[0]);
            }
        }
    }

    public function messagesAdmin($path, $chatId)
    {
        $last = is_file($path) ? (int) file_get_contents($path) : 0;
        $messages = [];
        foreach ((array) ($this->json->Level->Messages ?? []) as $message) {
            if (isset($message->MessageId) && is_string($message->MessageText ?? null)) {
                $messages[(int) $message->MessageId] = $message;
            }
        }
        ksort($messages, SORT_NUMERIC);
        foreach ($messages as $id => $message) {
            if ($id <= $last) {
                continue;
            }
            $owner = htmlspecialchars($message->OwnerLogin ?? 'Автор', ENT_QUOTES, 'UTF-8');
            $this->formatText($message->MessageText);
            if (!sendInChat($chatId, "💬 <b>Сообщение автора</b>\n<b>$owner:</b> " . $this->formatText)) {
                break;
            }
            if (file_put_contents($path, (string) $id, LOCK_EX) === false) {
                break;
            }
        }
    }

    public function formatText($textForFormat)
    {

        $filtrImage = '|<img.*?src=["\\\ \']*([\S]+).*["\'].*?>|si'; // #<img.*?src=["\']*([\S]+)["\'].*? //>#si
        // В регулярное выражение добавлено \\\
        preg_match_all($filtrImage, $textForFormat, $this->urlImage); // Парсим ссылки на картинку из текста
        $this->countURLimage = count($this->urlImage[1]); // Подсчтитываем кол-во картинок в тексте

        $searchCoordinates = "/([0-9]{2,3}\.[0-9]{4,6})(\S?)(\s{1,3})([0-9]{2,3}\.[0-9]{4,6})/";
        preg_match($searchCoordinates, $textForFormat, $this->coordinates); // Поиск координт в тексте

        $filtrGeoTeg = '|<a.href=[\'"]geo:[\s\S]+[\'"].?>[\s\S]+</a>|siU';
        $localText = preg_replace($filtrGeoTeg, "📌 GeoURL", $textForFormat); // Заменяем геотеги в тексте

        $localText = preg_replace("|<img[\s\S]+>|iU", " 🏞 ", $localText); // Заменяем картинки в тексте
        $localText = strip_tags($localText, '<br><b><a>'); // Удаляем все теги кроме указанных

        $localText = str_replace($this->vowels, "\n", $localText);
        if ($this->countURLimage == 1) {
            $this->formatText = $localText . "\n" . $this->urlImage[1][0];
        } else {
            $this->formatText = $localText . "\n";
        }

    }

}
