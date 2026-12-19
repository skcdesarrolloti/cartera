<?php
declare(strict_types=1);
namespace App\Services;

final class DemandRecovery
{
    public const SALES=[
        'Asignación'=>[null,null,5],
        'Primera gestión'=>[30,60,120],
        'Propuesta de compra'=>[120,240,480],
        'Seguimiento'=>[480,960,1440],
        'Estancamiento'=>[1440,null,1920],
    ];

    public static function target(\mysqli $db,string $line,int $year,?string $new=null):float
    {
        $db->query("CREATE TABLE IF NOT EXISTS cartera_demanda_metas (
            linea VARCHAR(12) NOT NULL, anio SMALLINT NOT NULL, porcentaje DECIMAL(5,2) NOT NULL,
            actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(linea,anio))");
        if($new!==null){
            $new=str_replace(',','.',trim($new));
            if(!preg_match('/^\d{1,3}(\.\d{1,2})?$/D',$new)||(float)$new>100)throw new \InvalidArgumentException();
            $stmt=$db->prepare('INSERT INTO cartera_demanda_metas(linea,anio,porcentaje) VALUES (?,?,?) ON DUPLICATE KEY UPDATE porcentaje=?');
            $stmt->bind_param('siss',$line,$year,$new,$new);
            if(!$stmt->execute())throw new \RuntimeException();
        }
        $stmt=$db->prepare('SELECT porcentaje FROM cartera_demanda_metas WHERE linea=? AND anio=?');
        $stmt->bind_param('si',$line,$year);
        $stmt->execute();
        $stmt->bind_result($rate);
        return $stmt->fetch()?(float)$rate:7.0;
    }

    // Solo eventos reales de la misma búsqueda. Nunca usar la fecha de la simulación.
    public static function outcome(array $chain,array $events,int $cut):?array
    {
        $start=$end=null;
        foreach($chain as $ticket=>$row){
            foreach($events[$ticket]??[] as $event){
                [$type,$date,$source,$precision]=$event;
                if($source!=='real'||$precision==='dia'||!$date||!($at=strtotime($date))||$at>=$cut)continue;
                if($type==='intervencion_sin_respuesta')$start=min($start??$at,$at);
                if($type==='entrega'&&($row['estado']['comercial']??'')==='Entregado')$end=min($end??$at,$at);
            }
        }
        if(!$start)return null;
        return [gmdate('Y-m',$start-18000),(int)($end&&$end>$start)];
    }

    public static function sales(int $year,int $month,int $cut,int $id):array
    {
        if(!$cut||$month>$cut)return [];
        $q=['route'=>'reportes/tickets','year'=>$year,'tema'=>'Venta'];
        $queries=['roster'=>$q+['month_from'=>1,'month_to'=>$cut]];
        if($month||$id){
            foreach($month?[$month]:range(1,$cut) as $m)$queries[$m]=$q+['month'=>$m];
        }
        $result=[];
        foreach(array_chunk($queries,4,true) as $batch){
            foreach(ReportesApi::many($batch,6,35) as $key=>[$body,$http]){
                $d=json_decode((string)$body,true);
                if($http!==200||!ReportesApi::valid($d)||(int)($d['year']??$year)!==$year||
                    strtolower($d['filters']['tema']??'')!=='venta')continue;
                $result[$key]=$d;
            }
        }
        $people=$series=$byAgent=$recovery=[];
        $roster=$result['roster']??[];
        // Usar la clave de empleado cuando el grupo tiene un único responsable.
        foreach($roster['por_funcionario']??[] as $r){
            $name=trim($r['funcionario']??$r['categoria']??'Sin asignar');
            $key=(int)($r['id_empleado']??0)?:crc32('venta:'.$name)?:1;
            if(isset($people[$key]))return [];
            $people[$key]=$name;
        }
        if($id&&!isset($people[$id]))return compact('people');
        foreach($roster['serie_mensual']??[] as $r){
            $m=(int)($r['month']??0);
            if($m<1||$m>$cut||($month&&$month!==$m)||!isset($r['total']))continue;
            $series[$m]=(int)$r['total'];
            if($month||$id){
                $rows=$result[$m]['por_funcionario']??null;
                if(!is_array($rows)||array_sum(array_column($rows,'total'))!==$series[$m])return compact('people');
                if($id)$series[$m]=self::countFor($rows,$people[$id]);
            }
        }
        $rows=($month?$result[$month]??[]:$roster)['por_funcionario']??[];
        if($id)$byAgent[]=[$people[$id],self::countFor($rows,$people[$id])];
        else foreach($rows as $r)$byAgent[]=[$r['funcionario']??$r['categoria']??'Sin asignar',(int)$r['total']];
        if(!$series||array_sum($series)!==array_sum(array_column($byAgent,1)))return compact('people');
        // Extensión opcional del informe. Totales únicos ya conciliados en origen.
        foreach(($month?$result[$month]??[]:$roster)['recuperacion_mensual']??[] as $r){
            $ym=$r['mes']??'';
            if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$ym)||(int)substr($ym,0,4)!==$year||(int)substr($ym,5)<max(1,$month)||(int)substr($ym,5)>$cut)continue;
            if(($r['funcionario']??null)!==($id?$people[$id]:null))continue;
            $n=(int)($r['intervenidas']??0);
            $won=(int)($r['vendidas']??-1);
            if($n>0&&$won>=0&&$won<=$n)$recovery[$ym]=[$n,$won];
        }
        ksort($recovery);
        return compact('people','series','byAgent','recovery');
    }

    private static function countFor(array $rows,string $name):int
    {
        foreach($rows as $r){
            if(trim($r['funcionario']??$r['categoria']??'Sin asignar')===$name)return (int)$r['total'];
        }
        return 0;
    }
}
