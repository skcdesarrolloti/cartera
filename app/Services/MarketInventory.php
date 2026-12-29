<?php
declare(strict_types=1);
namespace App\Services;

final class MarketInventory
{
    public const PACKAGES=[
        'finca_raiz_silver'=>'Finca Raíz · Silver','finca_raiz_gold'=>'Finca Raíz · Gold',
        'finca_raiz_black'=>'Finca Raíz · Black','ciencuadras_ascendidos'=>'Ciencuadras · Ascendidos',
        'ciencuadras_destacados'=>'Ciencuadras · Destacados','proppit_promocionados'=>'Proppit · Promocionados',
        'mercado_libre_destacados'=>'Mercado Libre · Destacados'
    ];

    public static function operational(array $source):array
    {
        $rows=[];
        foreach($source['inmuebles']??[] as $u){
            $p=$u['promocion']??[];
            $state=$p['estado']??'';
            if(!in_array($state,['al_dia','alerta','vencido'],true)
                &&!in_array(strtolower($u['estado_actual']??''),['público','publico'],true))continue;
            $key=$u['ref']??'';
            if(!$key)continue;
            $item=['mode'=>$u['modalidad'],'zone'=>$u['barrio']??'—','type'=>$u['tipo']??'—',
                'leased'=>!empty($u['contrato_al_corte']),'stock'=>$u['situacion_al_corte']??null,
                'validated'=>substr((string)($u['fecha_validacion']??''),0,10),'state'=>$state,'due'=>$p['vence_revision']??null,'ok'=>$p['cotizable']??null,'why'=>$p['motivo_bloqueo']??null];
            if(isset($rows[$key])&&$rows[$key]!==$item)$rows[$key]['conflict']=true;
            else $rows[$key]=$item;
        }
        return $rows;
    }

    private static function exposure(array $p,string $date):?array
    {
        if(($p['hasta']??null)!==$date||InventoryStrategy::elapsed($p['desde']??null,$date)===null)return null;
        $result=['from'=>$p['desde']];
        foreach(['portales','destacados','cotizaciones','visitas'] as $k){
            $v=$p[$k]??null;
            if($k==='portales'&&is_array($v)){
                $names=array_filter($v,'is_string');
                $v=count($names)===count($v)?count(array_unique($names)):null;
            }
            $result[$k]=is_numeric($v)&&$v>=0?(int)$v:null;
        }
        return $result;
    }

