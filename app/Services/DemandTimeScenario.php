<?php
declare(strict_types=1);
namespace App\Services;

final class DemandTimeScenario
{
    public const TARGETS=['first'=>90,'quote'=>85,'follow'=>90];

    public static function record(string $result,array $person,array $cross):array
    {
        $name=trim($person['nombre']??'')?:'Sin asignar';
        $id=(int)($person['id_empleado']??0)?:'name:'.$name;
        $stages=[
            'first'=>$cross['attention'][0]==='En 1 h o menos',
            'quote'=>$cross['quote'][0]==='En 2 h o menos',
            'follow'=>match($cross['follow'][0]){
                'En 8 h o menos'=>true,'Más de 8 h','Sin retoma registrada'=>false,default=>null
            }
        ];
        $confirmed=$cross['match'][0]==='Compatible';
        $listed=$confirmed||($cross['match'][0]==='Por verificar'&&$cross['listed'][0]==='Con publicación');
        $priced=$cross['budget'][1]!=='missing';
        return compact('id','name','result','stages','listed','confirmed','priced');
    }

    public static function calculate(array $rows):array
    {
        if(!$rows)return [];
        $people=[];
        foreach($rows as $r){
            $people[$r['id']]??=['name'=>$r['name'],'n'=>0,'won'=>0,'silent'=>0,'affected'=>0.0,'strict'=>0.0,'priced'=>0.0,'wide'=>0.0,
                'base'=>array_fill_keys(array_keys(self::TARGETS),0),'ok'=>array_fill_keys(array_keys(self::TARGETS),0)];
            $p=&$people[$r['id']];
            $p['n']++;
            $p['won']+=(int)($r['result']==='won');
            $p['silent']+=(int)($r['result']==='silent');
            foreach($r['stages'] as $k=>$ok){
                $p['base'][$k]+=(int)($ok!==null);
                $p['ok'][$k]+=(int)$ok;
            }
            unset($p);
        }
        foreach($people as &$p){
            foreach(self::TARGETS as $k=>$pct){
                $miss=$p['base'][$k]-$p['ok'][$k];
                $p['gap'][$k]=max(0,(int)ceil($p['base'][$k]*$pct/100)-$p['ok'][$k]);
                $p['fraction'][$k]=$miss?$p['gap'][$k]/$miss:0;
            }
        }
        unset($p);
        foreach($rows as $r){
            if(!$r['listed']||$r['result']==='won')continue;
            $unchanged=1;
            foreach($r['stages'] as $k=>$ok){
                if($ok===false)$unchanged*=1-$people[$r['id']]['fraction'][$k];
            }
            $weight=1-$unchanged;
            $people[$r['id']]['wide']+=$weight;
            if($r['result']!=='silent')continue;
            $people[$r['id']]['affected']+=$weight;
            if($r['confirmed'])$people[$r['id']]['strict']+=$weight;
            if($r['priced'])$people[$r['id']]['priced']+=$weight;
        }
        uasort($people,static fn($a,$b)=>$b['n']<=>$a['n']);
        $total=['name'=>'Consolidado'];
        foreach(['n','won','silent','affected','strict','priced','wide'] as $key)$total[$key]=array_sum(array_column($people,$key));
        foreach(['base','ok','gap'] as $key)foreach(self::TARGETS as $k=>$_)$total[$key][$k]=array_sum(array_column(array_column($people,$key),$k));
        return ['all'=>$total]+$people;
    }
}
