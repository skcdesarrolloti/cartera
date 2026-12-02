<?php
$indicatorRubroKey=static fn($category)=>preg_replace('/[^a-z0-9-]/','',str_replace(' ','-',$normalizeIndicadoresCategory((string)$category)));
$indicatorRubros=[];$indicatorRubroByCode=[];
foreach($indicadoresGroupedRows as$category=>$rows){$key=$indicatorRubroKey($category);$indicatorRubros[$key]=['label'=>(string)$category,'count'=>count($rows)];foreach($rows as$r)$indicatorRubroByCode[strtoupper((string)($r['codigo']??''))]=$key;}
foreach($indicadoresReport['rows']??[]as$row){$code=strtoupper((string)($row['codigo']??''));if(isset($indicatorRubroByCode[$code]))continue;$key=$indicatorRubroKey((string)($row['categoria']??''));if(isset($indicatorRubros[$key]))$indicatorRubroByCode[$code]=$key;}
$requestedRubro=is_string($_GET['indicadores_rubro']??null)?$_GET['indicadores_rubro']:'';
$activeIndicatorRubro=isset($indicatorRubros[$requestedRubro])?$requestedRubro:(string)(array_key_first($indicatorRubros)??'');
?>
<style>
  #indicadores-rubros-bar { position:sticky; top:.4rem; z-index:1020; background:#fff; }
  #indicadores-rubros-nav { gap:.35rem; }
  #indicadores-rubros-nav .nav-link { border:1px solid #dee2e6; text-align:left; }
  @media print {
    #indicadores-rubros-bar { display:none !important; }
    [data-indicator-rubro-panel][hidden], [data-indicator-rubro][hidden] { display:block !important; }
    #indic-rubro-panel-metas-seguimiento[hidden] { display:none !important; }
    .indicator-rubro-heading { break-after:avoid; }
  }
</style>
<div class="card shadow-sm mb-3 screen-only" id="indicadores-rubros-bar"><div class="card-body py-3">
<div class="fw-semibold mb-2">Elige el rubro de indicadores</div>
<nav class="nav nav-pills flex-wrap" id="indicadores-rubros-nav" role="tablist" aria-label="Rubros de indicadores" data-selected-rubro="<?php echo $h($activeIndicatorRubro); ?>" data-print="<?php echo $isPrintView?'1':'0'; ?>">
<?php foreach($indicatorRubros as$key=>$rubro):$active=$key===$activeIndicatorRubro; ?>
<button type="button" class="nav-link <?php echo $active?'active':''; ?>" id="indic-rubro-tab-<?php echo $h($key); ?>" role="tab" aria-selected="<?php echo $active?'true':'false'; ?>" aria-controls="indic-rubro-panel-<?php echo $h($key); ?>" tabindex="<?php echo $active?'0':'-1'; ?>" data-indicator-rubro-button="<?php echo $h($key); ?>"><?php echo $h($rubro['label']); ?> <?php if($rubro['count']!==null): ?><span class="small opacity-75">(<?php echo $rubro['count']; ?>)</span><?php endif; ?></button>
<?php endforeach; ?>
</nav>
<div class="small text-muted mt-2">Se muestran las gráficas y los indicadores de un rubro a la vez. Abre las cifras o la academia cuando quieras consultar el detalle.</div>
</div></div>
