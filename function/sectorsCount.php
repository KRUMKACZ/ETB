<?php

function sectorsCount($json) {
        $RequiredSectorsCount = $json->Level->RequiredSectorsCount; // Необходимо закрыть
        $SectorsLeftToClose = $json->Level->SectorsLeftToClose; // Осталось закрыть
        $sectorsCount = count($json->Level->Sectors); // Всего секторов
        if ($RequiredSectorsCount == 0) {
        	$sectorsCount = "\nНа уровне нет секторов. Остался 1 код!";
        } else {
        	$sectorsCount = "\nНа уровне ".$sectorsCount." секторов. Необходимо закрыть ".$RequiredSectorsCount.". \nОсталось закрыть ".$SectorsLeftToClose;
        }
        return $sectorsCount;
    }

    ?>