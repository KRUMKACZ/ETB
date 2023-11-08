<?php
class alfabet
{

    public $alph = array('1' => 'А', '2' => 'Б', '3' => 'В', '4' => 'Г', '5' => 'Д', '6' => 'Е', '7' => 'Ё', '8' => 'Ж', '9' => 'З', '10' => 'И', '11' => 'Й', '12' => 'К', '13' => 'Л', '14' => 'М', '15' => 'Н', '16' => 'О', '17' => 'П', '18' => 'Р', '19' => 'С', '20' => 'Т', '21' => 'У', '22' => 'Ф', '23' => 'Х', '24' => 'Ц', '25' => 'Ч', '26' => 'Ш', '27' => 'Щ', '28' => 'Ъ', '29' => 'Ы', '30' => 'Ь', '31' =>'Э', '32' => 'Ю', '33' =>'Я');

    public $alphEn = array('1' => 'A', '2' => 'B', '3' => 'C', '4' => 'D', '5' => 'E', '6' => 'F', '7' => 'G', '8' => 'H', '9' => 'I', '10' => 'J', '11' => 'K', '12' => 'L', '13' => 'M', '14' => 'N', '15' => 'O', '16' => 'P', '17' => 'Q', '18' => 'R', '19' => 'S', '20' => 'T', '21' => 'U', '22' => 'V', '23' => 'W', '24' => 'X', '25' => 'Y', '26' => 'Z');

    public $chatId; 


    public function __construct($chatId)
    {
        $this->chatId = $chatId; // Записываем путь к файлу в переменную
    }

///////////////////////////////////////////////////////////////////////////
// Отправка данных

    public function alfSend($result) {
            $data = array(
                'text' =>  "<pre>$result</pre>",
                'chat_id' => $this->chatId,
                'parse_mode' => 'HTML',
            );
            requestToTelegram($data);
        }

// Отправка данных
///////////////////////////////////////////////////////////////////////////


///////////////////////////////////////////////////////////////////////////
// Преобразуем цифры в буквы

    public function numAlf($alfText)
    {
    $chars = preg_split('/ /', $alfText, NULL, PREG_SPLIT_NO_EMPTY); // Разбиваем слова на отдельные символы
    $count = count($chars); // Кол-во символов в массиве
    $resultRus = array();
    $resultEn = array();

    for ($i = 0; $i < $count; $i++ ) {
        if ($chars[$i] <= 33) {
                $resultRus[] = $this->alph[$chars[$i]]; // добавить номер буквы с переносом . " = ". $chars[$i] . "\r\n"
            } 
            if ($chars[$i] > 33) {
                $resultRus[] = "-";
            }

            if ($chars[$i] <= 26) {
                $resultEn[] = $this->alphEn[$chars[$i]]; // добавить номер буквы с переносом . " = ". $chars[$i] . "\r\n"
            } 
            if ($chars[$i] > 26) {
                $resultEn[] = "-";
            }
        }

        $resultRus = implode($resultRus);
        $resultEn = implode($resultEn);
        $result = "Ru: " . $resultRus . "\r\n" . "En: " . $resultEn;
        
        $this->alfSend($result);
    }
// Преобразуем цифры в буквы
///////////////////////////////////////////////////////////////////////////


 ///////////////////////////////////////////////////////////////////////////
// Преобразуем английский язык в цифры

    public function alfEn($alfText)
    {
        $registerTop = mb_strtoupper($alfText); // Переводи в верхний регистр
        $chars = preg_split('//', $registerTop, NULL, PREG_SPLIT_NO_EMPTY); // Разбиваем слова на отдельные символы
        $count = count($chars); // Кол-во символов в массиве
        $resultEn = array();

        for ($i = 0; $i < $count; $i++ ) {
            if ($chars[$i] != " ") {
                $key = array_search($chars[$i], $this->alphEn);
                $resultEn[] = $chars[$i]. " (en) " . $this->alph[$key] . " - " . $key . "\r\n"; // добавить номер буквы с переносом . " - ". $chars[$i] . "\r\n"
                continue;
            } elseif ($chars[$i] == " ") {
                $resultEn[] = "\r\n";
                //continue;
            }
        }
        $result = implode($resultEn);

        $this->alfSend($result);

    }

// Преобразуем английский язык в цифры
///////////////////////////////////////////////////////////////////////////


///////////////////////////////////////////////////////////////////////////
// Преобразуем русский язык в цифры

    public function alfRu($alfText) {
        $registerTop = mb_strtoupper($alfText); // Переводи в верхний регистр
        $chars = preg_split('//u', $registerTop, NULL, PREG_SPLIT_NO_EMPTY); // Разбиваем слова на отдельные символы
        $count = count($chars); // Кол-во символов в массиве
        $resultRu = array();

        for ($i = 0; $i < $count; $i++ ) {
            if ($chars[$i] != " ") {
                $key = array_search($chars[$i], $this->alph);
                if ($this->alphEn[$key] == '') {
                    $this->alphEn[$key] = " ";
                }
                $resultRu[] = $chars[$i]. " (Ru) " . $this->alphEn[$key] . " - " . $key . "\r\n"; // добавить номер буквы с переносом . " - ". $chars[$i] . "\r\n"
                continue;
            } elseif ($chars[$i] == " ") {
                $resultRu[] = "\r\n";
                //continue;
            }
        }
        $result = implode($resultRu);

        $this->alfSend($result);

    }

// Преобразуем русский язык в цифры
///////////////////////////////////////////////////////////////////////////

}

?>
