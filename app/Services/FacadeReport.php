<?php
declare(strict_types=1);
namespace App\Services;

final class FacadeReport
{
    public static function load(int $year,int $month,bool $sales,string $today):array
    {
        $cut=StrategicObjectivesService::closedMonth($year);
        $demand=null;
        if($cut&&$month<=$cut){
            try{
                $profile=MarketDemandProfile::load($year,$month?:1,$month?:$cut,$sales,false,false,true);
                if(!empty($profile['search']['coverage']))$demand=$profile['search']['facade']??null;
            }catch(\Throwable){}
        }
        $ads=[];
        if((int)substr($today,0,4)===$year&&(!$month||$month===(int)substr($today,5,2))){
            try{
                $ads=AdvisorReview::readSeries(MarketRefresh::queries('fachadas',$year,$month,$today,true))['fachadas']['data']??[];
            }catch(\Throwable){}
        }
        $journey=$demand!==null?($profile['search']['facadeJourney']??[]):[];
        $review=$journey['_review']??[];
        unset($journey['_review']);
        if($review){
            $staff=[];
            try{
                $list=AdvisorReview::readSeries(['staff'=>['route'=>'funcionarios/list','include_inactive'=>1]]);
                foreach($list['staff']['funcionarios']??[] as $person){
                    if(!empty($person['id_empleado']))$staff[$person['id_empleado']]=$person;
                }
            }catch(\Throwable){}
            foreach($review as &$case){
                $person=$staff[$case['staff']]??[];
                $case['active']=match(mb_strtolower(trim((string)($person['activo']??'')))){
                    'si','sí','1'=>'Activo','no','0'=>'Inactivo',default=>'Verificar'};
                $case['name']=trim($person['nombre']??'')?:($case['name']?:'Sin asignar');
            }
            unset($case);
        }
        return compact('journey','review')+self::build($year,$month,$sales,$today,$cut,$ads,$demand);
    }

