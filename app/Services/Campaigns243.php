<?php
declare(strict_types=1);
namespace App\Services;

use App\Repositories\{CompetitionCuts,PromotionBoard};

final class Campaigns243
{
    private const ALIASES=[
   'Blasdelezo'=>'Blas De Lezo','4 Vientos'=>'Cuatro Vientos','Escallonvilla'=>'Escallon Villa',
   'Av Pedro De Heredia'=>'Avenida Pedro De Heredia','Avenida Pedro Heredia'=>'Avenida Pedro De Heredia',
   'Manzanilllo Del Mar'=>'Manzanillo Del Mar','Boquilla'=>'La Boquilla','Espinal'=>'El Espinal',
   'Pasacaballo'=>'Pasacaballos','La Concepcion (Cartagena)'=>'La Concepcion','Santa Lucia (Cartagena)'=>'Santa Lucia',
   'Daniel Lemetre'=>'Daniel Lemaitre','Variante Mamonla Gambote'=>'Variante Mamonal Gambote',
   'Recreo'=>'El Recreo','Plazuela'=>'La Plazuela','Rodeo'=>'El Rodeo','Delicias'=>'Las Delicias'
 ];
    public const TACTICS=[
        'capture'=>'Captación y referidos · Buscar oferta con aliados de la zona.',
        'test'=>'Referidos · Validar necesidades con la red local antes de invertir.',
        'defend'=>'Captación por referidos · Revisar renovaciones y reponer salidas.',
        'demand'=>'Generación de demanda · Promover fichas vigentes y medir búsquedas y visitas.'
    ];

    private static function key(string $area,string $type):string
    {
        return strtr(mb_strtolower(trim($area).'|'.trim($type)),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
    }

    private static function median(array $v):float
    {
        sort($v,SORT_NUMERIC);
        $i=intdiv(count($v),2);
        return ($v[$i]+$v[count($v)-1-$i])/2;
    }

    // Misma entrada que segments243 y rank243, sin simulaciones privadas.
    public static function top(array $p,array $deals,array $cuts,string $line,array $weights):array
    {
        $zones=array_column($p['zones'],'name','key');
        $all=$days=$times=$leaders=[];
        $segment=static function($zone,$type)use($zones,&$all){
            $name=$zones[$zone]??'';
            if(!$name||!$type||in_array(mb_strtolower(trim($type)),['','—','sin dato','por confirmar','sin confirmar'],true))return null;
            $key=self::key($name,$type);
            $all[$key]??=compact('key','name','type')+['n'=>0,'direct'=>0,'single'=>0,'available'=>0,'uncertain'=>0];
            return $key;
        };
        $end=substr($p['date'],0,7);
        $start=(new \DateTimeImmutable($end.'-01'))->modify('-2 months')->format('Y-m');
        foreach($p['signals'] as $s){
            if($s['month']<$start||$s['month']>$end)continue;
            $seen=[];
            foreach($s['zones'] as $zone)foreach($s['type'] as $type){
                $k=$segment($zone,$type);
                if(!$k||isset($seen[$k]))continue;
                $seen[$k]=true;
                $all[$k]['n']+=$s['n'];
                if($s['source']==='direct')$all[$k]['direct']+=$s['n'];
                if($s['single'])$all[$k]['single']+=$s['n'];
            }
        }
        foreach($p['units'] as $u){
            if($k=$segment($u['zone'],$u['type']))$all[$k][$u['available']?'available':'uncertain']++;
        }
        foreach($deals as $d)if((is_float($d[5])||is_int($d[5]))&&$d[5]>=0){
            $days[]=$times[self::key($d[0],$d[1])][]=$d[5];
        }
        $external=null;
        foreach($cuts as $cut){
            if($cut['date']>$p['date']||$cut['date']<=$external)continue;
            $counts=[];
            foreach($cut['rows'] as [$firm,$op,,$area,$type]){
                if(strtolower($op)!==$line)continue;
                $k=self::key(self::ALIASES[$area]??$area,$type);
                $counts[$k][$firm]=1+($counts[$k][$firm]??0);
            }
            if($counts){$leaders=array_map('max',$counts);$external=$cut['date'];}
        }
        $max=max(1,max(array_column($all,'n')?:[0]));
        $base=$days?self::median($days):0;
        $rows=[];
        foreach($all as $k=>$r){
            $n=$r['n'];$a=$r['available'];
            if($a<=1&&(!$n||$a+$r['uncertain']>1))continue;
            $kind=$a>1?($n>9?'defend':'demand'):($n>9?'capture':'test');
            $f=['demand'=>$n/$max,'speed'=>count($times[$k]??[])>=3?($base+1)/($base+1+self::median($times[$k])):null,
                'gap'=>$n?max(0,1-$a/$n):0,'leader'=>isset($leaders[$k])?min(1,$a/$leaders[$k]):null];
            $points=$coverage=0;
            foreach($weights as $factor=>$weight)if(isset($f[$factor])){
                $points+=$weight*$f[$factor];$coverage+=$weight;
            }
            if($coverage)$rows[]=$r+compact('points','coverage','kind')+['action'=>self::TACTICS[$kind]];
        }
        usort($rows,static fn($a,$b)=>$b['points']<=>$a['points']?:$b['direct']<=>$a['direct']?:$b['single']<=>$a['single']?:strcmp($a['key'],$b['key']));
        return compact('external','weights')+['rows'=>array_slice($rows,0,5),'date'=>$p['date'],'partial'=>$p['partial']];
    }

    public static function run(\mysqli $db,int $area,string $line,string $month,string $today):array
    {
        $board=new PromotionBoard($db,$area);
        $data=$board->read();
        $old=$data['campaigns243'][$month][$line]??null;
        $current=substr($today,0,7);
        $end=(new \DateTimeImmutable($month.'-01'))->modify('-1 day');
        $preview=$current<$month;
        if($month<'2027-01'||($preview&&$end->format('Y-m-d')!==$today)||$month<$current)return $old??[];
        if($old&&(!$old['preview']||$preview))return $old;
        $weights=$data['lead243'][(int)$month][$line]['values']??Goals18::LEAD243;
        $cut=$end->format('Y-m');
        $p=Expansion243::demand($cut,$line==='venta');
        $deals=Expansion243::deals($cut,$line);
        $batch=self::top($p,$deals['rows'],Expansion243::cuts(new CompetitionCuts($db,$area)),$line,$weights);
        if(!$batch['rows']||!$p['count']||!$p['units']||$p['date']!==$end->format('Y-m-d'))throw new \RuntimeException('Corte pendiente');
        $batch+=compact('preview','today')+['pending'=>$deals['pending']];
        return $board->store243($month,$line,$batch);
    }
}
