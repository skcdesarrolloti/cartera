<?php
declare(strict_types=1);
namespace App\Services;

/** Valida compromisos de gestión. No calcula ni altera cifras contables. */
final class IndicatorGoalPlanService
{
  public static function validate(array $p, string $today, ?array $previous = null): array
  {
    $fail = static function(string $s): never { throw new \InvalidArgumentException($s); };
    foreach (['code'=>80,'name'=>180,'unit'=>30,'basis'=>400,'formula'=>2000,'owner'=>160,'action'=>2000,'reason'=>1000] as $key=>$max) {
      if (!isset($p[$key]) || !is_string($p[$key]) || strlen(trim($p[$key])) > $max) $fail('Campo inválido: '.$key);
      $p[$key] = trim($p[$key]);
    }
    if (!preg_match('/^[A-Z0-9_\-]+$/', $p['code']) || $p['name']==='' || $p['owner']==='' || $p['action']==='') $fail('Indica el indicador, responsable y acción concreta.');
    foreach (['base_month','effective_month'] as $key) if (!self::validMonth($p[$key]??null)) $fail('Fecha inválida.');
    if (!self::validMonth($today)) $fail('Fecha de referencia inválida.');
    if ($p['base_month'] > $today) $fail('La línea base no puede estar en el futuro.');
    if ($p['effective_month'] < $today || $p['effective_month'] <= $p['base_month']) $fail('La vigencia debe ser posterior al corte base y no anterior al mes actual.');
    foreach (['base_value','tolerance'] as $key) if (!self::number($p[$key]??null)) $fail('Ingresa valores numéricos finitos.');
    if ($p['tolerance'] < 0) $fail('La tolerancia no puede ser negativa.');
    if (!in_array($p['direction']??'', ['increase','decrease','maintain'], true)) $fail('Elige aumentar, disminuir o mantener.');
    if (!in_array($p['interpolation']??'', ['linear','milestones'], true)) $fail('Elige ruta mensual o solo hitos.');
    if (!is_array($p['milestones']??null) || count($p['milestones'])<1 || count($p['milestones'])>36) $fail('Define entre 1 y 36 hitos.');
    $lastMonth=$p['base_month']; $lastValue=$p['base_value']; $clean=[];
    foreach ($p['milestones'] as $h) {
      if (!is_array($h) || !self::validMonth($h['month']??null) || $h['month']<=$lastMonth || self::distance($p['base_month'],$h['month'])>36) $fail('Ordena los hitos por mes, dentro de un horizonte de 36 meses.');
      if ($h['month']<$p['effective_month']) $fail('Los hitos deben estar dentro de la vigencia del plan.');
      $item=['month'=>$h['month']];
      if ($p['direction']==='maintain') {
        if (!self::number($h['lower']??null) || !self::number($h['upper']??null) || $h['lower']>$h['upper']) $fail('La banda requiere mínimo menor o igual al máximo.');
        $item+=['lower'=>$h['lower'],'upper'=>$h['upper']];
      } else {
        if (!self::number($h['value']??null)) $fail('Cada hito requiere una meta numérica.');
        if (($p['direction']==='increase' && $h['value']<$lastValue) || ($p['direction']==='decrease' && $h['value']>$lastValue)) $fail('Los hitos deben seguir la dirección elegida.');
        $item['value']=$lastValue=$h['value'];
      }
      $lastMonth=$h['month']; $clean[]=$item;
    }
    if ($previous) {
      $newCycle=$p['base_month']>$previous['base_month'] && $p['base_month']>=end($previous['milestones'])['month'];
      foreach ($newCycle?['code']:['code','unit','basis','formula','base_month','base_value'] as $key) {
        if (($p[$key]??null)!==($previous[$key]??null) && !($key==='base_value' && (float)$p[$key]===(float)$previous[$key])) $fail('Una revisión conserva la línea base y la fórmula del plan.');
      }
      if ($p['reason']==='') $fail('Explica el motivo de la revisión.');
    }
    $p['milestones']=$clean;
    return array_intersect_key($p, array_flip(['code','name','unit','basis','formula','owner','action','reason','base_month','effective_month','base_value','tolerance','direction','interpolation','milestones']));
  }
  public static function validMonth(mixed $s): bool { return is_string($s) && preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$s)===1; }
  private static function number(mixed $n): bool { return (is_int($n)||is_float($n)) && is_finite((float)$n); }
  private static function distance(string $a,string $b): int { return ((int)substr($b,0,4)-(int)substr($a,0,4))*12+(int)substr($b,5,2)-(int)substr($a,5,2); }
}
