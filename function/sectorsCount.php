<?php

function sectorsCount($json) {
        $RequiredSectorsCount = $json->Level->RequiredSectorsCount; // Всего секторов
        $SectorsLeftToClose = $json->Level->SectorsLeftToClose; // Осталось закрыть
        if ($RequiredSectorsCount == 0) {
        	$SectorsCount = "На уровне нет секторов. Остался 1 код!";
        } else {
        	$SectorsCount = "На уровне ".$RequiredSectorsCount." сектора(ов). Осталось закрыть ".$SectorsLeftToClose;
        }
        return $SectorsCount;
    }

    ?>