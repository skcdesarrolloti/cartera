<?php
declare(strict_types=1);
namespace App\Services;

final class MarketIntelligence
{
    public static function channels(array $rows,int $year,int $month,int $cut,?int $expected,?int $linked):array
    {
        if(!$cut||$month>$cut||!$expected)return [];
        $groups=[];
        foreach($rows as $r){
            $m=(int)$r['month'];
            if((int)$r['year']!==$year||$m<1||$m>$cut||($month&&$month!==$m))continue;
            $name=trim($r['medio']??'')?:'Sin medio';
            $name=match(mb_strtolower($name)){
                'finca raíz','fincaraiz','finca raiz'=>'Finca Raíz','ciencuadras','cien cuadras'=>'Cien Cuadras',
                'proppit'=>'Proppit','mercado libre','mercadolibre'=>'Mercado Libre',default=>$name};
            $kind=in_array($name,['Finca Raíz','Cien Cuadras','Proppit','Mercado Libre'],true)?'Portales':'Otros medios';
            foreach(['tareas','con_estudio','con_aprobado','colocadas','canon'] as $field){
                if(!is_numeric($r[$field]??null)||$r[$field]<0)return [];
                $groups[$kind][$name][$field]=($groups[$kind][$name][$field]??0)+$r[$field];
            }
        }
        $all=array_merge($groups['Portales']??[],$groups['Otros medios']??[]);
        if(array_sum(array_column($all,'tareas'))!=$expected||array_sum(array_column($all,'con_estudio'))!=$linked)return [];
        $out=[];
        foreach(['Portales','Otros medios'] as $kind){
            $list=$groups[$kind]??[];
            uasort($list,static fn($a,$b)=>$b['tareas']<=>$a['tareas']);
            foreach($list as $name=>$line){
                $n=$line['tareas'];$studies=$line['con_estudio'];$won=$line['colocadas'];
                if(!$n)continue;
                $line['action']=match(true){
                    !$studies=>'Revisar precio, ubicación y ficha de los anuncios.',
                    !$line['con_aprobado']=>'Validar requisitos antes del estudio.',
                    !$won=>'Revisar aprobaciones sin entrega y tiempos de firma.',
                    default=>'Identificar los anuncios que generaron entregas y replicar sus atributos.'
                };
                $out[$kind][$name]=$line;
            }
        }
        return $out;
    }