    public static function inventory(array $source,array $options=[]):array
    {
        $options=$options?:OfferProjection::options();
        $from=substr($source['corte']['ventana_desde']??'',0,10);
        $date=substr($source['corte']['fecha']??'',0,10);
        $uncertainUnits=$rentRefs=$routes=$unclear=$segments=$units=$issues=$seen=$interest=[];
        $modes=['arriendo'=>0,'mixta'=>0,'venta'=>0];
        $occupied=$duplicates=$uncertain=0;
        foreach($source['inmuebles']??[] as $r){
            $ref=$r['ref']??'';
            $mode=$r['modalidad']??'';
            if(!$ref||!isset($modes[$mode]))return [];
            $leased=!empty($r['contrato_al_corte']);
            $status=$r['situacion_al_corte'];
            $label=$r['barrio'].' · '.$r['tipo'].' · '.$mode;
            $signature=[$status,$mode,$leased,$r['tipo'],$r['barrio'],$r['estrato']??null,$r['canon']??null,$r['precio_venta']??null];
            if(isset($seen[$ref])){
                if($seen[$ref]!==$signature)return [];
                if($status==='disponible'){$duplicates++;$issues[]=['Referencia repetida',$label,$ref];}
                continue;
            }
            $seen[$ref]=$signature;
            $zoneKey=DistrictCoverage::key($r['clave_barrio']??$r['barrio']??'');
            $route=trim((string)($r['ruta']??''));
            $use=self::stratum($r['estrato']??null);
            if($zoneKey&&$route&&$use)$routes[$zoneKey][$r['tipo']][$route.'|'.$use]=true;
            if($mode!=='venta'&&!empty($r['barrio'])&&!empty($r['tipo'])){
                $rentRefs[$ref]=array_intersect_key($r,array_flip(['ref','modalidad','barrio','tipo','ruta','estrato','area_m2','canon','intervalos','situacion_al_corte']));
            }
            $hits=$r['consultas']['tareas']??null;
            if($hits>0&&$mode!=='mixta'&&!empty($r['barrio'])&&!empty($r['tipo'])){
                $key=$mode.'|'.DistrictCoverage::key($r['barrio']).'|'.$r['tipo'];
                $interest[$key]??=[$mode,$r['barrio'],$r['tipo'],0,0];
                $interest[$key][3]+=(int)$hits;
                $interest[$key][4]++;
                $price=$r[$mode==='venta'?'precio_venta':'canon']??null;
                $stratum=self::stratum($r['estrato']??null);
                [$low,$high]=self::band($mode,$price,$options);
                $group=implode('|',[$mode,DistrictCoverage::key($r['barrio']),DistrictCoverage::key($r['tipo']),$stratum,$low]);
                $segments[$group]??=['op'=>$mode,'zone'=>$r['barrio'],'type'=>$r['tipo'],
                    'stratum'=>$stratum,'low'=>$low,'high'=>$high,'hits'=>0,'ads'=>0,'closed'=>0,'durations'=>[]];
                $segments[$group]['hits']+=(int)$hits;
                $segments[$group]['ads']++;
                $segments[$group]['listings'][$ref]=['assigned'=>(int)$hits,'mentions'=>(int)($r['searchMentions']??$hits),'price'=>$price,'area'=>$r['area_m2']??null];
                [$closed,$duration]=OfferProjection::outcome($r,$from,$date);
                if($closed)$segments[$group]['closed']++;
                if($duration!==null)$segments[$group]['durations'][]=$duration;
                if($low!==null&&$route&&$stratum)$segments[$group]['prices'][$route][]=(int)$price;
            }
            if($status==='incierto'){
                $uncertain++;
                // Mantener las fichas inciertas fuera de la cobertura cotizable.
                $uncertainUnits[]=['ref'=>$ref,'zone'=>$r['barrio'],'type'=>$r['tipo'],'stratum'=>$r['estrato']??null,
                    'rent'=>!$leased&&$mode!=='venta','sale'=>$mode!=='arriendo','canon'=>$r['canon']??null,
                    'price'=>$r['precio_venta']??null,'uncertain'=>true];
                if(!$leased&&$mode!=='venta')$unclear['arriendo'][$zoneKey]=true;
                if($mode!=='arriendo')$unclear['venta'][$zoneKey]=true;
                if(DistrictCoverage::key($r['estado_actual']??'')==='publico')$issues[]=['Fecha incierta',$label,$ref];
            }
            if($status!=='disponible')continue;
            if($leased&&$mode==='arriendo'){$issues[]=['Verificar contrato vigente',$label,$ref];continue;}
            if($leased&&$mode==='mixta'){$occupied++;$issues[]=['Mixto ocupado · solo venta',$label,$ref];}
            $modes[$mode]++;
            $units[]=['ref'=>$ref,'zoneKey'=>$zoneKey,'zone'=>$r['barrio']?:'Sin barrio','type'=>$r['tipo']?:'Sin tipo','mode'=>$mode,
                'rent'=>$mode!=='venta'&&!$leased,'sale'=>$mode!=='arriendo','canon'=>$r['canon']??null,
                'price'=>$r['precio_venta']??null,'area'=>$r['area_m2']??null,'queries'=>$r['consultas']['tareas']??null,
                'days'=>empty($r['dias_publicado']['incierto'])?($r['dias_publicado']['dias']??null):null,
                'age'=>InventoryStrategy::age($r,$date),'exposure'=>self::exposure($r['promocion']??[],$date),
                'areaReview'=>InventoryValue::reviewArea($r),
                'land'=>is_numeric($r['area_terreno_ofrecida_m2']??null)&&($r['terreno_validado']??false)===true?(float)$r['area_terreno_ofrecida_m2']:null,
                'privateArea'=>$r['area_privada_m2']??null,'rooms'=>$r['habitaciones']??null,
                'admin'=>$r['administracion']??null,'validated'=>$r['fecha_validacion']??null,
                'features'=>array_intersect_key($r,array_flip(['parqueaderos','banos','piso','ascensor','vista','estado_fisico',
                    'anio_construccion','fotos_vigentes','frente_m','altura_m','acceso_carga','potencia_kva','administracion_incluida'])),
                'use'=>trim((string)($r['destinacion']??''))?:'Sin confirmar',
                'furnished'=>InventoryStrategy::furnishing($r['amoblado']??null),
                'stale'=>InventoryStrategy::elapsed($r['ficha_actualizada']??null,$date),
                'route'=>$r['ruta']??null,'stratum'=>$r['estrato']??null];
        }
        if(!$seen)return [];
        return compact('rentRefs','date','units','modes','occupied','duplicates','uncertain','issues','interest','segments','routes','unclear','uncertainUnits');
    }

