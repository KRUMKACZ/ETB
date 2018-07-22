<?php
set_time_limit(0);
$start = microtime(1);
		// Получаем обработчик с функциями  // Установка токена
		include_once('../config/telegramConfig.php');
		include_once('../function/functionParser.php');
		include_once('../function/fwriteFileDB.php');
		include_once('../function/requestToTelegram.php');
		include_once('../function/requestToTelegramSendPhoto.php');
		include_once('../function/sendHintInChat.php');
		include_once('../function/sectorsCount.php');
		include_once('../function/statusGame.php');

		include_once('autorise_parser.php');

		$fileData = '../files/data.txt';

		$arrayFileData = file($fileData, FILE_IGNORE_NEW_LINES); // Чтение из файла
		$json = curl_get($arrayFileData[2]); // Получение json обьекта 
		$json = json_decode($json); //Декодирование json обьекта
		$LevelName = $json->Level->Name; // Имя уровня
		$LevelNumber = $json->Level->Number; // Номер уровня
		$LevelId = $json->Level->LevelId; // ID формы ввода кода
		$Event = $json->Event; // Состояние движка

		$LevelNumberName = $LevelNumber." ".$LevelName; // Имя и номер уровня

		$timeout = $json->Level->Timeout; // Время до автоперехода
		$timeout = $timeout/60; // Время до автоперехода
		$timeoutSend = "Автопереход через ".$timeout." минут";
		if ($timeout == 0) {
			$timeoutSend = 'Нет автоперехода';
		}

		$sectorsCount = sectorsCount($json); // Получаем кол-во секторов
	   

		$task = $json->Level->Tasks[0]->TaskTextFormatted; // Получаем задание из движка

		$imageTask = $task; // Вносим задание в перепенную
		$filtrImage = '#<img.*?src=["\']*([\S]+)["\'].*?>#si';
		preg_match_all($filtrImage, $imageTask, $urlimage); // Парсим ссылки на картинку из зазания
		$countURLimage = count($urlimage[1]);

		$task = preg_replace("|<img[\s\S]+>|iU", " <i>img</i> ", $task); // Обрезка тега
		$task = strip_tags($task, '<br><b>');
		$task = str_replace("<br/>", "\n", $task);
		$task = $task . "\n" . $urlimage[1][0];

		$db = '../files/level.txt';
		$r = fopen($db, 'r+');
		$level_db=fread($r,filesize($db));
		fclose($r);


////////////////////////////////////////////////////////////////////////////////////////////////////////////////

// Проверка состояния игры и выполнения заданых функций

