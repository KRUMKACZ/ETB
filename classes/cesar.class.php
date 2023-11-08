<?php
class cesar 
{

    public $alphCesar;
    public $alphRu = array('А','Б','В','Г','Д','Е','Ё','Ж','З','И','Й','К','Л','М','Н','О','П','Р','С','Т','У','Ф','Х','Ц','Ч','Ш','Щ','Ъ','Ы','Ь','Э','Ю','Я');
    public $chatId; 


    public function __construct($chatId)
    {
        $this->alphCesar = range('A', 'Z'); // Английский алфавит
        $this->chatId = $chatId; // Записываем путь к файлу в переменную
    }

///////////////////////////////////////////////////////////////////////////
// Отправка данных

    function sendCesar($cesarResult) {
        $data = array(
            'text' =>  "<pre>$cesarResult</pre>",
            'chat_id' => $this->chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }

// Отправка данных
///////////////////////////////////////////////////////////////////////////


///////////////////////////////////////////////////////////////////////////
// Шифр Цезаря для английского языка   

    public function cesar($cesarText)
    {
        $cesarResult = array();
        for ($K = 0; $K < 26; $K++ ) {
            $X = strtoupper($cesarText);
            $N = 26;
            $b="";
            $n = strlen($X);

            for($i = 0; $i < $n; $i++)
                for($j = 0; $j < $N; $j++)
                {
                    if ($X[$i] == " ") {
                        $b = $b . "  ";
                        break;
                    } elseif ($X[$i] == $this->alphCesar[$j]) {
                        $b = $b . $this->alphCesar[($j + $K) % $N];
                    }
                }
                $cesarResult[] = $K.': '.$b."\r\n";
            }
            $cesarResult = implode($cesarResult);

            $this->sendCesar($cesarResult);
        }

// Шифр Цезаря для английского языка 
///////////////////////////////////////////////////////////////////////////


///////////////////////////////////////////////////////////////////////////
// Шифр Цезаря для русского языка  

        public function cesaRus($cesarText)
        {

            $cesarResult = array();
            for ($K = 0; $K < 33; $K++ ) {
                $X=mb_strtoupper($cesarText);
                $chars = preg_split('//u', $X, NULL, PREG_SPLIT_NO_EMPTY);
                $N = 33; // Кол-во символов в общем массиве
                $b = "";
                $n = mb_strlen($X); // Кол-во символов во входной строке

                for($i = 0; $i < $n; $i++)
                    for($j = 0; $j < $N; $j++)
                    {
                        if ($chars[$i] == " ") {
                            $b = $b . "  ";
                            break;
                        } elseif ($chars[$i] == $this->alphRu[$j]) {
                            $b = $b . $this->alphRu[($j + $K) % $N];
                        }
                    }
                    $cesarResult[] = $K.': '.$b."\r\n";
                }

                $cesarResult = implode($cesarResult);

                $this->sendCesar($cesarResult);
            }

// Шифр Цезаря для русского языка  
///////////////////////////////////////////////////////////////////////////

        }

        ?>
