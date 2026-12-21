<?php
declare(strict_types=1);
namespace App\Services;

final class MarketWeeklyPdf
{
    public static function render(array $report):string
    {
        $pages=[];$page='';
        $put=static function(int $x,int $y,string $s,int $size=10,bool $bold=false,string $color='0.06 0.20 0.30')use(&$page){
            $s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/[\x00-\x1F]/u',' ',$s));
            $s=strtr($s,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']);
            $page.="$color rg BT /".($bold?'F2':'F1')." $size Tf $x $y Td ($s) Tj ET\n";
        };
        $green='0 0.38 0.35';
        foreach($report['lines'] as $op=>$data){
            $chunks=array_chunk($data['rows'],12)?:[[]];
            foreach($chunks as $rows){
                $page="0.04 0.17 0.27 rg 0 753 595 89 re f\n";
                $put(28,813,'SKC     /     MERCADEO                                      SEMANA     '.$report['week'],11,true,'1 1 1');
                $put(28,775,'Captación semanal · '.ucfirst($op),21,true,'1 1 1');
                $put(28,730,'Oferta al '.$report['date'].'   /   Consultas de anuncios · '.$report['base'].' de '.($report['baseYear']??($report['year']-1)),10);
                $put(28,704,$data['qty'].' unidades sugeridas     /     '.count($data['missing']).' zonas sin oferta     /     '.$data['silent'].' de ellas sin consultas',11,true,$green);
                $put(28,684,'P1   Buscar en zonas sin oferta      P2   Completar la oferta      P3   Validar antes de captar',10,true);
                $page.="0.88 0.93 0.96 rg 25 645 545 24 re f\n";
                $xs=[31,65,193,281,340,479,527];
                foreach(['Nivel','Barrio','Tipo','Estrato','Precio COP','Captar','Validar'] as $i=>$title)$put($xs[$i],654,$title,9,true);
                $y=628;
                if(!$rows)$put(32,$y,'Sin señales suficientes para proponer unidades.');
                foreach($rows as $j=>$r){
                    if($j%2)$page.="0.95 0.97 0.98 rg 25 ".($y-21)." 545 39 re f\n";
                    $values=['P'.$r['rank'],$r['zone'],$r['type'],$r['stratum'],$r['price'],$r['qty'],$r['check']??'Medir'];
                    foreach($values as $i=>$value){
                        $size=min(9,(int)floor((($xs[$i+1]??570)-$xs[$i]-4)/max(1,mb_strlen((string)$value)*.59)));
                        $put($xs[$i],$y,(string)$value,$size,$i===0||$i===5);
                    }
                    $put(65,$y-13,$r['reason'].'   /   Compatibles hoy · '.$r['available'],8,false,$green);
                    $y-=40;
                }
                $put(28,143,'Revisión del viernes',12,true,$green);
                $put(28,125,'Mercadeo identifica propietarios. Captación confirma vigencia y precio. Revisen publicaciones y visitas.',10);
                $put(28,109,'Prueba de 14 días sin anuncios ficticios. Con tres clientes distintos sin alternativa, validar una unidad.',10);
                $put(28,88,'Proyección por conversión, días en oferta y parámetros del informe. Validar cuando falte muestra.',9);
                $put(28,74,'Se descuenta oferta compatible. Un anuncio o datos inciertos requieren revisión. No sumar semanas.',9);
                $put(28,60,$op==='arriendo'&&isset($report['searchStats'])?'Búsquedas únicas por primer anuncio consultado. Una búsqueda con varias zonas cuenta una vez.':($op==='arriendo'&&$report['evidence']?'Pedidos y notas · '.$report['base'].' de '.$report['year'].'. Los precios por ruta son estimaciones para confirmar.':
                    'Solo señales de anuncios. Las consultas pueden repetirse. Pedidos y notas pendientes para esta línea.'),9);
                $put(28,28,'SKC    /    USO INTERNO      ·      Propuesta operativa sin cambio de presupuesto',9,true,$green);
                $put(515,28,'Pág. '.(count($pages)+1),9,true);
                $pages[]=$page;
            }
        }
        return AdvisorMonthlyPdf::encode($pages);
    }
}
