<?php
declare(strict_types=1);
namespace App\Support;

final class LocalFinancialAssets
{
  public static function url(string $asset): string
  {
    $base=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/index.php'))),'/');
    if(str_ends_with($base,'/admin'))$base=substr($base,0,-6);
    if($base==='.')$base='';
    $version=in_array($asset,['finance-simulator-js','finance-decisions-js'],true)?'20261125-decisiones-final':'20261125';
    if($asset==='indicator-goals-js')$version='20261202-terminologia';
    if($asset==='indicator-goal-tracking-js')$version='20261202-cartera-calendario';
    return $base.'/finanzas/estados-financieros?recurso='.rawurlencode($asset).'&v='.$version;
  }
}
