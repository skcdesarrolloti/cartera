<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorAmounts
{
    public const LABELS=[
        'tasks'=>'Tareas de arriendo','linked'=>'Tareas con estudio',
        'captureCop'=>'Cánones ofertados en captaciones','studyCop'=>'Valor de estudios',
        9=>'Nuevos negocios','entryCop'=>'Cánones de entrada','entryFee'=>'Cuotas de administración de entrada',
        'entryGross'=>'Entradas con administración','avgIn'=>'Canon promedio de entrada',
        50=>'Desocupaciones',49=>'Cánones de salida','exitFee'=>'Cuotas de administración de salida',
        'exitGross'=>'Salidas con administración','avgOut'=>'Canon promedio de salida',
        'net'=>'Saldo de contratos','netCop'=>'Saldo de cánones'
    ];
    public static function number($v,bool $cop=true):string
    {
        if(!is_numeric($v))return '—';
        return ($cop?'$ ':'').number_format((float)$v,$cop&&round((float)$v,2)!==round((float)$v)?2:0,',','.');
    }
    public static function isMoney($k):bool{return !in_array($k,[9,50,'tasks','linked','net'],true);}
    public static function derive(array $r):array
    {
        foreach([['entryCop',9,'avgIn'],[49,50,'avgOut']] as [$key,$n,$avg])
            if(isset($r[$key])&&($r[$n]??0)>0)$r[$avg]=round($r[$key]/$r[$n],2);
        if(isset($r[9],$r[50]))$r['net']=$r[9]-$r[50];
        if(isset($r['entryCop'],$r[49]))$r['netCop']=round($r['entryCop']-$r[49],2);
        if(isset($r['entryCop'],$r['entryFee']))$r['entryGross']=$r['entryCop']+$r['entryFee'];
        if(isset($r[49],$r['exitFee']))$r['exitGross']=$r[49]+$r['exitFee'];
        return $r;
    }
    public static function totals(array $rows,int $cut):array
    {
        if(!$cut)return [];
        $r=[];
        foreach(array_keys(self::LABELS) as $k){
            if(in_array($k,['avgIn','avgOut','net','netCop','entryGross','exitGross'],true))continue;
            for($m=1;$m<=$cut;$m++){
                if(!is_numeric($rows[$m][$k]??null)){unset($r[$k]);break;}
                $r[$k]=round(($r[$k]??0)+$rows[$m][$k],2);
            }
        }
        return self::derive($r);
    }
    /** Use a single counted set of dated exits. Cross-check the detailed fee split independently. */
    public static function complete(array $a,array $reports,int $id,int $cut):array
    {
        $exits=$reports['exits']??[];
        $movements=array_column($exits['serie_mensual_eventos']??[],null,'month');
        $detail=array_column($reports['exitDetail']['items']??[],null,'month');
        $captures=array_column($reports['captures']['valor_por_mes']??[],null,'month');
        $valid=($exits['modo']??'')==='desocupaciones'&&isset($exits['totales']['total_eventos'])
            &&array_sum(array_column($movements,'total'))===(int)$exits['totales']['total_eventos'];
        for($m=1;$m<=$cut;$m++){
            $r=$a[$m];
            if($m===1&&$valid&&($exits['resumen_pendientes']['con_fecha_pendiente']??0)>0)
                $r['undated']=(int)$exits['resumen_pendientes']['con_fecha_pendiente'];
            if(isset($captures[$m]['canon'],$captures[$m]['canon_n'],$r[5])){
                $count=(int)$captures[$m]['canon_n'];
                $r['coverage']=$count.'/'.$r[5];
                if($count===$r[5])$r['captureCop']=(float)$captures[$m]['canon'];
                else $r['partialCapture']=(float)$captures[$m]['canon'];
            }
            if($valid){
                $row=$movements[$m]??null;
                $list=$detail[$m]['detalle']??[];
                $fee=0;$canon=0;$seen=[];$ok=true;
                foreach($list as $event){
                    if($id!==0&&(int)($event['id_empleado']??0)!==$id)continue;
                    $key=$event['_ID']??'';
                    if($key===''||isset($seen[$key])||!is_numeric($event['valor_canon']??null)
                        ||!is_numeric($event['valor_administracion']??null)){$ok=false;break;}
                    $seen[$key]=true;
                    $fee+=(float)$event['valor_administracion'];$canon+=(float)$event['valor_canon'];
                    if((float)$event['valor_administracion']>(float)$event['valor_canon'])
                        $r['reviewFee']=max($r['reviewFee']??0,(float)$event['valor_administracion']);
                }
                if($row!==null&&is_numeric($row['total_valor']??null)){
                    $r[50]=(int)$row['total'];$r[49]=(float)$row['total_valor'];
                }elseif($row===null&&$id!==0&&$list&&$ok&&!$seen){
                    $r[50]=0;$r[49]=0;
                }
                if($ok&&isset($r[50])&&count($seen)===$r[50]&&abs($canon-$r[49])<0.01)$r['exitFee']=$fee;
            }
            $a[$m]=$r;
        }
        return $a;
    }
    public static function build(array $a,array $goals,int $cut,bool $company):array
    {
        $actual=array_map([self::class,'derive'],$a);
        $plan=array_map([self::class,'derive'],$goals);
        return ['actual'=>$actual,'plan'=>$plan,'sum'=>self::totals($a,$cut),
            'budget'=>self::totals($goals,$cut?:12),'annual'=>self::totals($goals,12),'company'=>$company];
    }
}
