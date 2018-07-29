<!DOCTYPE html>

<html>

<head>
	<title>EnTeleBot</title>
	<link rel="icon" type="image/png" href="../image/ico.ico" />
	<!-- Latest compiled and minified CSS -->
	<link rel="stylesheet" href="../css/bootstrap.min.css">

	<!-- Optional theme -->
	<link rel="stylesheet" href="../css/news_style.css">

	<!-- Новый стиль -->
	<link rel="stylesheet" href="../css/bootstrap-theme.min.css">

	<!-- Latest compiled and minified JavaScript -->
	<script src="../js/bootstrap.min.js"></script>

	<!-- Timer -->
	<script src="../js/timer.js"></script>

</head>

<body>
	<?php
	include_once $_SERVER['DOCUMENT_ROOT'].'/script/main.php';
	?>
	<div class="line_top">
		<div class="text_logo"><b>En</b>TeleBot <br>
			<div class="mouse_style">[летучие мыши]</div>
		</div>
	</div>

	<div class="container">
		<div class="row content_one">
			<div class="col-xs-2">
				Уровень движка:
			</div>
			<div class="col-xs-1">
				<?php 
				echo $LevelNumber;
				?>
			</div>
			<div class="col-xs-2">
				Статус игры:
			</div>
			<div class="col-xs-7">
				<?php 
				echo '<div class="event">'.$Event.'</div>';
				?>
			</div>	
		</div>

		<div class="row content_two">
			<div class="col-xs-3">
				ID формы ввода:
			</div>
			<div class="col-xs-3">
				<?php 
				echo $LevelId;
				?>
			</div>
		</div>

		<div class="row content_three">
			<div class="col-xs-3">
				Текущий:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $levelNumberName;
				?>
				
			</div>
		</div>

		<div class="row content_three_point_one">
			<div class="col-xs-3">
				Автопереход через:
			</div>
			<div class="col-xs-9">
				<?php 
				if ($timeout == 0) {
					$timeout = 'Нет автоперехода';
					echo $timeout;
				} else {
					$timeoutInMin = $timeout / 60; // Время до автоперехода
					if ($timeoutInMin > 60) {
						$h = gmdate("H", $timeout);
						$m = gmdate("i", $timeout);
						$timeoutH = "$h час. $m мин.";
						echo $timeoutH;
					} else {
						$timeoutSend = $timeoutInMin . " мин.";
						echo $timeoutSend;
					}
				}
				?>
				
			</div>
		</div>

		<div class="row content_three_point_one">
			<div class="col-xs-3">
				Кол-во секторов:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $sectorsCount;
				?>
			</div>
		</div>

		<div class="row content_three_point_one">
			<div class="col-xs-3">
				Осталось секторов:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $sectorsOpenCount;
				?>
			</div>
		</div>

		<div class="row content_four">
			<div class="col-xs-3">
				Основной верный код:
			</div>
			<div class="col-xs-3">
				<?php 
				echo $code_val;
				?>
			</div>

			<div class="col-xs-3">
				Бонусный верный код:
			</div>
			<div class="col-xs-3">
				<?php 
				echo $code_val_bon;
				?>
			</div>
		</div>

		<div class="row content_five">
			<div class="col-xs-3">
				Задание:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $task;
				?>
			</div>
		</div>

		<div class="row content_five">
			<div class="col-xs-3">
				Подсказка 1:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $hintOne;
				?>
			</div>
		</div>

		<div class="row content_five">
			<div class="col-xs-3">
				Подсказка 2:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $hintTwo;
				?>
			</div>
		</div>
		<div class="row content_five">
			<div class="col-xs-3">
				Подсказка 3:
			</div>
			<div class="col-xs-9">
				<?php 
				echo $hintThree;
				?>
			</div>
		</div>


	</div>

</body>
</html>