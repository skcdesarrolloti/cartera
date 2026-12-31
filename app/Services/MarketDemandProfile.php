<?php
declare(strict_types=1);
namespace App\Services;

final class MarketDemandProfile
{
    public static function indicators(?array $search):?array
    {
        if(!isset($search['count'],$search['levels'],$search['sources'],$search['directProfiles']))return null;
        $sources=$search['sources'];
        return [
            'counts'=>[$search['count'],$search['levels']['complete']+$search['levels']['partial'],
                $search['levels']['complete'],$sources['price']['direct'],$sources['area']['missing']],
            'direct'=>$search['directProfiles'],'coverage'=>!empty($search['coverage'])
        ];
    }

    public static function load(int $year,int $from,int $to,bool $sales,bool $volumeOnly=false,bool $audit=false,bool $summaryOnly=false,bool $recurring=false,bool $balance47=false,bool $partialReview=false,bool $follow21=false,bool $byDistrict=false,?DemandYearPages $paired=null,bool $throughToday=false,bool $searchOnly=false,?int $sliceFrom=null):array
    {
        $topic=$sales?'Venta':'Arriendo';
        $filter=['year'=>$year,'month_from'=>$from,'month_to'=>$to,'tema'=>$topic];
        $detail=['route'=>'reportes/tickets/conversion/detalle','rol'=>'gerencia','compradores'=>1,'limit'=>500]+$filter;
        $start=sprintf('%04d-%02d-01',$year,$from);
        $end=(new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$to)))->format('Y-m-t');
        if($summaryOnly||$throughToday)$end=min($end,(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d'));
        $queries=['summary'=>['route'=>'reportes/tickets']+$filter,'detail'=>$detail,
            'stock'=>['route'=>'reportes/oferta/cobertura','desde'=>$start,'fecha_corte'=>$end,'incluir_inmuebles'=>1]];
        if($summaryOnly)unset($queries['summary']);
        elseif($volumeOnly||$searchOnly)$queries=['detail'=>$detail];
        else $queries['zones24']=['route'=>'barrios/listar','detalle'=>1];
        if($balance47&&!$sales)$queries['calls42']=['route'=>'llamadas/estadisticas','motivo'=>'Arriendo','ligero'=>1,'include_advanced'=>0,'year'=>$year,'month_from'=>$from,'month_to'=>$to];
        $index=null;
        $supply=[];
        $result=$rows=[];
        $total=$unique=null;
        do{
            if($follow21||($audit&&!$sales))$queries['history']=['route'=>'reportes/tickets/conversion/eventos','incluir_llamadas_sin_tarea'=>0]+$queries['detail'];
            $batch=$paired ? $paired->read($queries,static fn($q)=>ReportesApi::many($q,5,25)) : ReportesApi::many($queries,5,25);
            if(isset($queries['calls42'])){
                $calls=self::decode($batch['calls42']??[])['data']??[];
                if(array_column($calls['por_motivo']??[],'categoria')===['Arriendo']&&is_numeric($calls['total_llamadas']??null)&&is_numeric($calls['tickets_creados']??null)){
                    $result['calls42']=[(int)$calls['total_llamadas'],(int)$calls['tickets_creados']];
                }
                unset($calls,$batch['calls42']);
            }
            if(isset($queries['stock'])){
                $stock=self::decode($batch['stock']??[]);
                $index=MarketDemandAttributes::index($stock,$start,$end,$sales);
                if(!$summaryOnly&&$index!==null)$presence24=MarketPotential::stock(self::decode($batch['zones24']??[]),$stock,$sales);
                if($audit&&!$sales&&$index!==null)$supply=MarketSearchAudit::supply($stock);
                unset($stock,$batch['stock'],$batch['zones24']);
                $summary=self::decode($batch['summary']??[]);
                if((int)($summary['year']??0)===$year && ($summary['filters']['tema']??'')===$topic){
                    $result=self::activity($summary,$from,$to);
                }
                unset($summary,$batch['summary']);
            }
            $page=self::decode($batch['detail']??[]);
            unset($batch['detail']);
            $count=(int)($page['paginacion']['total']??-1);
            $total??=$count;
            $unique??=$page['resumen']['busquedas_unicas']??null;
            if(($page['tema']??'')!==$topic || $count<0 || $count!==$total || !is_array($page['filas']??null))return $result;
            $history=isset($queries['history'])?self::decode($batch['history']??[]):[];
            $events=MarketSearchAudit::events($history,$page);
            $responses=$follow21?MarketSearchAudit::events($history,$page,true):null;
            unset($history);
            unset($batch);
            foreach($page['filas'] as $row){
                $id=(int)($row['id']??0);
                $date=substr((string)($row['creada']??''),0,7);
                if(!$id || isset($rows[$id]) || ($row['tema']??'')!==$topic ||
                    $date<sprintf('%04d-%02d',$year,$from) || $date>sprintf('%04d-%02d',$year,$to))return $result;
                $rows[$id]=array_intersect_key($row,array_flip(['creada','id_busqueda','estado','cierre','controles','resultado_busqueda']));
                if($partialReview||$follow21)$rows[$id]['id']=$id;
                if($follow21)$rows[$id]['stages21']=MarketSearchAudit::stages21($row,$events===null?null:($events[$id]??[]),$responses===null?null:($responses[$id]??[]),$date,$sales);
                if($summaryOnly&&!$volumeOnly){
                    $rows[$id]['facadeCounts']=array_intersect_key($row['conteos']??[],array_flip(['cotizaciones','inmuebles_cotizados','visitas']));
                    $rows[$id]['facadeFirst']=$row['medio_primer_contacto']??null;
                }
                if(!$volumeOnly)$rows[$id]+=array_intersect_key($row,['demanda'=>1,'medio'=>1]);
                else $rows[$id]+=array_intersect_key($row,['id'=>1,'medio'=>1,'medio_primer_contacto'=>1])
                    +['socialVisits'=>$row['conteos']['visitas']??null];
                if($volumeOnly&&$byDistrict){
                    $rows[$id]['demanda']=array_intersect_key($row['demanda']??[],array_flip(['barrios_aceptados','barrios_pedidos','preferencia_barrio','barrio_inmueble_consultado','extraidos_de_texto']));
                }
                if($recurring&&!$summaryOnly)$rows[$id]['counts232']=array_intersect_key($row['conteos']??[],array_flip(['visitas','cotizaciones','inmuebles_cotizados']));
                if($recurring)$rows[$id]['visits224']=$row['conteos']['visitas']??null;
                if($audit||$recurring)$rows[$id]+=array_intersect_key($row,array_flip(['id','id_cliente_anonimo','medio_primer_contacto']));
                if(!$volumeOnly){
                    $rows[$id]['responsable']=array_intersect_key($row['responsable']??[],['id_empleado'=>1,'nombre'=>1]);
                }
                if($audit&&!$sales){
                    $rows[$id]+=array_intersect_key($row,array_flip(['hitos','hitos_evidencia','conteos','oferta_al_solicitar']));
                    $rows[$id]['attempts']=$events===null?null:($events[$id]??[]);
                }
            }
            unset($events,$row);
            if(count($rows)===$total)break;
            $cursor=(int)($page['paginacion']['siguiente_cursor']??0);
            if(!$page['filas'] || count($rows)>$total || $cursor<=($queries['detail']['cursor']??0))return $result;
            unset($page);
            $queries=['detail'=>['cursor'=>$cursor]+$detail];
        }while(true);
        unset($page);
        if($searchOnly&&$sliceFrom!==null){
            if($sliceFrom<$from||$sliceFrom>$to)throw new \InvalidArgumentException();
            $full=self::comparisonVolume($rows,$sales);
            if(!$full||($unique!==null&&$full['count']!==(int)$unique))return [];
            $rows=array_filter($rows,static fn($r)=>(int)substr($r['creada'],5,2)>=$sliceFrom);
            $unique=null;
        }
        $profile=$volumeOnly?self::comparisonVolume($rows,$sales,$byDistrict?sprintf('%04d-%02d',$year,$to):null):self::profile($rows,$sales,sprintf('%04d-%02d',$year,$to),$index,($audit||$recurring)?$supply:null,$balance47,$partialReview,$follow21);
        if($profile && ($unique===null || $profile['count']===(int)$unique)){
            if($recurring)$result['recurring']=MarketRecurring::detail($rows,$index??[],$sales);
            if($balance47&&!$sales)$profile['audit42']=['tasks'=>count($rows),'calls'=>$result['calls42']??null,'fields'=>$profile['fields42']];
            $result['search']=$profile;
            if(!empty($presence24))$result['potential']=MarketPotential::join($presence24,$profile);
        }
        return $result;
    }

    /** El comparativo requiere el mes, el medio y el desenlace de cada búsqueda. */
    public static function comparisonVolume(array $rows,bool $sales,?string $through=null):array
    {
        $places=$chains=$latest=$months=$outcomes=$crosses=[];
        foreach($rows as $row){
            if(($row['estado']['grupo']??'')==='excluida')continue;
            $id=trim((string)($row['id_busqueda']??''));
            if(!$id)return [];
            $chains[$id][]=$row;
            if(!isset($latest[$id])||$row['creada']>=$latest[$id]['creada'])$latest[$id]=$row;
        }
        foreach($latest as $id=>$row){
            $date=substr($row['creada'],0,7);
            $month=(int)substr($date,5);
            $months[$date]=($months[$date]??0)+1;
            if($through!==null){
                [$areas,$free]=self::directAreas($row['demanda']??[]);
                [$notes,$ads]=self::signals($chains[$id],$sales,$through);
                $source=$areas||$free?'direct':($notes['area']?'note':($ads['area']?'ad':'missing'));
                $places[$id]=self::place($free?[]:($areas?:($notes['area']?:$ads['area'])),$source);
            }
            $state=MarketDemandTrend::outcome($chains[$id],$row,$sales);
            $outcomes[$month][$state]=($outcomes[$month][$state]??0)+1;
        }
        foreach($months as $date=>$n){
            $crosses[]=['month'=>[$date,'task'],'count'=>$n,'area'=>['','missing'],
                'type'=>['','missing'],'budget'=>['','missing']];
        }
        return ['behavior'=>MarketBehavior::summarize($chains,[],$sales,[],$places),'count'=>count($latest),'outcomes'=>$outcomes,'crosses'=>$crosses];
    }

    private static function decode(array $pair):array
    {
        $data=json_decode((string)($pair[0]??''),true);
        return ($pair[1]??0)===200 && ReportesApi::valid($data)?$data:[];
    }

    public static function activity(array $data,int $from,int $to):array
    {
        $total=(int)($data['total_year']??-1);
        $sum=0;
        foreach($data['serie_mensual']??[] as $month){
            if($month['month']<$from || $month['month']>$to)return [];
            $sum+=(int)$month['total'];
        }
        if($sum!==$total)return [];
        $groups=[];
        foreach(['tipo_inmueble'=>'Tipo registrado','destinacion'=>'Destinación','uso'=>'Uso','medio'=>'Medio de la tarea'] as $field=>$label){
            $counts=[];
            foreach($data['por_'.$field]??[] as $row){
                $key=trim((string)$row['categoria'])?:'Sin dato';
                $counts[$key]=($counts[$key]??0)+(int)$row['total'];
            }
            if(array_sum($counts)!==$total)continue;
            arsort($counts);
            $groups[$label]=$counts;
        }
        return ['tasks'=>$total,'groups'=>$groups];
    }

    private static function addLabel(array &$set,mixed $value):void
    {
        if(!is_string($value))return;
        $name=trim(preg_replace('/\s+/u',' ',$value));
        if($name!=='' && !is_numeric($name))$set[mb_strtolower($name)]=$name;
    }

    private static function directAreas(array $d):array
    {
        $areas=[];
        $accepted=($d['barrios_aceptados']??[])?:($d['barrios_pedidos']??[]);
        foreach($accepted as $area){
            $name=trim((string)(is_array($area)?($area['barrio']??''):$area));
            if($name!=='')$areas[mb_strtolower($name)]=$name;
        }
        ksort($areas);
        $free=!$areas && ($d['preferencia_barrio']??'')==='sin_preferencia';
        return [$areas,$free];
    }

    private static function place(array $areas,string $source):array
    {
        $names=[];
        foreach($areas as $name)$names[DistrictCoverage::key($name)]=$name;
        if(count($names)>1)return ['Varias zonas',$source];
        return [reset($names)?:'Sin zona específica',$source];
    }

    private static function signals(array $chain,bool $sales,?string $through):array
    {
        $notes=$ads=['type'=>[],'area'=>[]];
        $prices=[];
        foreach($chain as $item){
            $d=$item['demanda']??[];
            self::addLabel($ads['type'],$d['tipo_inmueble_consultado']??null);
            self::addLabel($ads['area'],$d['barrio_inmueble_consultado']??null);
            foreach($d['extraidos_de_texto']??[] as $e){
                $date=substr((string)($e['fecha']??''),0,7);
                if($through && $date && $date>$through)continue;
                $field=$e['campo']??'';
                $value=$e['valor']??null;
                if($field==='barrio_pedido')self::addLabel($notes['area'],$value);
                if(in_array($field,['tipo_inmueble','tipo_inmueble_pedido'],true))self::addLabel($notes['type'],$value);
                if($field===($sales?'precio_compra_maximo':'canon_tope') && is_numeric($value) && $value>0
                    && strtoupper($e['moneda']??$d['moneda']??'COP')==='COP')$prices[(string)(float)$value]=(float)$value;
            }
        }
        return [$notes,$ads,$prices];
    }

    private static function budgetBand(?float $price,array $limits):string
    {
        if($price===null)return 'Por confirmar';
        $cop=static fn($n)=>'$'.number_format($n,0,',','.');
        $low=0;
        foreach($limits as $high){
            if($price<$high)return ($low?$cop($low).' a menos de ':'Menos de ').$cop($high);
            $low=$high;
        }
        return $cop($low).' o más';
    }

    public static function profile(array $rows,bool $sales,?string $through=null,?array $index=null,?array $supply=null,bool $balance47=false,bool $partialReview=false,bool $follow21=false):array
    {
        $audit47=array_fill_keys(['direct','empty','absent','invalid','note','conflict','previous','generic','yes','no','yesMissing'],0);
        $fields42=array_fill_keys(['typeAbsent','areaAbsent','typePrior','areaPrior','noPreference','recover','noteOnly','full','struct'],0);
        $places=$all21=$pending21=$review21=$journey=$registration47=$requests47=$facade=$labels225=$unmet=$latest=$chains=[];
        foreach($rows as $row){
            if(($row['estado']['grupo']??'')==='excluida')continue;
            $key=trim((string)($row['id_busqueda']??''));
            if(!$key)return [];
            $chains[$key][]=$row;
            if(!isset($latest[$key]) || $row['creada']>=$latest[$key]['creada'])$latest[$key]=$row;
        }
        $segments=$zones=$districts=$attributes=$crosses=$types=$budgets=[];
        $levels=['complete'=>0,'partial'=>0,'exploratory'=>0,'pending'=>0];
        $quality21=['total'=>0,'complete'=>0];
        $directProfiles=0;
        $outcomes=$timingGroups=$simulationRows=[];
        $limits=OfferProjection::options()['bands'][$sales?'venta':'arriendo'];
        $sources=array_fill_keys(['type','area','price'],array_fill_keys(['direct','note','ad','missing'],0));
        $conflicts=0;
        $typed=$located=$open=$priced=$complete=0;
        foreach($latest as $id=>$row){
            $month=(int)substr($row['creada'],5,2);
            $result=MarketDemandTrend::outcome($chains[$id],$row,$sales);
            $outcomes[$month][$result]=($outcomes[$month][$result]??0)+1;
            $attrs=MarketDemandAttributes::record($attributes,$row,$chains[$id],$sales,$through,$index);
            [$notes,$ads,$prices]=self::signals($chains[$id],$sales,$through);
            $d=$row['demanda']??[];
            $type=trim((string)($d['tipo_inmueble']??''));
            [$areas,$free]=self::directAreas($d);
            $price=$d[$sales?'precio_compra_maximo':'canon_tope']??null;
            $discarded=!$sales && ($d['canon_tope_descartado']??false)===true;
            if(!is_numeric($price)||$price<=0||strtoupper($d['moneda']??'COP')!=='COP'||$discarded)$price=null;
            $typed+=(int)($type!=='');
            $located+=(int)(bool)$areas;
            $open+=(int)$free;
            $priced+=(int)($price!==null);
            $complete+=(int)($type!=='' && ($areas||$free) && $price!==null);
            foreach($areas as $key=>$name){
                $zones[$key]??=['name'=>$name,'count'=>0];
                $zones[$key]['count']++;
            }
            $values=['type'=>$type!==''?[mb_strtolower($type)=>$type]:[],'area'=>$free?['*'=>'Sin preferencia']:$areas];
            $origin=[];
            foreach($values as $field=>$set){
                $origin[$field]=$set?'direct':($notes[$field]?'note':($ads[$field]?'ad':'missing'));
                $values[$field]=$set?:($notes[$field]?:$ads[$field]);
                ksort($values[$field]);
            }
            if($supply!==null)$places[$id]=self::place($free?[]:$values['area'],$origin['area']);
            $origin['price']=$price!==null?'direct':'missing';
            if($price===null && count($prices)===1){
                $price=reset($prices);
                $origin['price']='note';
            }elseif($price===null && count($prices)>1)$conflicts++;
            foreach($origin as $field=>$source)$sources[$field][$source]++;
            $key=serialize([array_keys($values['type']),array_keys($values['area']),$origin]);
            $segments[$key]??=['type'=>implode(' o ',$values['type'])?:'Sin dato','area'=>implode(' o ',$values['area'])?:'Por confirmar','origin'=>$origin,'count'=>0,'prices'=>[]];
            $segments[$key]['count']++;
            if($price!==null)$segments[$key]['prices'][]=(float)$price;
            $typeLabel=$segments[$key]['type'];
            $band=self::budgetBand($price===null?null:(float)$price,$limits);
            $types[$typeLabel]??=['direct'=>0,'note'=>0,'ad'=>0,'missing'=>0,'count'=>0];
            $types[$typeLabel][$origin['type']]++;
            $types[$typeLabel]['count']++;
            $budgets[$band]??=['direct'=>0,'note'=>0,'missing'=>0,'count'=>0];
            $budgets[$band][$origin['price']]++;
            $budgets[$band]['count']++;
            $cross=self::cross($attrs,$values,$origin,$segments[$key],$band,$sales);
            if($balance47){
                if(!$sales){
                    if(!array_key_exists('tipo_inmueble',$d))$fields42['typeAbsent']++;
                    if(!array_key_exists('barrios_aceptados',$d)&&!array_key_exists('barrios_pedidos',$d))$fields42['areaAbsent']++;
                    if($free)$fields42['noPreference']++;
                    if($type!==''&&$areas&&$price!==null&&$origin['price']==='direct')$fields42['full']++;
                    if($type!==''&&$areas)$fields42['struct']++;
                    if(!$free&&$values['area']&&$values['type']&&$price!==null){
                        $fields42['recover']++;
                        if(!in_array('ad',$origin,true))$fields42['noteOnly']++;
                    }
                    $prevT=$prevA=false;
                    foreach($chains[$id] as $priorTask){
                        if($priorTask['creada']>=$row['creada'])continue;
                        $past=$priorTask['demanda']??[];
                        if($type===''&&trim((string)($past['tipo_inmueble']??''))!=='')$prevT=true;
                        foreach(($past['barrios_aceptados']??[])?:($past['barrios_pedidos']??[]) as $name42){
                            if(!$areas&&!$free&&trim((string)(is_array($name42)?($name42['barrio']??''):$name42))!=='')$prevA=true;
                        }
                    }
                    $fields42['typePrior']+=(int)$prevT;
                    $fields42['areaPrior']+=(int)$prevA;
                }
                $field47=$sales?'precio_compra_maximo':'canon_tope';
                $raw47=$d[$field47]??null;
                $status47=match(true){
                    $origin['price']==='direct'=>'direct',
                    $discarded=>'invalid',
                    !array_key_exists($field47,$d)=>'absent',
                    $raw47===null||$raw47===''=>'empty',
                    default=>'invalid'
                };
                $audit47[$status47]++;
                $entry=MarketBalance47::registration($d,$sales,$status47);
                if($entry!==null){
                    [$editor47,$valid47]=$entry;
                    $registration47[$editor47]??=['base'=>0,'valid'=>0];
                    $registration47[$editor47]['base']++;
                    $registration47[$editor47]['valid']+=(int)$valid47;
                }
                $answer47=MarketBalance47::answer($d['tiene_presupuesto']??null);
                $yes47=$answer47===true;
                if($yes47)$audit47['yes']++;
                if($answer47===false)$audit47['no']++;
                if($status47!=='direct'){
                    if($yes47)$audit47['yesMissing']++;
                    if($origin['price']==='note')$audit47['note']++;
                    if(count($prices)>1)$audit47['conflict']++;
                    $generic=$d['presupuesto']??$d['presupuesto_maximo']??null;
                    if(is_numeric($generic)&&$generic>0)$audit47['generic']++;
                    foreach($chains[$id] as $task47){
                        $prior=$task47['demanda']??[];
                        if($task47['creada']<$row['creada']&&is_numeric($prior[$field47]??null)&&$prior[$field47]>0
                            &&strtoupper($prior['moneda']??'COP')==='COP'&&($sales||empty($prior['canon_tope_descartado']))){
                            $audit47['previous']++;break;
                        }
                    }
                }
                // Una búsqueda puede aceptar varias alternativas. Conservar el tope sin redondearlo a una banda.
                $profile47=['zones'=>array_values($values['area']),'types'=>array_values($values['type']),
                    'high'=>$price===null?null:(float)$price,'sources'=>$origin];
                foreach(['estratos_aceptados'=>'level','habitaciones'=>'hab','banos'=>'bath','parqueaderos'=>'park',
                    'amoblado'=>'furnished','area_m2_minima'=>'minA','area_m2_maxima'=>'maxA',
                    ($sales?'precio_compra_minimo':'canon_minimo')=>'low'] as $field=>$key47){
                    [$v,$src]=$cross[$field]??[null,'missing'];
                    if($src==='direct'&&$v!=='Indiferente')$profile47[$key47]=$key47==='low'?(int)preg_replace('/[^0-9]/','',(string)$v):$v;
                }
                $key47=serialize($profile47);
                $requests47[$key47]??=$profile47+['count'=>0];
                $requests47[$key47]['count']++;
            }
            $cross['month']=[substr($row['creada'],0,7),'task'];
            $medium=$row['medio']??null;
            if(is_string($medium)&&mb_strtolower(trim($medium))==='aviso'){
                $district=$segments[$key]['area'];
                $facade[$district]??=[0,0];
                $facade[$district][0]++;
                if($result==='won')$facade[$district][1]++;
            }
            $cross['medium']=is_string($medium)&&trim($medium)!==''?[trim($medium),'task']:['—','missing'];
            $lossRow=$row;
            $closureId=$row['resultado_busqueda']['id_cierre']??null;
            if($closureId!==null && $closureId!==''){
                $lossRow['cierre']=[];
                foreach($chains[$id] as $task){
                    if((string)($task['cierre']['id_cierre']??'')===(string)$closureId){
                        $lossRow['cierre']=$task['cierre'];break;
                    }
                }
            }
            if(isset($row['facadeCounts'])&&is_string($medium)&&mb_strtolower(trim($medium))==='aviso'){
                FacadeReport::track($journey,$chains[$id],$lossRow,$result,$district,$typeLabel,$band,$origin);
            }
            MarketUnmet::record($unmet,$lossRow,$result,$cross,$price,isset($row['counts232'])?$chains[$id]:[]);
            if($supply!==null){
                $labels225[$id]=MarketBehavior::searchLabel($lossRow,$result);
                $cross['outcome']=[MarketSearchAudit::RESULTS[$result],'task'];
                if(!$sales){
                    $cross+=MarketSearchAudit::measure($chains[$id],$cross,$supply);
                    MarketSearchAudit::recordTiming($timingGroups,$result,$row['responsable']??[],$cross);
                    $simulationRows[]=DemandTimeScenario::record($result,$row['responsable']??[],$cross);
                }
            }
            $levels[$cross['level']]++;
            if($follow21){
                $person=$row['responsable']??[];
                $owner=trim((string)($person['nombre']??''))?:'Sin asignar';
                $key=($person['id_empleado']??0)?:'name:'.$owner;
                $pending=MarketUnmet::classification($lossRow,$result)[0]==='pending';
                $task21=['id'=>(int)$row['id'],'date'=>substr($row['creada'],0,10),
                    'partial'=>$cross['level']==='partial','pending'=>$pending]+($row['stages21']??MarketSearchAudit::stages21($row,null,null,substr($row['creada'],0,7),$sales));
                $all21[$key]['name']=$owner;
                $all21[$key]['tasks'][]=$task21;
                if($pending){
                    $pending21[$key]['name']=$owner;
                    $pending21[$key]['tasks'][]=$task21;
                }
            }
            if($partialReview && $cross['level']==='partial'){
                [$state21,$cause21,$source21]=MarketUnmet::classification($lossRow,$result);
                if($cause21==='silent')[$cause21,$source21]=['pendiente','Sin confirmar'];
                $owner21=trim((string)($row['responsable']['nombre']??''))?:'Sin asignar';
                $review21[$owner21][]=[
                    'task'=>(int)($row['id']??0),'date'=>substr($row['creada'],0,10),
                    'state'=>$state21,'area'=>$cross['area'][0],'type'=>$cross['type'][0],
                    'reason'=>$state21==='lost'?(MarketUnmet::CAUSES[$cause21]??'Por verificar').' · '.$source21:'—',
                    'answer'=>MarketBalance47::answer($d['tiene_presupuesto']??null),
                    'conflict'=>count($prices)>1
                ];
            }
            if($cross['level']==='complete' && $cross['direct'])$directProfiles++;
            MarketQuality21::record($quality21,$cross,$d,$sales,$type!=='' && ($areas||$free) && $price!==null);
            $signature=serialize($cross);
            $crosses[$signature]??=$cross+['count'=>0];
            $crosses[$signature]['count']++;
            if(!$free && $values['area']){
                $distinct=[];
                foreach($values['area'] as $area)$distinct[DistrictCoverage::key($area)]=$area;
                foreach($distinct as $code=>$area){
                    $districts[$code]??=['name'=>$area,'direct'=>0,'note'=>0,'ad'=>0,'count'=>0,'types'=>[]];
                    $district=&$districts[$code];
                    $district['count']++;
                    $district[$origin['area']]++;
                    $typeKey=DistrictCoverage::key($typeLabel);
                    $district['types'][$typeKey]??=['name'=>$typeLabel,'count'=>0,'direct'=>0,'note'=>0,'ad'=>0,'missing'=>0,'priced'=>0,'bands'=>[]];
                    $group=&$district['types'][$typeKey];
                    $group['count']++;
                    $group['priced']+=(int)($price!==null);
                    $group[$origin['type']]++;
                    $group['bands'][$band]??=['name'=>$band,'count'=>0,'direct'=>0,'note'=>0,'missing'=>0];
                    $group['bands'][$band]['count']++;
                    $group['bands'][$band][$origin['price']]++;
                    unset($group,$district);
                }
            }
        }
        foreach($segments as &$s){
            sort($s['prices']);
            $n=count($s['prices']);
            $s['priced']=$n;
            $s['median']=$n?($s['prices'][intdiv($n-1,2)]+$s['prices'][intdiv($n,2)])/2:null;
            unset($s['prices']);
        }
        unset($s);
        $order=static fn($a,$b)=>$b['count']<=>$a['count'];
        usort($segments,$order);
        usort($crosses,$order);
        uasort($types,$order);
        uasort($budgets,$order);
        usort($zones,$order);
        foreach($districts as &$district){
            usort($district['types'],$order);
            foreach($district['types'] as &$group){
                usort($group['bands'],static fn($a,$b)=>($a['missing']>0)<=>($b['missing']>0) ?: $order($a,$b));
            }
            unset($group);
        }
        unset($district);
        usort($districts,static fn($a,$b)=>($b['direct']+$b['note'])<=>($a['direct']+$a['note']) ?: $order($a,$b) ?: strcasecmp($a['name'],$b['name']));
        return ($follow21?['pending21'=>array_values($pending21),'all21'=>array_values($all21)]:[])+($partialReview?['review21'=>$review21]:[])+($balance47?['fields42'=>$fields42,'requests47'=>array_values($requests47),'budget47'=>$audit47,'registration47'=>$registration47]:[])+['facadeJourney'=>$journey,'facade'=>$facade,'quality21'=>MarketQuality21::result($quality21),'unmet'=>$unmet,'behavior'=>$supply===null?[]:MarketBehavior::summarize($chains,$index??[],$sales,$labels225,$places),'count'=>count($latest),'coverage'=>$index!==null,'scenario'=>DemandTimeScenario::calculate($simulationRows)]+compact('typed','located','open','priced','complete','segments','zones','sources','conflicts','districts','attributes','crosses','types','budgets','levels','directProfiles','outcomes','timingGroups');
    }

    private static function cross(array $attrs,array $values,array $origin,array $segment,string $band,bool $sales):array
    {
        $unit=$attrs['unit'];
        $areas=isset($values['area']['*'])?['*']:array_unique(array_map([DistrictCoverage::class,'key'],array_values($values['area'])));
        $same=$unit && count($areas)===1 && count($values['type'])===1
            && in_array(DistrictCoverage::key($unit['barrio']??''),$areas,true)
            && DistrictCoverage::key($unit['tipo']??'')===DistrictCoverage::key($segment['type']);
        $row=['districts'=>array_values($areas),'area'=>[$segment['area'],$origin['area']],
            'type'=>[$segment['type'],$origin['type']],'budget'=>[$band,$origin['price']]];
        foreach(MarketDemandAttributes::fields($sales) as $field=>$_){
            [$value,$source]=$attrs[$field]??['—','missing'];
            if($source==='ad'&&!$same)[$value,$source]=['—','missing'];
            if($field==='area_m2'&&is_numeric($value))$value=match(true){
                $value<50=>'< 50',$value<80=>'50 a < 80',$value<120=>'80 a < 120',$value<200=>'120 a < 200',default=>'200 o más'
            };
            $row[$field]=[$value,$source];
        }
        $physical=array_map(static fn($key)=>$row[$key][1],['area','type','estratos_aceptados','area_m2','habitaciones']);
        $row['direct']=$origin['price']==='direct' && !array_diff($physical,['direct']);
        $row['level']=match(true){
            !$areas || in_array('*',$areas,true) || !$values['type']=>'pending',
            in_array('missing',$physical,true)=>'exploratory',
            $origin['price']==='missing'=>'partial',
            default=>'complete'
        };
        return $row;
    }
}
