<?php
declare(strict_types=1);
namespace App\Services;
/** Read-only reconciliation; never builds, adopts or overwrites a commercial target. */
final class CollectionKpiReferenceService
{
    public static function compare(array $control,?array $movement,?array $advisor):array
    {
        $rows=$control['months']??[];$issues=[];$movementMatch=$movement!==null;$advisorMatch=$advisor!==null;$count=0.;$canon=0.;$complete=true;
        for($m=1;$m<=12;$m++){
            $r=$rows[$m]??[];$n=$r['entries_count']??null;$c=$r['entries_canon']??null;
            if(!is_numeric($n)||!is_numeric($c)){$complete=false;$movementMatch=$advisorMatch=false;continue;}$count+=(float)$n;$canon+=(float)$c;
            $selected=$movement['calculation']['flows']['entries']['selected']??[];
            if(!isset($selected['months_count'][$m],$selected['months_canon'][$m])||abs($n-$selected['months_count'][$m])>.001||abs($c-$selected['months_canon'][$m])>.02)$movementMatch=false;
            $a=$advisor['result']['months'][$m]??[];if(!isset($a['count'],$a['canon'])||abs($n-$a['count'])>.001||abs($c-$a['canon'])>.02)$advisorMatch=false;
        }
        if(!$complete)$issues[]='Faltan meses completos en el control comercial vinculado.';
        if(!$movementMatch)$issues[]='Los meses del control comercial no coinciden con la propuesta de negocios más reciente, o falta esa propuesta. Revisa y guarda el control desde Negocios antes de actualizar su referencia aquí.';
        if(!$advisorMatch)$issues[]='Los meses del control comercial no coinciden con el reparto más reciente entre asesores, o falta ese reparto. No se sustituyen sus valores automáticamente.';
        if($movement!==null&&(int)($control['movement_version']??0)!==(int)$movement['id'])$issues[]='El control conserva otra versión de negocios; contrasta su origen aunque los totales coincidan.';
        return ['count'=>$complete?$count:null,'canon'=>$complete?round($canon,2):null,'movement_match'=>$movementMatch,'advisor_match'=>$advisorMatch,'issues'=>$issues];
    }
}
