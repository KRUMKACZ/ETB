<?php
function commands() {
	$command = array();
	$command[] = '/start';
	$command[] = '/info';
	$command[] = '';
	$command[] = '/help';
	$command[] = '/chatid';
	$command[] = '/abc';
	$command[] = '/abcrus';
	$command[] = '/morse';
	$command[] = '/braille';
	$command[] = '/mendeleev';
	$command[] = '/gdoc';
	$command[] = '/avatar';
	$command[] = '/codesend_on';
	$command[] = '/codesend_off';
	$command[] = '/codesend_bonus';
	$command[] = '/покажи сиськи';

	$command[] = '/start@'.NAME_BOT;
	$command[] = '/info@'.NAME_BOT;
	$command[] = '/help@'.NAME_BOT;
	$command[] = '/chatid@'.NAME_BOT;
	$command[] = '/abc@'.NAME_BOT;
	$command[] = '/abcrus@'.NAME_BOT;
	$command[] = '/morse@'.NAME_BOT;
	$command[] = '/braille@'.NAME_BOT;
	$command[] = '/mendeleev@'.NAME_BOT;
	$command[] = '/gdoc@'.NAME_BOT;
	$command[] = '/avatar@'.NAME_BOT;
	$command[] = '/codesend_on@'.NAME_BOT;
	$command[] = '/codesend_off@'.NAME_BOT;
	$command[] = '/codesend_bonus@'.NAME_BOT;
	
	return $command;
}
?>