<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorScore
{
    private const ITEMS=[
        'valores'=>['Negocios en COP','entryCop'],
        'num_negocios'=>['Negocios',9],
        'captaciones'=>['Captaciones',5],
        'club_pph'=>['Club PPH',4],
        'precaptaciones'=>['Precaptaciones',3],
        'estudios'=>['Estudios de aseguradora',14],
        'avisos'=>['Avisos nuevos',null],
        'actualizaciones'=>['Inmuebles actualizados',null],
        'tickets'=>['Cumplimiento de tickets',null],
    ];

    public static function load(int $year,int $month,int $cut,int $id,array $budgets,array $results):array
    {
        $queries=['rules'=>['route'=>'compensacion/variables','perfil'=>'consultor']];
        if($cut&&$id<900000000){
            foreach(['valores'=>'Numero de negocios','captaciones'=>'Captaciones','precaptaciones'=>'Precaptaciones','estudios'=>'Estudios a la aseguradora'] as $key=>$label){
                $queries[$key]=['route'=>'ejecucion/mensual','year'=>$year,'area'=>'Arrendamientos',
                    'tipo'=>$label,'tipo_valor'=>$key==='valores'?'valor':'cantidad','id_empleado'=>$id,'incluir_detalle'=>1];
            }
            $queries['history']=['route'=>'compensacion/informe-anual','perfil'=>'consultor','year'=>$year];
            $queries['conversion']=['route'=>'reportes/precaptaciones/conversion'];
        }
        $api=[];
        try{
            foreach(ReportesApi::many($queries) as $key=>[$raw,$status]){
                if($status!==200)continue;
                $response=json_decode($raw,true);
                if(is_array($response)&&($response['success']??true)===true)$api[$key]=$response;
            }
        }catch(\Throwable){error_log('Consulta de indicadores de Arriendos incompleta');}
        return self::build($year,$month,$cut,$id,$budgets,$results,$api);
    }

    public static function build(int $year,int $month,int $cut,int $id,array $budgets,array $results,array $api):array
    {
        $plans=$history=$conversion=$rules=[];
        foreach($api['rules']['variables']??[] as $rule)$rules[$rule['id']]=$rule;
        foreach($budgets as $b){
            if((int)$b['year']!==$year||(int)$b['id_area']!==1||(int)$b['id_empleado']!==$id)continue;
            $key=(int)$b['id_tipo'];
            if($b['tipo_valor']==='valor'&&in_array($key,[9,10],true))$key='entryCop';
            elseif($b['tipo_valor']!=='cantidad')continue;
            $plans[(int)$b['month']][$key][]=$b['value']??null;
        }
        $plan=static function($m,$key)use($plans){
            $v=$plans[$m][$key]??[];
            return count($v)===1&&is_numeric($v[0])?(float)$v[0]:null;
        };
        foreach($api['history']['resultados']??[] as $row){
            $n=(int)$row['mes_num'];
            if($row['perfil']!=='consultor'||(int)$row['year']!==$year||(int)$row['id_empleado']!==$id||$n<1||$n>$cut)continue;
            foreach($row['variables']??[] as $var)$history[$n][$var['id']][]=$var;
        }
        foreach($api['conversion']['filas_registro']??[] as $row){
            $n=(int)$row['month'];
            if((int)$row['year']===$year&&(int)$row['funcionario_id']===$id&&$n>0&&$n<=$cut)$conversion[$n][]=$row;
        }
        $end=$month?:($cut?:12);
        $selected=$month?[$month]:range(1,$end);
        $fmt=static fn($v,$ratio=false)=>$v===null?'—':number_format($v,$ratio?2:0,',','.').($ratio?' %':'');
        $rows=[];$hints=[];$volumes=[];
        $off=$month&&$plan($month,3)===0.0&&$plan($month,5)===0.0;
        foreach(self::ITEMS as $key=>[$label,$code]){
            $rate=$code===null;
            $rule=$rules[$key]??[];
            $ref=$rule['historialThreshold']??null;
            $real=$goals=$weights=$scores=$own=[];
            $manual=false;
            foreach($selected as $n){
                $list=$history[$n][$key]??[];
                $v=count($list)===1?$list[0]:[];
                if(isset($v['peso_pct']))$weights[]=$v['peso_pct'];
                if(is_numeric($v['cumpl']??null))$scores[]=(float)$v['cumpl'];
                if(isset($v['cumpl_manual']))$manual=true;
                if($rate)continue;
                if(is_numeric($v['real']??null))$real[]=$v['real'];
                $goal=$v['ppto']??$plan($n,$code);
                if(is_numeric($goal))$goals[]=$goal;
                $val=$results[$n][$code===14?'total':$code]??null;
                if(is_numeric($val))$own[]=$val;
            }
            $count=count($selected);
            $weight=$weights?(count(array_unique($weights))===1?$weights[0]:null):($rule['peso']??null);
            $target=$rate?($off?null:$ref):(count($goals)===$count?array_sum($goals):null);
            $value=count($real)===$count?array_sum($real):null;
            $score=count($scores)===$count?array_sum($scores)/$count:null;
            if($rate){
                if(!$manual&&$score!==null&&is_numeric($target))$value=$score*$target;
            }else{
                if(!$month)$score=$target>0&&$value!==null?$value/$target:null;
                $volumes[$key]=$value;
                if($value!==null&&count($own)===$count&&abs($value-array_sum($own))>.005){
                    $hints[]=$label.' · Compensación '.$fmt($value).' / Arriendos '.$fmt(array_sum($own)).' / diferencia '.$fmt($value-array_sum($own));
                }
            }
            $rows[]=[$label,$weight===null?'—':$fmt($weight).' %',$fmt($target,$rate),$fmt($value,$rate),AdvisorReview::pct($score,1),$score];
        }
        $totals=array_fill_keys(['total','contactadas','convertidas','publicadas'],0);
        $valid=true;$series=[];$empty=[];
        foreach($api['precaptaciones']['items']??[] as $item){
            if(($item['detalle']??null)===[]&&is_numeric($item['ejecutado']??null)&&(float)$item['ejecutado']===0.0)
                $empty[(int)$item['month']]=true;
        }
        for($n=1;$n<=$end;$n++){
            $list=$conversion[$n]??[];
            $goal=$plan($n,56);
            $inactive=$plan($n,3)===0.0&&$plan($n,5)===0.0;
            if($inactive)$goal=null;
            if($n>$cut||count($list)!==1){
                if(count($list)>1||(!$inactive&&!isset($empty[$n])))$valid=false;
            }else{
                foreach($totals as $k=>$sum){
                    if(!is_numeric($list[0][$k]??null)||$list[0][$k]<0||$list[0][$k]>$list[0]['total'])$valid=false;
                    else $totals[$k]+=(int)$list[0][$k];
                }
            }
            $pct=$valid&&$totals['total']&&$n<=$cut?100*$totals['publicadas']/$totals['total']:null;
            $series[$n]=[$pct,$goal];
        }
        if(!$valid||$end>$cut)$totals=array_fill_keys(array_keys($totals),null);
        [$actual,$goal]=$series[$end];
        $rows[]=['Efectividad acumulada','Sin peso',$fmt($goal,true),$fmt($actual,true),AdvisorReview::pct($actual,$goal),$goal>0&&$actual!==null?$actual/$goal:null];
        $breakdown=[];
        foreach(['valores','captaciones','precaptaciones','estudios'] as $key){
            if(!isset($volumes[$key]))continue;
            $items=$api[$key]['items']??[];
            $seen=$months=$deltas=[];$own=$mixed=$sale=$other=$fees=0;
            foreach($items as $item){
                $n=(int)$item['month'];
                if(!in_array($n,$selected,true))continue;
                if(isset($months[$n])||!is_array($item['detalle']??null))continue 2;
                $months[$n]=true;
                if($key==='captaciones'){
                    $delta=$history[$n][$key][0]['real']-count($item['detalle']);
                    if($delta)$deltas[]=sprintf('%02d/%d %+d',$n,$year,$delta);
                }
                foreach($item['detalle'] as $event){
                    $uid=$event['_ID']??null;
                    if(!$uid||isset($seen[$uid])||!isset($event['id_empleado']))continue 3;
                    $seen[$uid]=true;
                    $mine=(int)$event['id_empleado']===$id;
                    if($key==='valores'){
                        if(!is_numeric($event['total_valor']??null)||!is_numeric($event['valor_administracion']??null))continue 3;
                        if(!$mine)$other+=$event['total_valor'];
                        else{
                            $fees+=$event['valor_administracion'];
                            $own+=$event['total_valor']-$event['valor_administracion'];
                        }
                    }elseif(!$mine)$other++;
                    elseif($key==='estudios')$own++;
                    else{
                        switch(mb_strtolower(trim($event['categoria']??''))){
                            case 'arriendo':$own++;break;
                            case 'venta':$sale++;break;
                            case 'arriendo/venta':case 'arriendo o venta':case 'arriendo y venta':$mixed++;break;
                            default:continue 4;
                        }
                    }
                }
            }
            if(count($months)!==count($selected))continue;
            $gap=$volumes[$key]-$own-$mixed-$sale-$other-$fees;
            $detail=match($key){
                'valores'=>'Canon '.$fmt($own).' + administración '.$fmt($fees).' + otros responsables '.$fmt($other),
                'estudios'=>'Propios '.$own.' + otros responsables '.$other,
                default=>'Arriendo '.$own.' + mixtos '.$mixed.' + venta '.$sale.' + otros responsables '.$other
            };
            if($deltas)$breakdown[]='Captaciones · cierre menos detalle mensual · '.implode(', ',$deltas);
            $breakdown[]=self::ITEMS[$key][0].' · '.$detail.($gap?' · pendiente '.$fmt($gap):'');
        }
        $scope=$month?($conversion[$month][0]['total']??null):$totals['total'];
        if($scope!==null&&isset($volumes['precaptaciones'])&&$scope!=$volumes['precaptaciones'])
            $hints[]='Diferencia frente a las '.$fmt($scope).' precaptaciones por registro de origen · '.$fmt($volumes['precaptaciones']-$scope).'.';
        $notes=[
            'Los seis primeros KPI usan los cierres de Compensación. Sin cierre se muestra solo la meta disponible.',
            'Avisos, actualización y tickets se estiman con el cumplimiento guardado y la referencia vigente.',
            'En el año se promedian esos tres porcentajes mensuales por separado. El guion indica falta de base.',
            'Arriendos usa canon sin administración y actividad propia. Verifica las diferencias antes de evaluar.'
        ];
        if($off)array_unshift($notes,'Mes sin actividad presupuestada. No se evalúa.');
        return compact('rows','totals','series','hints','notes','end','off','breakdown');
    }
}
