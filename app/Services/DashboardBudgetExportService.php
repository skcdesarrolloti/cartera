<?php
declare(strict_types=1);
namespace App\Services;

/** Only approved sources; commission rates, actuals and compensation are never exported. */
final class DashboardBudgetExportService
{
    public static function groups(array $sources,array $settings,array $catalog):array
    {
        $year=2027;$groups=[];$types=array_column($catalog['types'],null,'_ID');$areas=array_column($catalog['areas'],null,'_ID');$employees=array_column($catalog['employees']??[],null,'id_empleado');
        $make=static function(string $key,string $label,string $destination,array $series,array $refs,array $issues=[])use(&$groups,$settings,$types,$areas,$employees,$year){
            $rows=[];foreach($series as$stream){$binding=$settings['bindings'][$stream['key']]??[];$employee=trim((string)($binding['employee']??($stream['employee']??'')));$area=trim((string)($binding['area']??($stream['area']??'')));$type=trim((string)($binding['type']??($stream['type']??'')));
                $provisional=($stream['provisional']??false)&&in_array($employee,['900027001','900027002'],true)&&!isset($employees[$employee]);
                if(!$provisional&&(!ctype_digit($employee)||(int)$employee<1||!isset($employees[$employee])||($employees[$employee]['activo']??'Si')!=='Si'))$issues[]='Vincula en el destino a '.$stream['name'].' con un funcionario activo o una identidad provisional de presupuesto.';
                if(!isset($areas[$area],$types[$type])||($types[$type]['area']??'')!==($areas[$area]['nombre_area']??''))$issues[]='Selecciona área e indicador compatibles para '.$stream['label'].'.';
                $values=$stream['months'];if(count($values)!==12||in_array(null,$values,true))$issues[]='Faltan meses aprobados de '.$stream['label'].'.';
                foreach(range(1,12)as$m){$v=$values[$m]??null;if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||($stream['unit']==='cantidad'&&floor((float)$v)!==(float)$v)){$issues[]='Importe inválido en '.$stream['label'].', mes '.$m.'.';continue;}
                    $rows[]=['_source'=>$stream['key'],'year'=>$year,'month'=>$m,'id_empleado'=>$employee,'nombre_funcionario'=>$employees[$employee]['nombre']??$stream['name'],'id_sucursal'=>$employees[$employee]['id_sucursal']??'','id_area'=>$area,'area'=>$areas[$area]['nombre_area']??'','id_tipo'=>$type,'tipo_presupuesto'=>$types[$type]['nombre_tipo']??'','tipo_valor'=>$stream['unit'],'currency'=>'COP','cantidad'=>$stream['unit']==='cantidad'?$v:0,'amount'=>$stream['unit']==='valor'?round((float)$v,2):0];}
            }
            $keys=array_map([DashboardBudgetApi::class,'key'],$rows);if(count(array_unique($keys))!==count($keys))$issues[]='Dos fuentes apuntan a la misma meta del destino. Revisa las vinculaciones.';
            $groups[$key]=['key'=>$key,'label'=>$label,'destination'=>$destination,'rows'=>$rows,'streams'=>$series,'issues'=>array_values(array_unique($issues)),'sources'=>$refs,'hash'=>hash('sha256',json_encode([$refs,$rows,$issues],JSON_THROW_ON_ERROR))];
        };
        $rental=$sources['advisors']??null;$movement=$sources['movement']??null;$control=$sources['control']??null;
        $issues=[];if(!$rental||!($rental['result']['complete']??false)||($rental['plan']['edit_kind']??'')!=='allocation'||!($movement['adopted']??false))$issues[]='Guarda un escenario aprobado y un reparto completo.';
        if($control){$audit=CollectionKpiReferenceService::compare($control['control'],$movement,$rental);$issues=[...$issues,...$audit['issues']];}
        if($control&&(int)($control['control']['billing_version']??0)!==(int)($sources['billing']['id']??0))$issues[]='La meta financiera cambió. Revisa y guarda el control comercial antes de publicar arriendos.';
        $series=[];foreach($rental['plan']['advisors']??[]as$a)foreach(['count'=>['cantidad','9'],'canon'=>['valor','10']]as$field=>[$unit,$type])$series[]=['key'=>'rental:'.$a['id'].':'.$field,'label'=>'Arriendos · '.$a['name'].' · '.$unit,'name'=>$a['name'],'employee'=>$a['source_id'],'provisional'=>(bool)$a['new'],'area'=>'1','type'=>$type,'unit'=>$unit,'months'=>array_map(static fn($m)=>$m[$field],$rental['result']['advisors'][$a['id']]['months'])];
        $make('rental','Consultores de arriendos','comercial',$series,['movement'=>$movement['id']??0,'advisors'=>$rental['id']??0,'control'=>$control['id']??0],$issues);
        $sales=$sources['sales']??null;$series=[];$issues=[];$config=$sales['plan']['sales_commission_budget']??null;
        if(!$sales||!$config||!($sales['adopted']??false))$issues[]='No hay un presupuesto de ventas adoptado.';
        foreach($config['advisors']??[]as$a)$series[]=['key'=>'sales:'.$a['id'],'label'=>'Ventas · '.$a['name'],'name'=>$a['name'],'employee'=>'','area'=>'2','type'=>'26','unit'=>'valor','months'=>array_map(static fn($m)=>$m['sales'],$a['months'])];
        $make('sales','Metas de ventas','comercial',$series,['sales'=>$sales['id']??0],$issues);
        $series=[];if($control)foreach(['exits_count'=>['cantidad','50'],'exits_canon'=>['valor','49']]as$field=>[$unit,$type])$series[]=['key'=>'exits:'.$field,'label'=>'Desocupaciones · '.$unit,'name'=>'Responsable de desocupaciones','employee'=>'','area'=>'1','type'=>$type,'unit'=>$unit,'months'=>array_map(static fn($m)=>$m[$field],$control['control']['months'])];
        $make('exits','Desocupaciones consolidadas','comercial',$series,['control'=>$control['id']??0],$control?[]:['Falta el control comercial guardado.']);
        $billing=$sources['billing']??null;$income=$sources['income']??null;$series=[];
        foreach(['billing'=>[$billing,'1380','9'],'income'=>[$income,'Incumplimientos 42100501','7']]as$key=>[$source,$label,$area])if($source){$selected=$source['calculation']['selected'];$series[]=['key'=>'admin:'.$key,'label'=>$label,'name'=>'Responsable de '.$label,'employee'=>'','area'=>$area,'type'=>'','unit'=>'valor','months'=>$selected['budget_months']??$selected['months']];}
        $make('admin','Facturación e incumplimientos','administrativo',$series,['billing'=>$billing['id']??0,'income'=>$income['id']??0]);
        $make('collection','Cartera y recaudo','administrativo',[],['collection'=>$sources['collection']['id']??0],['Cartera, recaudo, primer corte y sus relaciones siguen provisionales; no se publican como presupuestos aprobados.']);
        return $groups;
    }
}