    public static function signals(array $stock,array $current):array
    {
        $available=[];
        foreach($current['units']??[] as $r){
            foreach(['arriendo'=>'rent','venta'=>'sale'] as $mode=>$flag){
                if(!$r[$flag])continue;
                $key=$mode.'|'.DistrictCoverage::key($r['zone']).'|'.$r['type'];
                $available[$key][]=$r[$flag==='rent'?'canon':'price'];
            }
        }
        $signals=[];
        foreach($stock['interest']??[] as $key=>$signal){
            $prices=array_filter($available[$key]??[],static fn($price)=>$price>0);
            $qty=$current?count($available[$key]??[]):null;
            $signals[]=[...$signal,$qty,$prices?min($prices):null,$prices?max($prices):null];
        }
        usort($signals,static fn($a,$b)=>$b[3]<=>$a[3]?:$a[5]<=>$b[5]);
        return $signals;
    }

    private static function stratum(mixed $value):?string
    {
        $label=ucfirst(strtolower(trim((string)$value)));
        return in_array($label,['1','2','3','4','5','6','Comercial','Rural','Suburbano'],true)?$label:null;
    }

    /** COP. Each unit belongs to one half-open interval per operation. */
    private static function band(string $op,mixed $price,array $options):array
    {
        if(!is_numeric($price)||$price<=0)return [null,null];
        $low=0;
        foreach($options['bands'][$op] as $high){
            if($price<$high)return [$low,$high];
            $low=$high;
        }
        return [$low,null];
    }

    public static function targets(array $base,array $live,int $month,int $reference,array $options=[],array $public=[]):array
    {
        if(!$live||!$base||!$reference||$month>$reference)return [];
        $options=$options?:OfferProjection::options();
        $rows=$pools=[];
        $candidates=array_merge($live['units'],$live['uncertainUnits']??[]);
        foreach($base['segments']??[] as $row){
            $key=$row['op'].'|'.DistrictCoverage::key($row['type']);
            $pools[$key]??=['hits'=>0,'closed'=>0,'durations'=>[]];
            $pools[$key]['hits']+=$row['hits'];
            $pools[$key]['closed']+=$row['closed']??0;
            array_push($pools[$key]['durations'],...($row['durations']??[]));
        }
        foreach($base['segments']??[] as $row){
            if($row['hits']<$options['min'])continue;
            $rent=$row['op']==='arriendo';
            $zone=DistrictCoverage::key($row['zone']);
            $type=DistrictCoverage::key($row['type']);
            $available=$unknown=$goal=$gap=$verify=null;
            $uncertainRefs=[];
            if($zone&&$type&&$zone!=='sin barrio'&&$type!=='sin tipo'&&$row['stratum']!==null&&$row['low']!==null){
                $available=$unknown=0;
                $ready=0;
                $renew=[];
                foreach($candidates as $unit){
                    if(!$unit[$rent?'rent':'sale']||DistrictCoverage::key($unit['zone'])!==$zone
                        ||DistrictCoverage::key($unit['type'])!==$type)continue;
                    $stratum=self::stratum($unit['stratum']??null);
                    [$low]=self::band($row['op'],$unit[$rent?'canon':'price']??null,$options);
                    if(($stratum!==null&&$stratum!==$row['stratum'])||($low!==null&&$low!==$row['low']))continue;
                    if(!empty($unit['uncertain']))$uncertainRefs[]=$unit['ref'];
                    elseif($low===null||$stratum===null)$unknown++;
                    else {
                        $available++;
                        if($public){
                            $ref=$unit['ref'];
                            $status=InventoryAvailability::coverage($public[$ref]??[],$row['op']);
                            if($status==='ready')$ready++;
                            if($status==='renew')$renew[]=$ref;
                        }
                    }
                }
                $row+=OfferProjection::estimate($row,$pools[$row['op'].'|'.$type],$month?1:$reference,$options);
                $row['trials']=OfferProjection::sensitivity($row,$pools[$row['op'].'|'.$type],$month?1:$reference,$options);
                $goal=$row['goal'];
                $gap=max(0,$goal-$available);
                // A single listing or incomplete matches need review before commissioning captures.
                $verify=$row['ads']===1?$gap:min($gap,$unknown+count($uncertainRefs));
                $gap-=$verify;
                if($public)$row+=compact('ready','renew');
            }
            unset($row['prices'],$row['durations']);
            $rows[]=$row+compact('available','unknown','goal','gap','verify','uncertainRefs');
        }
        usort($rows,static fn($a,$b)=>[$b['gap']??-1,$b['verify'],$b['hits']]<=>[$a['gap']??-1,$a['verify'],$a['hits']]);
        return $rows;
    }

