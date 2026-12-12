<?php
$local = PHP_OS_FAMILY === 'Windows';
return [
    'environment' => $local ? 'development' : 'production',
    'directory' => getenv('ETB_DATA_DIR') ?: ($local
        ? 'C:/OpenServer/userdata/EnTeleBot'
        : '/www/entelebot-data'),
];
