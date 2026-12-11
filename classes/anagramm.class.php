<?php
class anagramm
{

    public $chatId;

    public function __construct($chatId)
    {
        $this->chatId = $chatId; // Записываем путь к файлу в переменную
    }

///////////////////////////////////////////////////////////////////////////
    // Отправка данных

    public function alfSend($result)
    {
        $data = array(
            'text' => "<pre>$result</pre>",
            'chat_id' => $this->chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }

// Отправка данных
    ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
    // Отправка данных

    public function anag($anagText)
    {

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, 'https://anagram.poncy.ru/anagram-decoding.cgi?name=anagram_main&inword=' . $anagText . '&answer_type=1');
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_HEADER, 0);
        curl_setopt($curl, CURLOPT_TIMEOUT, 5);
        $out = curl_exec($curl);
        curl_close($curl);
        $jsonResult = json_decode($out); // Декодирование ответа POST запроса
        $result = is_array($jsonResult->result ?? null) ? $jsonResult->result : [];

        $arrayResult = array();
        $i = 1;
        foreach ($result as $value) {
            $arrayResult[] = "$i. " . $value;
            $i++;
        }

        if ($result != null) {
            $result = implode("\n\r", $arrayResult);
        } else {
            $anagText = mb_strtoupper($anagText);
            $result = '[' . $anagText . '] - По данной анаграмме ответов не найдено!';
        }

        $this->alfSend($result);
    }

// Отправка данных
    ///////////////////////////////////////////////////////////////////////////

///////////////////////////////////////////////////////////////////////////
    // Отправка данных
    // Незавершенный метод
    /*
    public function sSlovo($anagText) {

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, 'https://anagram.poncy.ru/anagram-decoding.cgi?name=anagram_main&inword=' . $anagText . '&answer_type=1');
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_HEADER, 0);
        curl_setopt($curl, CURLOPT_TIMEOUT, 5);
    $out = curl_exec($curl);
    curl_close($curl);
    $jsonResult = json_decode($out); // Декодирование ответа POST запроса
    $result = is_array($jsonResult->result ?? null) ? $jsonResult->result : [];

    $arrayResult = array();
    $i = 1;
    foreach ($result as $value) {
    $arrayResult[] = "$i. " . $value;
    $i++;
    }

    $result = implode("\n\r", $arrayResult);
    $this->alfSend($result);
    }
     */
    // Незавершенный метод
    // Отправка данных
    ///////////////////////////////////////////////////////////////////////////

}

?>