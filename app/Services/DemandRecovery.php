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
        $q=['year'=>$year,'tema'=>'Venta','month_from'=>1,'month_to'=>$cut];
        $queries=['roster'=>['route'=>'reportes/tickets']+$q];
        if($id||$month)$queries['filtered']=['route'=>'reportes/tickets','month_from'=>$month?:1,'month_to'=>$month?:$cut]+($id?['id_empleado'=>$id]:[])+$q;
        $result=[];
        foreach(ReportesApi::many($queries,6,35) as $key=>[$body,$http]){
            $d=json_decode((string)$body,true);
            $filters=$d['filters']??[];
            if($http!==200||!ReportesApi::valid($d)||(int)($d['year']??$year)!==$year||
               strtolower($filters['tema']??'')!=='venta'||(int)($filters['id_empleado']??0)!==($queries[$key]['id_empleado']??0))continue;
            $result[$key]=$d;
        }
        $people=$series=$byAgent=[];
        foreach($result['roster']['por_funcionario']??[] as $r){
            $key=(int)($r['id_empleado']??$r['func_id']??0);
            if($key)$people[$key]=$r['funcionario']??$r['categoria']??"Consultor #$key";
        }
        $d=$result[$id||$month?'filtered':'roster']??[];
        foreach($d['serie_mensual']??[] as $r){
            $m=(int)($r['month']??0);
            if($m>=1&&$m<=$cut&&(!$month||$m===$month)&&isset($r['total']))$series[$m]=(int)$r['total'];
        }
        foreach($d['por_funcionario']??[] as $r){
            if(isset($r['total']))$byAgent[]=[$r['funcionario']??$r['categoria']??'Sin asignar',(int)$r['total']];
        }
        if(!$series||array_sum($series)!==array_sum(array_column($byAgent,1)))$series=$byAgent=[];
        return compact('people','series','byAgent');
    }
}
