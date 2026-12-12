<?php
declare(strict_types=1);
namespace App\Services;

/** Analyst-confirmed exception: remove a special existing contract only from new-business modelling. */
final class BusinessEntryAdjustmentService
{
    public const CONTRACT='106';
    public const PROPERTY='10113';
    public static function matches(array $row):bool{return ($row['movimiento']??'')==='ocupacion'&&(string)($row['contrato']??'')===self::CONTRACT&&(string)($row['inmueble']??'')===self::PROPERTY;}
    public static function apply(array $source):array
    {
        $normal=$source;$audit=['pending'=>false,'rows'=>[],'count'=>0,'canon'=>0.,'reason'=>'Alcaldía: contrato 106, inmueble 10113. Se excluye de nuevas ocupaciones por instrucción del analista; el ingreso vigente y los datos reales se conservan.'];
        foreach($source['years']as$year=>$annual){
            if(($annual['special_entries_scanned']??false)!==true){$audit['pending']=true;continue;}
            $seen=[];foreach($annual['special_entries']??[]as$r){
                $date=$r['date'];$key=$r['contract'].'|'.$r['property'].'|'.$date;$m=(int)substr($date,5,2);
                if(isset($seen[$key])||!isset($normal['years'][$year]['months'][$m])||substr($date,0,4)!==(string)$year)throw new \InvalidArgumentException('La exclusión de Alcaldía requiere un detalle único y dentro del período.');$seen[$key]=true;
                $before=$normal['years'][$year]['months'][$m];if($before['entries_count']<1||$r['canon']<0||$before['entries_canon']+.005<$r['canon'])throw new \InvalidArgumentException('El contrato de Alcaldía no concilia con el total mensual del origen. No se modificó la base.');
                $normal['years'][$year]['months'][$m]['entries_count']--;$normal['years'][$year]['months'][$m]['entries_canon']=round($before['entries_canon']-$r['canon'],2);
                $audit['rows'][]=$r+['year'=>(int)$year,'original_count'=>$before['entries_count'],'normal_count'=>$before['entries_count']-1,'original_canon'=>$before['entries_canon'],'normal_canon'=>round($before['entries_canon']-$r['canon'],2)];$audit['count']++;$audit['canon']+=$r['canon'];
                $normal['years'][$year]['summary']['ocupaciones']['cantidad']--;$normal['years'][$year]['summary']['ocupaciones']['canon']=round($normal['years'][$year]['summary']['ocupaciones']['canon']-$r['canon'],2);
                $rates=&$normal['years'][$year]['rates']['entries'];
                if(isset($rates['canon_total'])){
                    $rates['canon_total']-=$r['canon'];foreach(['commission'=>'admin_pct','rights'=>'rights_pct']as$metric=>$field){if($r[$field]===null)$rates['missing_'.$metric]--;else $rates[$metric.'_total']-=$r['canon']*$r[$field]/100;}
                    $rates['commission_pct']=$rates['canon_total']>0&&!$rates['missing_commission']?100*$rates['commission_total']/$rates['canon_total']:null;$rates['rights_pct']=$rates['canon_total']>0&&!$rates['missing_rights']?100*$rates['rights_total']/$rates['canon_total']:null;
                }unset($rates);
            }
        }
        // No partially adjusted series: old snapshots must be refreshed before applying this rule.
        if($audit['pending'])return ['history'=>$source,'audit'=>$audit];
        $audit['canon']=round($audit['canon'],2);return ['history'=>$normal,'audit'=>$audit];
    }
}