    /** Una sola fila por búsqueda. Los eventos se suman por tarea, no son inmuebles únicos. */
    public static function track(array &$groups,array $chain,array $row,string $result,string $district,string $type,string $band,array $origin):void
    {
        $offered=[];
        $counts=['cotizaciones'=>0,'inmuebles_cotizados'=>0,'visitas'=>0];
        $missing=[];
        foreach($chain as $task){
            foreach($task['demanda']['barrios_ofrecidos']??[] as $zone){
                $name=trim((string)(is_array($zone)?($zone['barrio']??$zone['nombre']??''):$zone));
                if($name!=='')$offered[mb_strtolower($name)]=$name;
            }
            foreach($counts as $field=>$n){
                $v=$task['facadeCounts'][$field]??null;
                if(is_numeric($v)&&$v>=0)$counts[$field]+=(int)$v;
                else $missing[$field]=true;
            }
        }
        [$state,$cause,$source]=MarketUnmet::classification($row,$result);
        $won=$result==='won';
        $label=$won?'Con negocio':($state==='won'?'Cierre por conciliar':MarketBehavior::searchLabel($row,$result));
        $first=mb_strtolower(trim((string)($row['facadeFirst']??'')));
        $q=$counts['cotizaciones']>0;
        $v=$counts['visitas']>0;
        $step=$q?($v?'Cotización y visita':'Cotización sin visita registrada'):($v?'Visita sin cotización registrada':'Sin cotización ni visita registradas');
        if((!$q&&isset($missing['cotizaciones']))||(!$v&&isset($missing['visitas'])))$step='Actividad por verificar';
        $resolution=$row['resultado_busqueda']??[];
        $later=$state==='later'&&!$won;
        $noVisit=!$v&&!isset($missing['visitas']);
        if($later||($noVisit&&($q||!isset($missing['cotizaciones'])))){
            $next=$resolution['proxima_gestion']??null;
            $date=is_string($next)?substr($next,0,10):'';
            $denied=false;
            foreach($chain as $task)if(($task['resultado_busqueda']['recuperable']??null)===false)$denied=true;
            $action=match(true){
                $won||$state==='won'=>'Conciliar cierre',
                $denied=>'No contactar',
                $cause==='desistimiento'&&$source!=='Inferida'=>'Respetar desistimiento',
                ($resolution['recuperable']??null)!==true=>'Validar permiso y vigencia',
                $later=>'Retoma acordada por validar',
                ($resolution['estado']??'')==='abierta'=>'Revisar abierta',
                default=>'Revisar posible recuperación',
            };
            $groups['_review'][]=['id'=>(string)$row['id_busqueda'],'staff'=>(int)($row['responsable']['id_empleado']??0),
                'name'=>trim($row['responsable']['nombre']??''),'area'=>$district,'type'=>$type,'q'=>$q&&$noVisit,
                'none'=>!$q&&$noVisit&&!isset($missing['cotizaciones']),'later'=>$later,'won'=>$won,
                'date'=>preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$date)?$date:'—',
                'result'=>$label,'action'=>$action,'quotes'=>$counts['cotizaciones'],'visits'=>$counts['visitas']];
        }
        $dims=['Total'=>'Todas las búsquedas','Actividad'=>$step,'Resultado'=>$label,'Tipo'=>$type,'Presupuesto'=>$band,'Barrio solicitado o inferido'=>$district,
            'Origen del tipo'=>$origin['type'],'Origen del presupuesto'=>$origin['price'],'Primer contacto'=>$first===''?'Sin dato':($first==='aviso'?'Aviso':'Otro medio')];
        $common=['Búsquedas'=>1,'Con cotización'=>(int)$q,'Con visita'=>(int)$v,'Con negocio'=>(int)$won,
            'Cotizaciones'=>$counts['cotizaciones'],'Fichas cotizadas por tarea'=>$counts['inmuebles_cotizados'],'Visitas'=>$counts['visitas'],'Conteos incompletos'=>(int)(bool)$missing];
        foreach($dims as $dim=>$key)foreach($common as $k=>$n)$groups[$dim][$key][$k]=($groups[$dim][$key][$k]??0)+$n;
        foreach($offered?:['Sin barrio registrado'] as $key)foreach($common as $k=>$n)$groups['Barrios ofrecidos'][$key][$k]=($groups['Barrios ofrecidos'][$key][$k]??0)+$n;
    }

    public static function build(int $year,int $month,bool $sales,string $today,int $cut,array $ads,?array $demand):array
    {
        $catalog=json_decode(file_get_contents(__DIR__.'/../Data/facade_routes.json'),true,512,JSON_THROW_ON_ERROR);
        $history=json_decode(file_get_contents(__DIR__.'/../Data/facade_calls.json'),true,512,JSON_THROW_ON_ERROR);
        $rows=$districts=$seen=$records=$unknown=[];
        $key=static fn($n)=>mb_strtolower(trim((string)$n));
        $blank=static fn($route,$name)=>['route'=>$route,'name'=>$name,'ads'=>0,'new'=>0,'late'=>0,'calls'=>0,'search'=>0,'won'=>0];
        foreach($catalog['routes'] as $r=>$names)foreach($names as $name){
            $districts[$key($name)]=$name;
            $rows[$name]=$blank($r?'R'.$r:'Sin ruta',$name);
        }
        $resolve=static function($name)use(&$rows,$districts,$key,$blank){
            $name=$districts[$key($name)]??$name;
            if(!isset($rows[$name])){
                $routes=[];
                foreach(explode(' o ',$name) as $n)$routes[$rows[$districts[$key($n)]??'']['route']??'Por verificar']=true;
                $rows[$name]=$blank(count($routes)>1?'Varias rutas':array_key_first($routes),$name);
            }
            return $name;
        };
        $live=$ads&&(int)substr($today,0,4)===$year&&(!$month||$month===(int)substr($today,5,2));
        if($live)foreach($ads as $a){
            $code=trim((string)($a['codigo']??''),' #');
            $op=$key($a['tipo_negocio']??'');
            $rent=str_contains($op,'arriend')||str_contains($op,'alquil');
            $sell=str_contains($op,'venta');
            if(!$rent&&!$sell){$unknown[$code]=true;continue;}
            if(!($sales?$sell:$rent)||isset($seen[$code]))continue;
            $f=FacadeControl::summary([$a]);
            if(!$f){$live=false;break;}
            $seen[$code]=true;
            $name=$resolve(trim((string)($a['barrio']??''))?:'Sin barrio');
            $rows[$name]['ads']++;
            $rows[$name]['new']+=$f['Nuevo']??0;
            $rows[$name]['late']+=$f['Vencido']??0;
            $issue=$f['issues'][0][2]??'';
            $records[]=[$code,$name,$a['ruta']??'—',$rows[$name]['route'],$op,$issue?:($a['estado']??'Por verificar'),$a['dias']??'—',$a['max']??'—',$issue!==''?0:1];
        }
        if($unknown&&!$seen)$live=false;
        usort($records,static fn($a,$b)=>[$a[8],-(int)$a[6]]<=>[$b[8],-(int)$b[6]]);
        $calls=$year===(int)substr($history['through'],0,4)&&(!$month||$month===(int)substr($history['through'],5,2));
        if($calls)foreach($history['byLine'][$sales?'venta':'arriendo'] as $name=>$parts)
            $rows[$resolve($name)]['calls']+=$month?($parts[1]??0):array_sum($parts);
        foreach($demand??[] as $name=>[$n,$won]){
            $name=$resolve((string)$name);
            $rows[$name]['search']+=$n;
            $rows[$name]['won']+=$won;
        }
        return ['rows'=>array_values($rows),'records'=>$live?$records:[],'live'=>(bool)$live,'unknown'=>count($unknown),
            'catalog'=>$catalog['date'],'today'=>$today,'calls'=>$calls?$history['through']:null,
            'demand'=>$demand!==null,'cut'=>$cut,'mixed'=>$history['mixed']];
    }
}
