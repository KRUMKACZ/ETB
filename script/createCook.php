<?php
require_once __DIR__ . '/../function/panelGuard.php';
include_once __DIR__ . '/../config/brauserConfig.php';
include_once __DIR__ . '/curl.php';
$fileData      = __DIR__ . '/../files/data.txt';
$arrayFileData = is_readable($fileData) ? file($fileData, FILE_IGNORE_NEW_LINES) : [];
if (! isset($arrayFileData[3])) {
    return;
}
$login    = $arrayFileData[0];
$password = $arrayFileData[1];
$aut      = "Login.aspx";

$c = curl::app($arrayFileData[3])
    ->set(CURLOPT_HEADER, 1)
    ->set(CURLOPT_POST, 1)
    ->set(CURLOPT_HTTPHEADER, HEADER_BRAUSER)
    ->set(CURLOPT_POSTFIELDS, http_build_query([
        'socialAssign' => 0, 'Login'               => $login, 'Password' => $password,
        'EnButton1'    => 'Вход', 'ddlNetwork' => 1,
    ]))
    ->set(CURLOPT_RETURNTRANSFER, 1)
    ->set(CURLOPT_FOLLOWLOCATION, 1)
    ->set(CURLOPT_COOKIEJAR, __DIR__ . '/../files/cookies.txt')
    ->set(CURLOPT_SSL_VERIFYPEER, true)
    ->set(CURLOPT_SSL_VERIFYHOST, 2);
$data = $c->request($aut);
echo '<iframe sandbox=""
    style="width:100%; height:800px; border:none;"
    srcdoc="' . htmlspecialchars(
    $data['html'],
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
) . '">
</iframe>';
