<?php
class invite
{
    public $url;
    public $chatId;

    public function __construct($chatId, $domenUrl, $teamId)
    {
        $this->chatId = $chatId; // Id игрового чата
        $this->url = $domenUrl . "Teams/TeamDetails.aspx?tid=" . $teamId . "#invite";
    }

    public function invitePost($loginInvite) {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->url,
            CURLOPT_HTTPHEADER => HEADER_BRAUSER,
            CURLOPT_POSTFIELDS => "NewMember=$loginInvite&ctl06_content_ctl00_btnInvite.x=42&ctl06_content_ctl00_btnInvite.y=12",
            CURLOPT_TIMEOUT => 2,
            CURLOPT_COOKIEFILE => realpath($_SERVER['DOCUMENT_ROOT'].'/files/cookies.txt'),
            CURLOPT_RETURNTRANSFER => 1,
        ));
        $result = curl_exec($curl);
        //return $result;

        $data = array(
            'text' => "ℹ️ Инвайт на <b>" . $loginInvite . "</b> отправлен!",
            'chat_id' => $this->chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }

        public function inviteId($inviteId) {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->url,
            CURLOPT_HTTPHEADER => HEADER_BRAUSER,
            CURLOPT_POSTFIELDS => "cbxCheck_$inviteId=on&ctl06_content_ctl00_btnUpdateMember.x=40&ctl06_content_ctl00_btnUpdateMember.y=11",
            CURLOPT_TIMEOUT => 2,
            CURLOPT_COOKIEFILE => realpath($_SERVER['DOCUMENT_ROOT'].'/files/cookies.txt'),
            CURLOPT_RETURNTRANSFER => 1,
        ));
        $result = curl_exec($curl);
        //return $result;

        $data = array(
            'text' => "🆙 Игрок <b>" . $inviteId . "</b> добавлен в основной состав!",
            'chat_id' => $this->chatId,
            'parse_mode' => 'HTML',
        );
        requestToTelegram($data);
    }


}