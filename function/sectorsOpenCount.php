<?php 

function sectorsOpenCount($json) {
	
        $sectorsOpen = $json->Level->Sectors ?? []; // Необходимо закрыть
        $sectorsOpenCount = array();

        if (is_array($sectorsOpen) && $sectorsOpen) {
        	foreach ($sectorsOpen as $value) {
        		if (!isset($value->Order)) {
                    continue;
                }
                $Order = $value->Order;
        		$Answer = $value->Answer ?? null;
        		if ($Answer == NULL) {
        			$sectorsOpenCount[] = $Order;
        		}
        	}
        	$sectorsOpenCount = implode(" , ", $sectorsOpenCount);
        	$sectorsOpenCount = "Незакрытые сектора №: ".$sectorsOpenCount;
        	return  $sectorsOpenCount;
        } else {
        	$sectorsOpenCount = "На уровне нет секторов - остался 1 код";
        	return  $sectorsOpenCount;
        }
    }

    ?>