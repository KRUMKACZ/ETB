   
<?php

class Database {
	public $db;

    /**
     * Database constructor.
     * @param $db
     */
    public function __construct($host, $user, $pass, $db) {
        $this->db = mysql_connect($host, $user, $pass);
        if (!$this->db) {
            exit('Нет соединения с БД');
        }
        mysql_select_db($db, $this->db){
         if (!mysql_select_db($db, $this->db)) {
             exit('Такой таблицы нет!');
         }
         mysql_query("SET NAMES utf8");
        }
    }

}

   $mysqli = @new mysqli(HOST_DB, USER_DB, PASSWORD_DB, NAME_DB);
   if ($mysqli->connect_errno) exit ('Ошибка соединения с БД');
   $mysqli->set_charset('utf8');
   $mysqli->close();

   ?>