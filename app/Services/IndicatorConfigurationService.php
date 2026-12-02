<?php
declare(strict_types=1);
namespace App\Services;
final class IndicatorConfigurationService
{
  public static function formula(string $formula,array $known,string $own): string
  {
    $formula=strtoupper(trim($formula));if($formula==='')throw new \InvalidArgumentException('Escribe la fórmula; no se vacía una definición existente.');
    $tokens=\fi_extract_formula_identifiers($formula);
    foreach($tokens as$token){if($token===$own)throw new \InvalidArgumentException('La fórmula no puede referirse a sí misma.');if(!isset($known[$token]))throw new \InvalidArgumentException('Variable desconocida: '.$token);}
    $check=\fi_evaluate_formula($formula,static fn($ref)=>1.0);$error=(string)($check['error']??'');
    if($error!==''&&!str_contains(strtolower($error),'cero'))throw new \InvalidArgumentException($error);
    $visiting=[];$done=[];
    $visit=function(string $code)use(&$visit,&$visiting,&$done,$known,$formula,$own):void{
      if(isset($visiting[$code]))throw new \InvalidArgumentException('La fórmula genera una dependencia circular.');if(isset($done[$code]))return;
      $visiting[$code]=true;$expression=$code===$own?$formula:(string)($known[$code]['formula_text']??'');
      foreach(\fi_extract_formula_identifiers($expression)as$ref)if(isset($known[$ref]))$visit($ref);
      unset($visiting[$code]);$done[$code]=true;
    };$visit($own);
    return $formula;
  }
  public static function destination(array $context,bool $goals=false): string
  {
    return $goals?'/public/finanzas/presupuesto-metas?'.http_build_query($context+['tab'=>'matriz','tipo'=>'metas']):'/public/finanzas/estados-financieros?'.http_build_query($context+['modulo'=>'indicadores','indicadores_rubro'=>'rentabilidad']);
  }
}
