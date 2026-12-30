<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\AdvisorReview;
use App\Services\AdvisorWeekly;
$team=[2837=>['name'=>'Asesora']];$id=2837;$base='';
$months=AdvisorReview::MONTHS;
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
foreach([2026,2027] as $year){
    $weeks=AdvisorWeekly::weeks($year);
    $weekKey=$from=$year===2026?'2026-11-23':'2027-11-22';
    foreach([0,11] as $m){
        $context=['year'=>$year,'advisor'=>$id,'periodo'=>$m,'week'=>$from];
        foreach(['annual','month','weekly','marketing','markets'] as $view){
            ob_start();
            require __DIR__.'/../app/Views/finanzas/partials/asesor_menu.php';
            $html=ob_get_clean();
            foreach(['year'=>2,'periodo'=>13,'advisor'=>2] as $filter=>$count){
                if($filter==='advisor'&&in_array($view,['marketing','markets'],true)){
                    if(!str_contains($html,'type="hidden" name="advisor" value="2837"')||!str_contains($html,'Empresa consolidada'))throw new Exception('Alcance de Mercadeo');
                    continue;
                }
                if(!preg_match('~<select[^>]*name="'.$filter.'">(.*?)</select>~s',$html,$options)
                    ||substr_count($options[1],'<option ')!==$count)throw new Exception('Filtro ausente: '.$filter);
            }
            if((!in_array($view,['markets','marketing'],true)&&!str_contains($html,'>Consolidado</option>'))||!str_contains($html,'>Todo el año</option>'))
                throw new Exception('Falta el consolidado o el período anual');
            if(str_contains($html,'class="module-row"')||str_contains($html,'aria-label="Informes comerciales"')||!str_contains($html,'value="2837"'))throw new Exception('Selector');
            if(in_array($view,['markets','marketing'],true)){
                foreach(['2.1 Caracterización de la demanda','3.1 Caracterización y gestión del inventario','3.2 Necesidades de captación','3.3 Estrategia de captación y crecimiento del inventario','Mercado y publicidad','Plan y seguimiento'] as $title)
                    if(!str_contains($html,'>'.$title.'</a>'))throw new Exception('Mercados · '.$title);
            }
            if($view==='month'){
                foreach(['Resultados','9 KPI y conversiones','Demanda y atención','Mi oferta','Indicadores','Evaluación y compromisos'] as $title)
                    if(!str_contains($html,'>'.$title.'</a>'))throw new Exception($title);
                if(!str_contains($html,'href="#kpi">9 KPI y conversiones</a>'))throw new Exception('Destino KPI');
                if(str_contains($html,'>Informe anual</a>'))throw new Exception('Acceso anual duplicado');
                $nonce='sample';$versions=[['version'=>1,'contenido'=>'{"reviewed":"OK"}']];
                ob_start();require __DIR__.'/../app/Views/finanzas/partials/asesor_descarga.php';$pdf=ob_get_clean();
                if(substr_count($pdf,'download href=')!==1||!str_contains($pdf,'month='.$m.'&amp;')||
                   !str_contains($pdf,$m?'mensual':'anual'))throw new Exception('PDF del período');
            }
            if($view==='markets'&&!str_contains($html,'view=marketing&amp;line=arriendo&amp;year='.$year.'&amp;month='.$m.'&amp;advisor='.$id))
                throw new Exception('Filtros del plan');
            if($view==='markets'){
                $growthOnly=$reviewOnly=true;
                ob_start();
                require __DIR__.'/../app/Views/finanzas/partials/asesor_menu.php';
                $reviewMenu=ob_get_clean();
                unset($growthOnly,$reviewOnly);
                if(!str_contains($reviewMenu,'href="#revision-mercadeo">1. Objetivos de Mercadeo</a>')||str_contains($reviewMenu,'>Resultados y valoraci�n</a>')
                    || !str_contains($reviewMenu,'name="focus" value="review"')
                    || !str_contains($reviewMenu,'year='.$year.'&amp;month='.$m.'&amp;advisor='.$id))
                    throw new Exception('Orden o filtros de la valoración de Mercadeo');
            }
            foreach($navigation as $module=>$params){
                if(array_diff_assoc($context,$params)||$module!==$params['view']||
                    ($module==='month'&&$params['month']!==$m))throw new Exception('Contexto perdido');
            }
        }
    }
}

$sidebarSections=(new \App\Navigation\DashboardSidebarMenuBuilder())->build(2026,11,1,0,'','informe_anio');
$_SERVER['REQUEST_URI']='/public/finanzas/objetivos-estrategicos/demanda';
$intelContext=['line'=>'arriendo','year'=>2026,'month'=>11,'advisor'=>2837];
$base='';
foreach([['Consultor de Arriendo','month','Consultores',1],['Mercadeo','markets','Inteligencia de Mercados',2],['Gerencia General','supervision','Supervisión',3]] as [$role,$intelModule,$title,$count]){
    $_SESSION['cartera_auth']=['cargo'=>$role,'id_empleado'=>2837];
    ob_start();
    require __DIR__.'/../app/Views/finanzas/partials/intelligence_sidebar.php';
    $html=ob_get_clean();
    preg_match('~<details class="skc-tree".*?</details>~s',$html,$tree);
    if(!str_contains($tree[0],'<details class="skc-tree" open>')||substr_count($tree[0],'<a ')!==$count||!str_contains($tree[0],'aria-current="page">'.$title.'</a>')||
        substr_count($tree[0],'year=2026&amp;month=11&amp;advisor=2837')!==$count)throw new Exception("Menú incorrecto para $role");
}
echo "Navegación por espacios, dos años y períodos verificada\n";
