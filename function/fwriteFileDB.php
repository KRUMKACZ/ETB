<?php
function fwriteFileDB($data, $hints) {
	$fh = fopen($hints, "w+");
	$success = fwrite($fh, $data);
	fclose($fh);
}

function fwriteFileDBZero($hints) {
	$data = 0; 
	$fh = fopen($hints, "w+");
	$success = fwrite($fh, $data);
	fclose($fh);
}

function fwriteFileDBLevelNumber($db, $data) {
	$fh = fopen($db, "w+");
	$success = fwrite($fh, $data);
	fclose($fh);
}

?>