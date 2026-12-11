<?php
	include_once '../config/brauserConfig.php';
	include_once 'curl.php';
	$fileData = '../files/data.txt'; 
	$arrayFileData = is_readable($fileData) ? file($fileData, FILE_IGNORE_NEW_LINES) : [];
	if (!isset($arrayFileData[3])) {
    return;
}
$login = $arrayFileData[0];
	$password = $arrayFileData[1];
	$aut = "Login.aspx";

	$c = curl::app($arrayFileData[3])
			->set(CURLOPT_HEADER, 1)
			->set(CURLOPT_POST, 1)
			->set(CURLOPT_HTTPHEADER, HEADER_BRAUSER)
			->set(CURLOPT_POSTFIELDS, "socialAssign=0&Login=$login&Password=$password&EnButton1=%D0%92%D1%85%D0%BE%D0%B4&ddlNetwork=1")
			->set(CURLOPT_RETURNTRANSFER, 1)
			->set(CURLOPT_FOLLOWLOCATION, 1)
			->set(CURLOPT_COOKIEJAR,  __DIR__ . '/../files/cookies.txt')
			->set(CURLOPT_SSL_VERIFYPEER, true) // Отключаем проверку SSL-сертификата
            ->set(CURLOPT_SSL_VERIFYHOST, 2); // Отключаем проверку имени хоста
	$data = $c->request($aut);
?>