////////////////////////////////////////////////////////////////////////////////////////////////////////////////

		if ($Event > 0) // Состояние игры
		{
			$Event = statusGame($Event);
		} else 
		{
			$Event = 'Игра в активном состоянии';

			if ($LevelNumber > $level_db) // Отправка сообщения в чат (оптимизировано для нелинейной последовательности)
			{
				$data = $LevelNumber; // Перезапись номера уровня в БД
				fwriteFileDBLevelNumber($db, $data);

				$chatId = $arrayFileData[4];
				$levelText = "❗️ #АП $LevelNumberName \n<b>$sectorsCount</b> \n$timeoutSend"; // Отправка Апа и Кол-ва уровней
				sendLevelInChat($chatId, $levelText);

				$textTask = "📜 <b>Задание:</b> \n $task"; // Отправка задания в чат
				sendTaskInChat($chatId, $textTask);

				if ($countURLimage > 1) // Отправка картинок в чат
				{
					foreach ($urlimage[1] as $imageUrl) 
					{
						sendPhotoInChat($chatId, $imageUrl);
					}
				}

				$searchCoordinates = "/([0-9]{2,3}\.[0-9]{4,6})(\S?)(\s{1,3})([0-9]{2,3}\.[0-9]{4,6})/";
				preg_match($searchCoordinates, $task, $coordinates); // Поиск координт в задании
				if ($coordinates[0]) {
					sendTaskInChat($chatId, $coordinates[0]);
				} 

				$hints = '../files/hints.txt'; // Перезапись статуса подсказок после получения нового задания
				fwriteFileDBZero($hints);
				exit();
			}

				$hintNumberOne = $json->Level->Helps[0]->Number; // Подсказка 1
				$hintNumberTwo = $json->Level->Helps[1]->Number; // Подсказка 2
				$hintNumberThree = $json->Level->Helps[2]->Number; // Подсказка 3
				$hintNumberFor = $json->Level->Helps[3]->Number; // Подсказка 4
				$hintNumberFive = $json->Level->Helps[4]->Number; // Подсказка 5


				$hintOne = $json->Level->Helps[0]->HelpText; // Подсказка 1
				$hintTwo = $json->Level->Helps[1]->HelpText; // Подсказка 2
				$hintThree = $json->Level->Helps[2]->HelpText; // Подсказка 3
				$hintFor = $json->Level->Helps[3]->HelpText; // Подсказка 4
				$hintFive = $json->Level->Helps[4]->HelpText; // Подсказка 5


				$hints = '../files/hints.txt';
				$r = fopen($hints, 'r+');
				$hintsDb=fread($r, filesize($hints));
				fclose($r);


				if ($hintOne == false) {
					$hintOne = 'Подсказки еще нет';
				} elseif ($hintOne == true and $hintNumberOne > $hintsDb) {
					$data = $hintNumberOne; 
					fwriteFileDB($data, $hints);

					$hintOne = strip_tags($hintOne, '<br><b>');
					$hintOne = str_replace("<br/>", "\n", $hintOne);

					$chatId = $arrayFileData[4];
					$hintText = "🚑 <b>#Подсказка 1</b> \n $hintOne";
					sendHintInChat($chatId, $hintText);
					exit();
				}


				if ($hintTwo == false) {
					$hintTwo = 'Подсказки еще нет';
				} elseif ($hintTwo == true and $hintNumberTwo > $hintsDb) {
					$data = $hintNumberTwo; 
					fwriteFileDB($data, $hints);

					$hintTwo = strip_tags($hintTwo, '<br><b>');
					$hintTwo = str_replace("<br/>", "\n", $hintTwo);

					$chatId = $arrayFileData[4];
					$hintText = "🚑 <b>#Подсказка 2</b> \n $hintTwo";
					sendHintInChat($chatId, $hintText);
					exit();
				}


				if ($hintThree == false) {
					$hintThree = 'Подсказки еще нет';
				} elseif ($hintThree == true and $hintNumberThree > $hintsDb) {
					$data = $hintNumberThree; 
					fwriteFileDB($data, $hints);

					$hintThree = strip_tags($hintThree, '<br><b>');
					$hintThree = str_replace("<br/>", "\n", $hintThree);

					$chatId = $arrayFileData[4];
					$hintText = "🚑 <b>#Подсказка 3</b> \n $hintThree";
					sendHintInChat($chatId, $hintText);
					exit();
				}


				if ($hintFor == false) {
					$hintFor = 'Подсказки еще нет';
				} elseif ($hintFor == true and $hintNumberFor > $hintsDb) {
					$data = $hintNumberFor; 
					fwriteFileDB($data, $hints);

					$hintFor = strip_tags($hintFor, '<br><b>');
					$hintFor = str_replace("<br/>", "\n", $hintFor);

					$chatId = $arrayFileData[4];
					$hintText = "🚑 <b>#Подсказка 4</b> \n $hintFor";
					sendHintInChat($chatId, $hintText);
					exit();
				}


				if ($hintFive == false) {
					$hintFive = 'Подсказки еще нет';
				} elseif ($hintFive == true and $hintNumberFive > $hintsDb) {
					$data = $hintNumberFive; 
					fwriteFileDB($data, $hints);

					$hintFive = strip_tags($hintFive, '<br><b>');
					$hintFive = str_replace("<br/>", "\n", $hintFive);

					$chatId = $arrayFileData[4];
					$hintText = "🚑 <b>#Подсказка 5</b> \n $hintFive";
					sendHintInChat($chatId, $hintText);
					exit();
				}


			}


			echo microtime(1) - $start;


?>