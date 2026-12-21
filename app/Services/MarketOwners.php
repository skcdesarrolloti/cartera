<?php
declare(strict_types=1);
namespace App\Services;

final class MarketOwners
{
    public const LABELS=['Mínimo','Objetivo','Superior'];

    public static function actual(int $year,int $month,int $cut):array
    {
        $start=sprintf('%04d-%02d-01',$year,$month?:1);
        $end=(new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month?:$cut)))->format('Y-m-t');
        $report=AdvisorReview::readSeries(['current'=>[
            'route'=>'reportes/mercadeo/oportunidades','linea'=>'arriendo','fecha_base'=>'creada_en',
            'desde'=>$start,'hasta'=>$end,'limite'=>1,'rol'=>'gerencia','incluir_resumen'=>1
        ]])['current']??[];
        $summary=$report['resumen']??[];
        if(($report['filters']['linea']??'arriendo')!=='arriendo'||empty($summary['cohorte']))return [];
        $totals=[];$all=0;
        foreach($summary['cohorte'] as $row){
            $all+=self::number($row['oportunidades']);
            $date=substr($row['mes'],0,7).'-01';
            if($date<$start||$date>$end)continue;
            foreach(['n'=>'oportunidades','q'=>'calificadas','cap'=>'captadas','pub'=>'publicadas'] as $key=>$field){
                $value=self::number($row[$field]);
                if($value>$row['oportunidades'])return [];
                $totals[$key]=($totals[$key]??0)+$value;
            }
        }
        return $all===self::number($summary['total']['oportunidades']??null)?$totals:[];
    }

    public static function load(int $year,?string &$notice=null):array
    {
        $prior=$year-1;
        $cut=StrategicObjectivesService::closedMonth($prior);
        if($cut<11)return [];
        $from="$prior-01-01";
        $to=sprintf('%d-%02d-%02d',$prior,$cut,$cut===11?30:31);
        $query=[
            'route'=>'reportes/mercadeo/oportunidades','linea'=>'arriendo','fecha_base'=>'creada_en',
            'desde'=>$from,'hasta'=>$to,
            'incluir_resumen'=>1,'limite'=>1,'rol'=>'gerencia'
        ];
        $reports=ReportesApi::many(['owners'=>$query,'all'=>['linea'=>'todas']+$query,
            'pending'=>['linea'=>'todas','estado'=>'en_gestion,pausada,perdida,descartada','limite'=>500,'incluir_resumen'=>0]+$query]);
        [$raw,$status]=$reports['owners']??[false,0];
        $report=json_decode((string)$raw,true);
        if($status!==200||empty($report['success'])){
            $notice="La consulta de oportunidades no devolvió datos válidos (HTTP $status).";
            if($status===400&&is_string($report['message']??null)&&preg_match('/^[\pL\d ,.:_()\/-]{1,180}$/uD',$report['message']))$notice.=' '.$report['message'];
            return [];
        }
        $rows=$report['resumen']['cohorte']??[];
        $sum=array_sum(array_column($rows,'oportunidades'));
        $declared=(int)($report['resumen']['total']['oportunidades']??-1);
        $dates=array_column($rows,'mes');
        $range=$dates?min($dates).' a '.max($dates):'sin fechas';
        $notice="Control de la fuente · $range · ".count($rows)." filas · suma $sum · total informado $declared.";
        $result=self::build($report,$prior,$cut);
        if($result){
            $notice='';
            [$allRaw,$allStatus]=$reports['all']??[false,0];
            $all=json_decode((string)$allRaw,true);
            if($allStatus===200&&!empty($all['success'])&&($all['filters']['linea']??'todas')==='todas'){
                try{
                    $control=self::build($all,$prior,$cut,'todas');
                    if($control){
                        $result['control']=$control['total'];
                        [$body,$code]=$reports['pending']??[false,0];
                        if($code===200)$result['review']=self::review(json_decode((string)$body,true)?:[],$from,$to,$control['total']);
                    }
                }catch(\Throwable){error_log('Control de oportunidades de todas las líneas no disponible');}
            }
        }
        return $result;
    }

    public static function review(array $payload,string $from,string $to,array $control):array
    {
        if(empty($payload['success'])||!empty($payload['siguiente_cursor']))return [];
        $rows=[];$lost=0;
        foreach($payload['oportunidades']??[] as $record){
            $g=$record['gestion']??[];
            $date=substr((string)($g['creada_en']??''),0,10);
            if($date<$from||$date>$to)continue;
            $id=(int)($record['id_ticket_captacion']??0);
            if(!$id||isset($rows[$id])||!empty($record['resultado']['id_captacion']))return [];
            $state=$g['estado']??'';
            if($state==='perdida')$lost++;
            $rows[$id]=[$date,$state,$g['estado_comercial']??'',$record['modalidad']??'',
                $g['motivo_perdida']['categoria']??'',$g['motivo_perdida']['codigo']??''];
        }
        if(count($rows)!==$control['n']-$control['cap']||$lost!==$control['lost'])return [];
        ksort($rows);
        return $rows;
    }

    private static function number($v):int
    {
        if(!is_numeric($v)||$v<0||(int)$v!=$v)throw new \UnexpectedValueException('Conteo inválido');
        return (int)$v;
    }

    public static function build(array $response,int $prior,int $cut,string $line='arriendo'):array
    {
        $summary=$response['resumen']??[];
        if(!in_array($cut,[11,12],true)||empty($summary['cohorte'])||
            ($summary['fecha_base']??'creada_en')!=='creada_en'||($response['filters']['linea']??$line)!==$line)return [];
        $channels=[];$reported=0;
        foreach($summary['cohorte'] as $r){
            $date=(string)$r['mes'];
            if(!preg_match('/^(\d{4})-(\d{1,2})(?:-01)?$/D',$date,$parts))return [];
            $m=(int)$parts[2];
            if($m<1||$m>12)return [];
            $reported+=self::number($r['oportunidades']);
            if((int)$parts[1]!==$prior||$m<1||$m>$cut)continue;
            $name=trim((string)($r['canal']??''))?:'Sin canal';
            $n=self::number($r['oportunidades']);
            if(!$n)continue;
            $data=['n'=>$n,'q'=>self::number($r['calificadas']),'cap'=>self::number($r['captadas']),
                'pub'=>self::number($r['publicadas']),'lost'=>self::number($r['perdidas'])];
            foreach([30,60] as $days){
                $stats=$r['conversion_'.$days];
                $data['w'.$days]=self::number($stats['captadas']);
                $data['n'.$days]=self::number($stats['observables']);
                if($data['w'.$days]>$data['n'.$days]||$data['n'.$days]>$n)return [];
            }
            foreach($data as $key=>$value){
                if($value>$n)return [];
                $channels[$name][$m][$key]=($channels[$name][$m][$key]??0)+$value;
            }
        }
        if(!$channels)return [];
        ksort($channels);
        $totals=$months=$total=[];
        foreach($channels as $name=>$series)foreach($series as $m=>$row)foreach($row as $k=>$val){
            $totals[$name][$k]=($totals[$name][$k]??0)+$val;
            $months[$m][$k]=($months[$m][$k]??0)+$val;
            $total[$k]=($total[$k]??0)+$val;
        }
        if($reported!==self::number($summary['total']['oportunidades']??null))return [];
        uasort($totals,static fn($a,$b)=>$b['n']<=>$a['n']);
        $target=(int)ceil($total['n']*12/$cut);
        $levels=[(int)ceil($target*0.9),$target,intdiv($target*110+99,100)];
        $plans=[];
        foreach($levels as $i=>$amount){
            $byChannel=AdvisorReview::spread($amount,array_map(static fn($r)=>$r['n'],$totals));
            foreach($byChannel as $name=>$qty){
                $weights=[];
                for($m=1;$m<=12;$m++)$weights[$m]=$m>$cut?$totals[$name]['n']:($channels[$name][$m]['n']??0)*$cut;
                $plans[$i][$name]=AdvisorReview::spread($qty,$weights);
            }
        }
        $reliable=[];
        foreach($response['cobertura']??[] as $field=>$row){
            if(is_array($row)&&is_string($field)&&preg_match('/campana|generadora|solicitud_mercadeo|canal_origen/',$field))
                $reliable[$field]=[self::number($row['con_dato']??0),$row['fiable_desde']??null];
        }
        return compact('prior','cut','channels','totals','months','total','levels','plans','reliable');
    }
}