    public static function load(int $year,int $month,int $cut,array $sales,?array $profiles,array $supply,array $options=[],?int $quota=null,bool $inventoryOnly=false):array
    {
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $queries=['staff'=>['route'=>'funcionarios/list'],
            'current'=>['route'=>'reportes/oferta/cobertura','desde'=>$now->format('Y-m-01'),'fecha_corte'=>$now->format('Y-m-d'),'incluir_inmuebles'=>1]];
        foreach(['arriendo'=>'Arriendo','mixta'=>'Arriendo/Venta','venta'=>'Venta'] as $k=>$category)
            $queries[$k]=['route'=>'reportes/oferta','year'=>(int)$now->format('Y'),'categoria'=>$category];
        $queries['zones']=['route'=>'barrios/listar','detalle'=>1];
        $options=$options?:OfferProjection::options();
        $closed=StrategicObjectivesService::closedMonth($year,$now);
        $baseYear=$closed&&$month<=$closed?$year:$year-1;
        $reference=StrategicObjectivesService::closedMonth($baseYear,$now);
        $priorYear=$baseYear-1;
        if($month && $quota>0 && $reference && $baseYear!==$year){
            $last=(new \DateTimeImmutable(sprintf('%d-%02d-01',$baseYear,$reference)))->format('Y-m-t');
            $queries['rotation']=['route'=>'reportes/oferta/cobertura','desde'=>"$baseYear-01-01",'fecha_corte'=>$last,'incluir_inmuebles'=>1];
        }
        [$windowStart,$windowEnd]=InventoryStrategy::window($year,$month,$now->format('Y-m-d'));
        if($windowEnd&&($inventoryOnly||($supply['inventory']['date']??'')!==$windowEnd)){
            $queries['snapshot']=['route'=>'reportes/oferta/cobertura','desde'=>$windowStart,'fecha_corte'=>$windowEnd,'incluir_inmuebles'=>1];
        }
        if($inventoryOnly){
            if($windowEnd)$queries['closed316']=['route'=>'reportes/negocios/cerrados','year'=>$year,'month_from'=>$month?:1,'month_to'=>(int)substr($windowEnd,5,2),'incluir_negocios'=>1];
            unset($queries['staff'],$queries['zones']);
        }elseif($reference&&$month<=$reference){
            $start=sprintf('%04d-%02d-01',$baseYear,$month?:1);
            $end=(new \DateTimeImmutable(sprintf('%04d-%02d-01',$baseYear,$month?:$reference)))->format('Y-m-t');
            if($baseYear!==$year||empty($supply['inventory'])||(!$month&&$cut!==$reference))
                $queries['base']=['route'=>'reportes/oferta/cobertura','desde'=>$start,'fecha_corte'=>$end,'incluir_inmuebles'=>1];
            $priorEnd=(new \DateTimeImmutable(sprintf('%04d-%02d-01',$priorYear,$month?:$reference)))->format('Y-m-t');
            $priorStart=sprintf('%04d-%02d-01',$priorYear,$month?:1);
            $queries['prior']=['route'=>'reportes/oferta/cobertura','desde'=>$priorStart,'fecha_corte'=>$priorEnd,'incluir_inmuebles'=>1];
        }
        $queries['inventoryPlan']=['route'=>'presupuestos/list','year'=>$year];
        if($inventoryOnly)$queries['inventoryTimes']=['route'=>'reportes/colocaciones/indicadores'];
        $queries['inventoryDeals']=['route'=>'ejecucion/mensual','year'=>$year-1,'tipo'=>'Numero de negocios',
            'tipo_valor'=>'valor','area'=>'Arrendamientos','categoria'=>'Arriendo','incluir_detalle'=>1];
        $data=AdvisorReview::readSeries($queries);
        $strategy=InventoryStrategy::build($data,$year,$month,$now->format('Y-m-d'));
        $strategy+=compact('windowStart','windowEnd');
        $current=self::inventory($data['current']??[]);
        if(($current['date']??'')!==$now->format('Y-m-d'))$current=[];
        foreach(['base','snapshot','current'] as $src)foreach($data[$src]['inmuebles']??[] as $u){
            $code=$u['codigo_inmueble']??$u['promocion']['codigo']??'';
            if(!empty($u['ref'])&&preg_match('/^[0-9]+$/D',(string)$code))$strategy['codesByRef'][$u['ref']]=$code;
        }
        if($current){
            $strategy['publicNow']=self::operational($data['current']);
            $end314=$windowEnd??($year===2027&&!$month?$current['date']:null);
            if($end314){
                $start314=$windowEnd?$windowStart:substr($end314,0,4).'-01-01';
                $strategy['comparison314']=['start'=>$start314,'end'=>$end314,
                    'queryStart'=>$windowEnd?$windowStart:substr($end314,0,7).'-01',
                    'exits'=>InventoryValue::exits($data['snapshot']['inmuebles']??$data['current']['inmuebles']??[],$start314,$end314)];
            }
            $strategy['panelCount']=$data['current']['actualizacion']['fichas_del_panel']??null;
        }
        $strategy['referenceDate']=$current['date']??null;
        $stock=$supply['inventory']??[];
        $quotas=$strata=$counts=$agents=$byMonth=$needs=$media=[];
        foreach($data['staff']['funcionarios']??[] as $person){
            foreach(self::PACKAGES as $key=>$title){
                if(!is_numeric($person[$key]??null))continue;
                $qty=(int)$person[$key];
                $quotas[$key]=($quotas[$key]??0)+$qty;
                if($qty)$agents[$key][]=$person['nombre'].' ('.$qty.')';
            }
        }
        foreach(['arriendo','mixta','venta'] as $k){
            $rows=$data[$k]['por_tipo_negocio_historico']??[];
            if(count($rows)!==1)continue;
            $counts[$k]=(int)$rows[0]['total'];
            $useRows=$data[$k]['por_destinacion_historico']??[];
            if($useRows&&array_sum(array_column($useRows,'total'))===$counts[$k]){
                foreach($useRows as $g){
                    $use=$g['categoria']?:'Sin confirmar';
                    $strategy['published'][$k][$use]=(int)$g['total'];
                }
            }
            $groups=$data[$k]['por_estrato_historico']??[];
            if(array_sum(array_column($groups,'total'))!==$counts[$k])continue;
            foreach($groups as $g)$strata[$g['categoria']][$k]=(int)$g['total'];
        }
        ksort($strata);
        if($windowEnd&&substr($data['snapshot']['corte']['fecha']??'',0,10)===$windowEnd
            &&substr($data['snapshot']['corte']['ventana_desde']??'',0,10)===$windowStart)
            $strategy['selected']=self::inventory($data['snapshot'])['units']??null;
        if($inventoryOnly){
            if($windowEnd)$strategy['productivity']=InventoryProductivity::build($data['snapshot']??[],$data['closed316']??[],$windowStart,$windowEnd);
            return compact('strategy','current','stock','counts','strata');
        }
        if(($sales['filters']['tema']??'')==='Venta'){
            foreach($sales['serie_mensual']??[] as $r)$byMonth[(int)$r['month']]['sales']=(int)$r['total'];
            foreach($sales['por_medio']??[] as $r)$media[$r['categoria']]=(int)$r['total'];
        }
        foreach($profiles??[] as $r){
            $date=is_numeric($r['date'])?gmdate('Y-m-d',(int)$r['date']-18000):substr((string)$r['date'],0,10);
            $m=(int)substr($date,5,2);
            if(!$m||$m>$cut||($month&&$month!==$m))continue;
            $byMonth[$m]['rent']=($byMonth[$m]['rent']??0)+1;
            $type=trim($r['type']??'');
            $zones=array_unique(array_filter(array_map(DistrictCoverage::key(...),$r['asked']??[])));
            if(!$type||!$zones)continue;
            sort($zones);
            $flags=array_map(static fn($zone)=>DistrictCoverage::compareDay($supply,$zone,$type,$date),$zones);
            $state=in_array('listed',$flags,true)?'listed':(in_array('unknown',$flags,true)?'unknown':'gap');
            $byMonth[$m][$state]=($byMonth[$m][$state]??0)+1;
            $limit=$r['rangeMax']??$r['limit']??null;
            $key=implode(' / ',$zones).' · '.$type.' · '.($limit?'hasta $ '.number_format($limit,0,',','.'):'sin tope').' · '.$state;
            if(!isset($needs[$key])){
                $matches=$unknown=0;
                foreach($current['units']??[] as $unit){
                    if(!$unit['rent']||!in_array(DistrictCoverage::key($unit['zone']),$zones,true)||DistrictCoverage::key($type)!==DistrictCoverage::key($unit['type']))continue;
                    if(!$limit||!($unit['canon']>0)){$unknown++;continue;}
                    if($unit['canon']<=$limit)$matches++;
                }
                $needs[$key]=[implode(' / ',$zones),$type,$limit,$state,0,$limit&&$current?$matches:null,$unknown];
            }
            $needs[$key][4]++;
        }
        usort($needs,static fn($a,$b)=>[$b[3]==='gap',$b[4]]<=>[$a[3]==='gap',$a[4]]);
        ksort($byMonth);
        $signals=self::signals($stock,$current);
        $history=isset($start)&&!isset($queries['base'])?$stock:[];
        if(isset($start)&&substr($data['base']['corte']['fecha']??'',0,10)===$end&&substr($data['base']['corte']['ventana_desde']??'',0,10)===$start){
            $history=self::inventory($data['base'],$options);
        }
        $searchStats=null;
        if($history){
            try{
                $tickets=MarketReconciliation::pages('reportes/tickets/conversion/detalle',[
                    'rol'=>'gerencia','tema'=>'Arriendo','compradores'=>1,'desde'=>$start,'hasta'=>$end
                ],'filas','id');
                $searchStats=MarketReconciliation::demand($tickets,$history['rentRefs']);
                $matched=[];
                foreach($searchStats['hits'] as $ref=>$hits){
                    $matched[]=['modalidad'=>'arriendo','consultas'=>['tareas'=>$hits],'searchMentions'=>$searchStats['mentions'][$ref]]+$history['rentRefs'][$ref];
                }
                unset($searchStats['hits'],$searchStats['mentions']);
                $clean=self::inventory(['corte'=>['fecha'=>$end,'ventana_desde'=>$start],'inmuebles'=>$matched],$options);
                foreach(['segments','interest'] as $set){
                    $history[$set]=array_filter($history[$set],static fn($r)=>($r['op']??$r[0])==='venta')+($clean[$set]??[]);
                }
            }catch(\Throwable){
                foreach(['segments','interest'] as $set){
                    $history[$set]=array_filter($history[$set],static fn($r)=>($r['op']??$r[0])==='venta');
                }
                $searchStats=null;
            }
        }
        $targets=self::targets($history,$current,$month,$reference,$options,$strategy['publicNow']??[]);
        $liveRefs=[];
        foreach($current['units']??[] as $unit)$liveRefs[$unit['ref']]=$unit;
        foreach($strategy['exits'] as &$exit){
            $sale=$exit['reason']==='Vendido';
            $exit['returned']=!empty($liveRefs[$exit['ref']][$sale?'sale':'rent']);
            $exit['stratum']=self::stratum($exit['stratum']);
            [$exit['low'],$exit['high']]=self::band($sale?'venta':'arriendo',$exit['price'],$options);
        }
        unset($exit);
        $prior=null;
        if(isset($priorEnd)&&substr($data['prior']['corte']['fecha']??'',0,10)===$priorEnd
            &&substr($data['prior']['corte']['ventana_desde']??'',0,10)===$priorStart)
            $prior=self::inventory($data['prior'])?:null;
        $pairs=$profiles===null?null:DistrictCoverage::cross($supply,$profiles,'');
        $weekly=MarketWeekly::build($data['zones']['items']??[],$current,$history,$prior,$targets,$pairs,$month,$reference,$year);
        if($weekly){$weekly['baseYear']=$baseYear;$weekly['searchStats']=$searchStats;}
        $mix=[];
        if(isset($last,$weekly['lines']['arriendo'],$searchStats)
            &&substr($data['rotation']['corte']['fecha']??'',0,10)===$last
            &&substr($data['rotation']['corte']['ventana_desde']??'',0,10)==="$baseYear-01-01"){
            $refs=self::inventory($data['rotation'],$options)['rentRefs']??[];
            $mix=self::allocation($refs,"$baseYear-01-01",$last,$current,$weekly['lines']['arriendo']['rows'],$options,$quota);
        }
        // El catálogo se consulta incluso cuando la demanda no alcanza el mínimo del modelo.
        $catalog32=['zones'=>[],'types'=>[],'profiles'=>[]];
        foreach($data['zones']['items']??[] as $z){
            if(($z['ciudad']??'')==='Cartagena'&&!empty($z['barrio']))$catalog32['zones'][]=$z['barrio'];
        }
        foreach([$history,$current] as $inventory)foreach($inventory['units']??[] as $u){
            $catalog32['zones'][]=$u['zone'];
            $catalog32['types'][]=$u['type'];
        }
        $catalog32['zones']=array_values(array_unique($catalog32['zones']));
        $catalog32['types']=array_values(array_unique($catalog32['types']));
        foreach($history['segments']??[] as $s){
            $catalog32['profiles'][]=array_intersect_key($s,array_flip(['op','zone','type','stratum','low','high','hits']));
        }
        return compact('catalog32','strategy','mix','searchStats','options','baseYear','weekly','targets','reference','signals','current','stock','quotas','agents','counts','strata','byMonth','needs','media');
    }

