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
        return self::build($year,$month,$sales,$today,$cut,$ads,$demand);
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
