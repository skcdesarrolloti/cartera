<?php
declare(strict_types=1);
namespace App\Services;

/** Validate the resulting state, not just the subset of cells in an upload. */
final class CollectionUploadReconciliationService
{
    public const INDICATORS=['Recaudos Primera Fecha','Recaudos Segunda Fecha','Recaudos Tercera Fecha','Recaudos Cuarta Fecha','Recaudos Totales'];
    public static function canonical(string $value):?string
    {
        $v=mb_strtolower(trim($value),'UTF-8');$ascii=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$v);if($ascii!==false)$v=$ascii;
        $v=trim(preg_replace('/[^a-z0-9]+/',' ',$v)??'');$v=preg_replace('/^recaudo /','recaudos ',$v)??$v;
        foreach(self::INDICATORS as$name)if($v===strtolower($name))return $name;
        return in_array($v,['recaudos total','recaudos totales'],true)?'Recaudos Totales':null;
    }
    private static function scope(array $r):string
    {
        return (int)$r['area_id'].'/'.(int)($r['funcionario_id']??0).'/'.(int)($r['anio']??$r['periodo_anio']).'/'.(int)($r['mes']??$r['periodo_mes']);
    }
    public static function assertBalanced(array $incoming,array $existing,bool $replace):void
    {
        $groups=[];$touched=[];$seen=[];
        // Existing rows are ordered by id: the latest row per canonical indicator wins.
        if(!$replace)foreach($existing as$r){$k=self::canonical((string)$r['indicador']);if($k!==null)$groups[self::scope($r)][$k]=$r;}
        foreach($incoming as$r){$k=self::canonical((string)$r['indicador']);if($k===null)continue;$key=self::scope($r);$identity=$key.'/'.$k;
            if(isset($seen[$identity]))throw new \InvalidArgumentException('Carga rechazada: indicador de recaudo duplicado en el archivo ('.$identity.'). No se guardó ninguna fila.');
            $seen[$identity]=true;$groups[$key][$k]=$r;$touched[$key]=true;
        }
        $errors=[];
        foreach(array_keys($touched)as$key){$g=$groups[$key];[$area,$person,$year,$month]=explode('/',$key);$label=$year.'-'.str_pad($month,2,'0',STR_PAD_LEFT).' · funcionario '.($person==='0'?'consolidado':$person);
            $missing=array_values(array_diff(self::INDICATORS,array_keys($g)));
            if($missing){$errors[]=$label.': faltan '.implode(', ',$missing).'. Incluye los cinco indicadores o carga la corrección contra sus datos ya guardados.';continue;}
            foreach(['resultado'=>'Resultado real','presupuesto'=>'Presupuesto']as$field=>$title){$cents=[];$invalid=false;
                foreach(self::INDICATORS as$name){$v=$g[$name][$field]??null;if($v===null||$v===''||!is_numeric($v)||!is_finite((float)$v)){$errors[]=$label.' · '.$title.': falta un importe numérico en '.$name.'.';$invalid=true;break;}$cents[]=(int)round((float)$v*100);}
                if($invalid)continue;$sum=array_sum(array_slice($cents,0,4));$total=$cents[4];$delta=$total-$sum;
                if($delta!==0){$fmt=static fn($v)=>'$ '.number_format($v/100,2,',','.');$errors[]=$label.' · '.$title.': total '.$fmt($total).'; suma de las cuatro fechas '.$fmt($sum).'; diferencia (total − fechas) '.$fmt($delta).'.';}
            }
        }
        if($errors)throw new \InvalidArgumentException("Carga rechazada. Las cuatro fechas deben sumar el total al centavo, por año, mes y funcionario. No se guardó ninguna fila ni se reemplazaron años.\n".implode("\n",$errors));
    }
}