    /** Conserva las prioridades y reparte el resto por cierres de referencias únicas. */
    public static function allocation(array $refs,string $from,string $to,array $current,array $requests,array $options,int $quota):array
    {
        $rows=[];
        $profile=static function($zone,$type,$stratum,$price)use($options,&$rows){
            [$low,$high]=self::band('arriendo',$price,$options);
            $stratum=self::stratum($stratum);
            if(!$stratum||$low===null||!$zone||!$type)return null;
            $key=implode('|',[DistrictCoverage::key($zone),DistrictCoverage::key($type),$stratum,$low]);
            $rows[$key]??=compact('zone','type','stratum','low','high')+['leased'=>0,'stock'=>0,'first'=>0,'qty'=>0];
            return $key;
        };
        foreach($refs as $r){
            if(!OfferProjection::outcome($r,$from,$to)[0])continue;
            $key=$profile($r['barrio'],$r['tipo'],$r['estrato']??null,$r['canon']??null);
            if($key!==null)$rows[$key]['leased']++;
        }
        foreach($current['units'] as $u)if($u['rent']){
            $key=$profile($u['zone'],$u['type'],$u['stratum'],$u['canon']);
            if($key!==null)$rows[$key]['stock']++;
        }
        $left=$quota;
        foreach($requests as $r)if($r['qty']>0){
            $key=$profile($r['zone'],$r['type'],$r['stratum'],max(1,$r['low']));
            if($key===null)continue;
            $rows[$key]['first']=$rows[$key]['qty']=min($left,$r['qty']);
            $left-=$rows[$key]['qty'];
        }
        $total=array_sum(array_column($rows,'leased'));
        if(!$total)return [];
        $weights=[];
        foreach($rows as $k=>$r)if($r['leased'])$weights[$k]=$r['leased']/(1+$r['stock']+$r['first']);
        $split=static function(array $weights,int $qty):array{
            $sum=array_sum($weights);
            $parts=$fractions=[];
            foreach($weights as $k=>$weight){
                $share=$qty*$weight/$sum;
                $parts[$k]=(int)$share;
                $fractions[$k]=$share-$parts[$k];
            }
            uksort($fractions,static fn($a,$b)=>$fractions[$b]<=>$fractions[$a]?:$weights[$b]<=>$weights[$a]?:strcmp($a,$b));
            foreach(array_slice(array_keys($fractions),0,$qty-array_sum($parts)) as $k)$parts[$k]++;
            return $parts;
        };
        $types=[];
        foreach($weights as $k=>$w)$types[$rows[$k]['type']][$k]=$w;
        foreach($split(array_map('array_sum',$types),$left) as $type=>$n){
            foreach($split($types[$type],$n) as $k=>$qty)$rows[$k]['qty']+=$qty;
        }
        $groups=[];
        foreach($rows as $r)if($r['qty'])$groups[$r['type']][]=$r;
        uasort($groups,static fn($a,$b)=>array_sum(array_column($b,'qty'))<=>array_sum(array_column($a,'qty')));
        return compact('total','groups');
    }
}
