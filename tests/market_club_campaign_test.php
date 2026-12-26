<?php
declare(strict_types=1);
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
foreach(['venta','arriendo'] as $line){
    foreach([false,true] as $reviewOnly){
        ob_start();
        require __DIR__.'/../app/Views/finanzas/partials/mercados_club.php';
        $html=ob_get_clean();
        if($clubBase!==221||count($clubMetrics)!==4||$clubRate!==12)throw new RuntimeException('Base');
        foreach($reviewOnly?['210','177','Efectividad','Eficiencia','Productividad','Eficacia','actions=club','pphSim']:['Parque Heredia','Manga','Castillogrande','#kpi-club','Revisar beneficios por actor'] as $text){
            if(!str_contains($html,$text))throw new RuntimeException($text);
        }
        if(preg_match('/fetch\\(|method="post"|mailto:|wa\\.me/i',$html))throw new RuntimeException('Sin envíos');
    }
}
echo "OK piloto Club PPH\n";
