<?php

function cesar($cesarText, $chat_id) {
	$cesarResult = array();
	for ($K=0; $K<26; $K++ ) {
		$X=strtoupper($cesarText);
		$alph=array('A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z');
		$N=count($alph);
		$b="";
		$n=strlen($X);

		for($i=0;$i<$n;$i++)
			for($j=0;$j<$N;$j++)
			{
				if($X[$i]==$alph[$j]) {
					$b= $b . $alph[ ($j+$K) % $N];
				}
			}
			$cesarResult[]= $K.'. '.$b."\r\n";
		}
		$cesarResult = implode($cesarResult);

		function sendCesar($cesarResult, $chat_id) {
			$data = array(
				'text' =>  $cesarResult,
				'chat_id' => $chat_id,
				'parse_mode' => 'HTML',
			);
			requestToTelegram($data);
		}
		sendCesar($cesarResult, $chat_id);
	}

	?>
