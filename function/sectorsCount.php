<?php

function sectorsCount($json) {
        if (!isset($json->Level->RequiredSectorsCount, $json->Level->SectorsLeftToClose)
            || !is_array($json->Level->Sectors ?? null)) {
            return 'Сектора сейчас недоступны.';
        }
        $RequiredSectorsCount = $json->Level->RequiredSectorsCount; // Необходимо закрыть
        $SectorsLeftToClose = $json->Level->SectorsLeftToClose; // Осталось закрыть
        $sectorsCount = count($json->Level->Sectors); // Всего секторов
        if ($RequiredSectorsCount == 0) {
        	$sectorsCount = "На уровне нет секторов. Остался 1 код!";
        } else {
        	$sectorsCount = "На уровне ".$sectorsCount." секторов. Необходимо закрыть ".$RequiredSectorsCount.". \nОсталось закрыть ".$SectorsLeftToClose;
        }
        return $sectorsCount;
    }

    ?>