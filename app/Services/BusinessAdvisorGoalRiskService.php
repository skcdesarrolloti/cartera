<?php
declare(strict_types=1);
namespace App\Services;

/** Conditional paired historical-error scenarios, not a validated success probability. */
final class BusinessAdvisorGoalRiskService
{
    public static function assess(array $forecast,?array $assignment):array
    {
        $out=['available'=>false,'reason'=>'Faltan pronóstico personal, asignación o errores históricos comparables.','status'=>'pending'];
        if(!$assignment||!is_numeric($assignment['count']??null)||!is_numeric($assignment['canon']??null))return $out;
        if(($forecast['models']??[])===[])return array_replace($out,['reason'=>'Asesor nuevo o sin historia suficiente: referencia de capacidad, sin probabilidad personal validada.','status'=>'hypothesis']);
        $reference=$forecast['reference']??null;$paths=$reference['risk_paths']??[];if(!($reference['available']??false)||count($paths)<6)return $out;
        $q=(float)$assignment['count'];$v=(float)$assignment['canon'];if($q<0||$v<0)return $out;$hits=['count'=>0,'canon'=>0,'both'=>0];$qs=$vs=[];$ranges=[];
        foreach($paths as$path){if(!is_numeric($path['count']??null)||!is_numeric($path['canon']??null))return $out;$a=$path['count']>=$q;$b=$path['canon']>=$v;if($a)$hits['count']++;if($b)$hits['canon']++;if($a&&$b)$hits['both']++;$qs[]=$path['count'];$vs[]=$path['canon'];$ranges[]=$path;}
        sort($qs);sort($vs);usort($ranges,static fn($a,$b)=>strcmp($a['end'],$b['end']));$last='';$independent=0;foreach($ranges as$r)if($r['start']>$last){$independent++;$last=$r['end'];}
        $percentile=static fn($rows,$p)=>$rows[(int)floor((count($rows)-1)*$p)];
        return ['available'=>true,'status'=>'exploratory_paired_empirical','reason'=>'Estimación condicionada a repetir errores históricos, sin mejora comercial incorporada. No es una probabilidad validada.','cases'=>count($paths),'nonoverlap'=>$independent,'assigned_count'=>$assignment['count'],'assigned_canon'=>$assignment['canon'],'hits'=>$hits,'percentages'=>array_map(static fn($n)=>100*$n/count($paths),$hits),'count_range'=>[$percentile($qs,.1),$percentile($qs,.5),$percentile($qs,.9)],'canon_range'=>[$percentile($vs,.1),$percentile($vs,.5),$percentile($vs,.9)]];
    }
    public static function attach(array $forecasts,array $assignments):array
    {
        foreach($forecasts as$id=>&$f){$a=$assignments[$id]??null;$f['assigned_sensitivity']=self::assess($f,$a);$f['assignment']=$a?['count'=>$a['count'],'canon'=>$a['canon'],'months'=>$a['months']]:null;
            $f['assigned_growth_count']=$a&&($f['base_count']??0)>0?100*($a['count']/$f['base_count']-1):null;
            $f['assigned_growth_canon']=$a&&($f['base_canon']??0)>0?100*($a['canon']/$f['base_canon']-1):null;
        }unset($f);return $forecasts;
    }
}
