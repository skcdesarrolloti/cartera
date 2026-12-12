<?php
declare(strict_types=1);
namespace App\Services;

/** Delivery-event statistics; never an accounting entry or recurring annual revenue. */
final class BusinessNewDealsStatisticsService
{
    private static function number(mixed $v, bool $rate=false): ?float
    {
        if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||($rate&&(float)$v>100))return null;
        return (float)$v;
    }
    private static function blank(string $key,string $label): array
    {
        $r=['key'=>$key,'label'=>$label,'count'=>0,'rate_sum'=>0.,'rights_rate_sum'=>0.];
        foreach(['canon','property_admin','commission','rights','reference_income']as$f)$r[$f]=['known'=>0.,'missing'=>0];
        return $r;
    }
    private static function add(array &$group,array $r): void
    {
        $group['count']++;
        $canon=self::number($r['canon']??null);$admin=self::number($r['admin']??null);
        $rate=self::number($r['porcentaje_administracion']??null,true);$rightRate=self::number($r['porcentaje_derechos']??null,true);
        // The API expresses amounts in whole COP, rounded for each delivered contract.
        $commission=$canon!==null&&$rate!==null?round($canon*$rate/100):null;
        $rights=$canon!==null&&$rightRate!==null?round($canon*$rightRate/100):null;
        $values=['canon'=>$canon,'property_admin'=>$admin,'commission'=>$commission,'rights'=>$rights,'reference_income'=>$commission!==null&&$rights!==null?$commission+$rights:null];
        foreach($values as$f=>$v){if($v===null)$group[$f]['missing']++;else$group[$f]['known']+=$v;}
        $group['rate_sum']+=$rate??0.;$group['rights_rate_sum']+=$rightRate??0.;
    }
    private static function finish(array $r): array
    {
        foreach(['canon','property_admin','commission','rights','reference_income']as$f){$r[$f]['known']=round($r[$f]['known'],2);$r[$f]['value']=$r[$f]['missing']?null:$r[$f]['known'];}
        $r['average_canon']=$r['count']&&!$r['canon']['missing']?$r['canon']['value']/$r['count']:null;
        $r['weighted_admin_pct']=$r['canon']['value']>0&&$r['commission']['value']!==null?100*$r['commission']['value']/$r['canon']['value']:null;
        $r['weighted_rights_pct']=$r['canon']['value']>0&&$r['rights']['value']!==null?100*$r['rights']['value']/$r['canon']['value']:null;
        $r['mean_admin_pct']=$r['count']&&!$r['commission']['missing']?$r['rate_sum']/$r['count']:null;
        unset($r['rate_sum'],$r['rights_rate_sum']);return $r;
    }
    public static function build(array $contracts,?array $cost): array
    {
        $total=self::blank('all','Todos los funcionarios');$employees=[];$monthly=[];$employeeMonthly=[];$warnings=[];
        $period=$contracts['periodo'];$outside=0;$unassigned=0;
        if($cost&&isset($cost['periodo'])&&$cost['periodo']!==$period){$cost=null;$warnings[]='El reporte de entregas tiene otro corte; no se concilia con períodos diferentes.';}
        foreach($contracts['mensual']as$m){$key=(string)($m['mes']??'');if(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$key)&&$key>=substr($period['desde'],0,7)&&$key<=substr($period['hasta'],0,7))$monthly[$key]=self::blank($key,$key);}
        foreach($contracts['detalle']as$r){
            if(($r['movimiento']??'')!=='ocupacion')continue;
            $date=(string)($r['ingreso']??'');
            if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))||$date<$period['desde']||$date>$period['hasta']){$outside++;continue;}
            $id=trim((string)($r['funcionario']??''));$name=trim((string)($r['nombre_funcionario']??''));
            $key=$id!==''?'id:'.$id:($name!==''?'name:'.$name:'unassigned');
            if($key==='unassigned')$unassigned++;
            $label=$name!==''?$name:($id!==''?'Funcionario '.$id:'Sin funcionario identificado');$month=substr($date,0,7);
            $employees[$key]??=self::blank($key,$label);$monthly[$month]??=self::blank($month,$month);
            $pair=$key.'|'.$month;$employeeMonthly[$pair]??=self::blank($key,$label)+['month'=>$month];
            self::add($total,$r);self::add($employees[$key],$r);self::add($monthly[$month],$r);self::add($employeeMonthly[$pair],$r);
        }
        if($outside)$warnings[]="$outside ocupaciones con fecha inválida o fuera del período quedaron fuera de las estadísticas; revisar origen.";
        if($unassigned)$warnings[]="$unassigned ocupaciones no tienen funcionario identificado; se conservan en un grupo separado.";
        $officialCount=$contracts['resumen']['ocupaciones']['cantidad']??null;
        if(is_numeric($officialCount)&&(int)$officialCount!==$total['count'])$warnings[]='El detalle de ocupaciones no coincide con la cantidad del resumen del origen. No se completa la diferencia con registros supuestos.';
        $total=self::finish($total);$employees=array_map([self::class,'finish'],$employees);$monthly=array_map([self::class,'finish'],$monthly);$employeeMonthly=array_map([self::class,'finish'],$employeeMonthly);
        uasort($employees,static fn($a,$b)=>($b['count']<=>$a['count'])?:strcmp($a['label'],$b['label']));ksort($monthly);uasort($employeeMonthly,static fn($a,$b)=>strcmp($a['month'],$b['month'])?:strcmp($a['label'],$b['label']));
        $reconciliation=[];
        foreach(['commission'=>'comision','rights'=>'derechos','reference_income'=>'ingresos']as$key=>$field){
            $reported=self::number($cost['resumen'][$field]??null);$calculated=$total[$key]['value'];
            $reconciliation[$key]=['reported'=>$reported,'calculated'=>$calculated,'delta'=>$reported!==null&&$calculated!==null?round($calculated-$reported,2):null];
            if($reconciliation[$key]['delta']!==null&&abs($reconciliation[$key]['delta'])>0.01)$warnings[]='La suma por contratos de '.$field.' difiere del reporte de entregas; se muestran ambos importes para revisión, sin ajustes.';
        }
        if(!$cost)$warnings[]='No se pudo conciliar con el reporte de entregas y recibos.';
        if($total['reference_income']['missing'])$warnings[]=$total['reference_income']['missing'].' contratos tienen canon o porcentajes pendientes; sus ingresos no se convierten en cero.';
        return ['total'=>$total,'employees'=>array_values($employees),'monthly'=>array_values($monthly),'employee_monthly'=>array_values($employeeMonthly),'reconciliation'=>$reconciliation,'warnings'=>$warnings,'period'=>$period];
    }
}