    public static function diagnosis(array $groups,array $market):array
    {
        $out=[];
        $portals=$groups['Portales']??[];
        $all=array_sum(array_column($portals,'tareas'));
        $won=array_sum(array_column($portals,'colocadas'));
        if($all)$out['Embudo de arriendo']="$won colocaciones vinculadas a $all tareas de portales (".AdvisorReview::pct($won,$all).'). Cada tarea cuenta una vez por etapa. Los casos abiertos pueden avanzar.';
        else $out['Embudo de arriendo']='Falta conciliar los resultados por medio. No calificar la conversión.';
        foreach($portals as $name=>$r){
            $n=$r['tareas'];$s=$r['con_estudio'];$a=$r['con_aprobado'];$d=$r['colocadas'];
            if($n<$s||$s<$a||$a<$d){
                $out[$name]='Etapas incompatibles. Conciliar identificadores y fechas antes de atribuir diferencias.';
                continue;
            }
            $text=($n-$s).' sin estudio, '.($s-$a).' con estudio sin aprobación y '.($a-$d).' con aprobación sin colocación. ';
            $text.=match(true){
                $n<30=>'Muestra pequeña. Probar otra rotación antes de ampliar inversión.',
                $s/$n<.10=>'Revisar precio, ficha y primera respuesta de los anuncios sin estudio.',
                $s>0&&$a/$s<.60=>'Contrastar requisitos y motivos de rechazo antes de remitir más solicitudes.',
                $a>$d=>'Revisar aprobaciones pendientes de firma y fecha de entrega.',
                default=>'Identificar los anuncios con entregas y probar fichas comparables.'
            };
            $out[$name]=$text;
        }
        $media=$market['media']??[];
        if($media)$out['Ventas · origen de tickets']=implode(' · ',array_map(static fn($k)=>$k.' '.$media[$k],array_keys(array_slice($media,0,8,true)))).'. Verificar escrituras y precio de cierre antes de medir rentabilidad.';
        $live=$market['current']??[];
        if($live){
            $published=count($market['counts']??[])===3?array_sum($market['counts']):'pendiente';
            $out['Inventario actual · '.$live['date']]='Anuncios en Reportes · '.$published.'. Referencias depuradas · '.count($live['units']).'. Mixtos ocupados aptos solo para venta · '.$live['occupied'].'. Confirmar en cada portal antes de retirar o promover.';
            foreach(array_count_values(array_column($live['issues'],0)) as $label=>$number)$out[$label]="$number casos. Revisar referencias en Oferta inmobiliaria.";
        }
        $quota=[];
        foreach(MarketInventory::PACKAGES as $key=>$title)$quota[]=$title.' '.($market['quotas'][$key]??'pendiente');
        $out['Cupos asignados internamente']=implode(' / ',$quota).'.';
        $out['Pendiente de verificar en cada proveedor']='Cruzar contrato y factura con el listado de anuncios activos, rechazos, precio y vigencia de las promociones. Falta confirmar consumo real y costo por negocio. El canon no es el ingreso de la inmobiliaria.';
        $out['Próxima revisión']='Mercadeo verifica disponibilidad y reasigna cupos libres confirmados. Supervisión revisa avances y registra compromisos. Comparar las mismas tareas a 30 y 60 días.';
        return $out;
    }

