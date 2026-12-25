<?php
class anagramm
{

    public $chatId;

    public function __construct($chatId)
    {
        $this->chatId = $chatId;
    }

    ///////////////////////////////////////////////////////////////////////////

    public function anag($anagText)
    {

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, 'https://anagram.poncy.ru/anagram-decoding.cgi?name=anagram_main&inword=' . rawurlencode($anagText) . '&answer_type=1');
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

        sendPreformatted($this->chatId, $result);
    }
}
