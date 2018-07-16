<?php

class telegramUpdate
{
	private $update;
	private $chat_id; 
	private $text;
	private $textAttention;
	private $newUser;
	private $exitUser;

	public function getUpdate() 
	{
		return $this->update;
	}

	public function getChat_id() 
	{
		return $this->chat_id;
	}

	public function getText() 
	{
		return $this->text;
	}

	public function getTextAttention() 
	{
		return $this->textAttention;
	}

	public function getNewUser() 
	{
		return $this->newUser;
	}

	public function getExitUser() 
	{
		return $this->exitUser;
	}



	public function setUpdate($update) 
	{
		$this->update = $update;
	}

	public function setChat_id($chat_id) 
	{
		$this->chat_id = $chat_id;
	}

	public function setText($text) 
	{
		$this->text = $text;
	}

	public function setTextAttention($textAttention) 
	{
		$this->textAttention = $textAttention;
	}

	public function setNewUser($newUser) 
	{
		$this->newUser = $newUser;
	}

	public function setExitUser($exitUser) 
	{
		$this->exitUser = $exitUser;
	}

}

?>