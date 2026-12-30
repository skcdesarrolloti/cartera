<?php
declare(strict_types=1);
namespace App\Services;

final class SocialResults454
{
    public static function load(int $year,int $cut,bool $sales,int $month=0):array
    {
        $mode=$sales?'sale':'rent';
        $behavior=$sources=$mixed=null;
        try{
            $data=MarketDemandProfile::load($year,$month?:1,$cut,$sales,true);
            $behavior=$data['search']['behavior']??null;
        }catch(\Throwable){error_log('4.5.4 demanda no disponible');}
        try{
            $queries=MarketOrigins::queries($year,$month,$cut);
            $raw=RentalDemand::read(array_intersect_key($queries,['new_'.$mode=>true,'new_mixed'=>true]));
            $sources=MarketOrigins::newSources($raw,$mode,$cut,$month);
            $mixed=MarketOrigins::newSources($raw,'mixed',$cut,$month);
        }catch(\Throwable){error_log('4.5.4 captaciones no disponibles');}
        return ['year'=>$year,'cut'=>$cut,'rows'=>self::counts($behavior,$sources,$mixed)];
    }

    public static function counts(?array $b,?array $sources,?array $mixed):array
    {
        $rows=[];
        foreach(['Instagram','Facebook','YouTube','TikTok','LinkedIn','Estado WhatsApp','WhatsApp','Publicidad','Chat','Sitio web','Redes sociales','Sin dato','Por conciliar'] as $label){
            $rows[$label]=[0,0,0,0,0,0];
        }
        $linkedInSeen=[];
        foreach(array_keys(($b['media']??[])+($sources??[])+($mixed??[])) as $name){
            $key=strtolower(str_replace(' ','',trim((string)$name)));
            $key=match($key){
                'historiainstagram','publicidadinstagram'=>'instagram',
                'publicidadlinkedin'=>'linkedin',
                'publicidadfacebook'=>'facebook',
                default=>$key,
            };
            $label='Otros medios';
            foreach(array_keys($rows) as $candidate){
                if(strtolower(str_replace(' ','',$candidate))===$key){$label=$candidate;break;}
            }
            $rows[$label]??=[0,0,0,0,0,0];
            if($label==='LinkedIn'){
                if(isset($b['media'][$name]))$linkedInSeen['search']=true;
                if(isset($sources[$name]))$linkedInSeen['source']=true;
                if(isset($mixed[$name]))$linkedInSeen['mixed']=true;
            }
            $row=&$rows[$label];
            $row[0]+=array_sum($b['media'][$name]??[]);
            $row[1]+=$sources[$name]??0;
            $row[2]+=$mixed[$name]??0;
            if(isset($b['media'][$name])){
                if(!isset($b['socialVisits'][$name]))$row[3]=null;
                elseif($row[3]!==null)$row[3]+=$b['socialVisits'][$name];
            }
            $row[4]+=array_sum($b['wins'][$name]??[]);
            $row[5]+=$b['media'][$name]['first']??0;
            unset($row);
        }
        foreach($rows as &$r){
            if(!isset($b['media'],$b['wins']))$r[0]=$r[3]=$r[4]=$r[5]=null;
            if($sources===null)$r[1]=null;
            if($mixed===null)$r[2]=null;
        }
        if(empty($linkedInSeen['search']))foreach([0,3,4,5] as $i)$rows['LinkedIn'][$i]=null;
        if(empty($linkedInSeen['source']))$rows['LinkedIn'][1]=null;
        if(empty($linkedInSeen['mixed']))$rows['LinkedIn'][2]=null;
        return $rows;
    }
}