    public static function pdf(array $groups,string $period,array $market=[]):string
    {
        $pages=[];$page='';$y=0;
        $put=static function(int $x,int $top,string $text,int $size=10,bool $bold=false,string $ink='0.08 0.2 0.32')use(&$page){
            $s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/\s+/u',' ',$text));
            $page.="$ink rg BT /".($bold?'F2':'F1')." $size Tf $x $top Td (".strtr($s,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj ET\n";
        };
        $start=static function()use(&$page,&$pages,$period,$put,&$y){
            if($page!=='')$pages[]=$page;
            $page="0.045 0.16 0.26 rg 0 746 595 96 re f\n0 0.58 0.49 rg 34 746 90 5 re f\n";
            $put(34,810,'SKC   /   INTELIGENCIA DE MERCADOS      ·      '.$period,11,true,'0.6 0.89 0.82');
            $put(34,780,'Portales y medios de origen',20,true,'1 1 1');
            $put(34,27,'Uso interno    /    Supervisión y Mercadeo    /    Empresa consolidada',9);
            $put(510,27,'Página '.(count($pages)+1),9);$y=709;
        };
        $start();
        $put(34,$y,'Tareas creadas en el período. Una tarea se cuenta una vez en cada etapa que alcanzó.',10);
        $y-=17;$put(34,$y,'Las colocaciones vinculadas pueden ocurrir después. Los dos porcentajes se calculan sobre tareas.',10);
        $y-=31;
        $cells=static function(array $values,bool $head=false)use(&$y,&$page,$put){
            $page.=($head?'0.85 0.92 0.96':'0.95 0.97 0.98').' rg 34 '.($y-7)." 527 21 re f\n";
            foreach($values as $i=>$v)$put([39,155,200,260,319,379,425,484][$i],$y,(string)$v,8,$head||$i===0);
            $y-=23;
        };
        foreach($groups as $kind=>$rows){
            if($y<180)$start();
            $columns=['Medio','Tareas','Con estudio','% estudio','Con aprob.','Coloc.','% coloc.','Canon COP'];
            $put(34,$y,$kind,13,true,'0 0.41 0.37');$y-=24;$cells($columns,true);
            $total=[];
            foreach(['tareas','con_estudio','con_aprobado','colocadas','canon'] as $k)$total[$k]=array_sum(array_column($rows,$k));
            foreach($rows+['Total '.$kind=>$total] as $key=>$r){
                if($y<77){$start();$cells($columns,true);}
                $n=$r['tareas'];
                $cells([mb_strimwidth((string)$key,0,23,'…'),$n,$r['con_estudio'],AdvisorReview::pct($r['con_estudio'],$n),
                    $r['con_aprobado'],$r['colocadas'],AdvisorReview::pct($r['colocadas'],$n),number_format($r['canon'],0,',','.')],!isset($r['action']));
            }
            $y-=15;
        }
        $start();
        $put(34,$y,'Diagnóstico y acciones por canal',14,true,'0 0.41 0.37');$y-=24;
        $put(34,$y,'Las diferencias entre etapas son señales para investigar. No demuestran una falla de atención.',9);$y-=22;
        foreach(self::diagnosis($groups,$market) as $name=>$message){
            $lines=explode("\n",wordwrap($message,94,"\n",true));
            if($y<85+count($lines)*14)$start();
            $put(34,$y,$name,11,true,'0 0.41 0.37');$y-=18;
            foreach($lines as $line){$put(34,$y,$line,9);$y-=14;}
            $y-=11;
        }
        $pages[]=$page;
        return AdvisorMonthlyPdf::encode($pages);
    }

    public static function load(int $year,int $month,int $cut,array $auth,array $options=[]):array
    {
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $liveMonth=$month&&$year===(int)$now->format('Y')&&$month===(int)$now->format('n');
        $through=$liveMonth?$now->format('Y-m-d'):null;
        $closedCut=$cut;
        if($liveMonth)$cut=$month;
        $queries=RentalDemand::queries($year,$month,0,$cut,'oferta');
        $queries['times']=['route'=>'reportes/colocaciones/indicadores'];
        $closed=$cut&&$month<=$cut;
        if($closed)$queries['sales']=['route'=>'reportes/tickets','tema'=>'Venta','year'=>$year]+($month?['month'=>$month]:['month_from'=>1,'month_to'=>$cut]);
        foreach(MarketOrigins::queries($year,$month,$cut) as $key=>$query){
            if($liveMonth)$query['day_to']=min((int)$now->format('j'),(int)(new \DateTimeImmutable(sprintf('%d-%02d-01',$query['year'],$month)))->format('t'));
            $queries[$key]=$query;
        }
        $source=$closed?RentalDemand::read($queries):[];
        $origins=MarketOrigins::build($source,$month,$cut);
        $tot=$source['company']['totales']??[];
        $channels=self::channels($source['times']['embudo_medio']??[],$year,$month,$closedCut,
            isset($tot['total_tickets'])?(int)$tot['total_tickets']:null,isset($tot['tickets_con_estudio'])?(int)$tot['tickets_con_estudio']:null);
        $supply=[];$profiles=null;
        if($closed){
            try{$supply=DistrictCoverage::load($year,$month?:$cut,'',$month?:1,true,$through,$options);}
            catch(\Throwable){error_log('Inventario al corte pendiente');}
        }
        if($closed&&$tot){
            try{
                $scope=RentalDemand::funnel($source['company']['por_funcionario_estado_comercial']??[],(int)$tot['total_tickets']);
                $details=DemandJourney::read($auth,$year,$month,$cut,0,'barrios',0);
                if(isset($details['valid'])&&$details['valid']===($scope['total']['tasks']??null))$profiles=$details['evidence']['profiles']??null;
            }catch(\Throwable){error_log('Cobertura comercial pendiente');}
        }
        $offer=RentalOffer::load($year,$month,$cut,0,$profiles,$supply,true);
        $market=MarketInventory::load($year,$month,$cut,$source['sales']??[],$profiles,$supply,$options,$offer['goals'][$month][5]??null);
        $growth=MarketGrowth::build($offer,$source['times']??[],$year,$month,$closedCut);
        unset($offer['growthSources']);
        return compact('channels','offer','market','origins','through','growth');
    }
}
