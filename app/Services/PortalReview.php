<?php
declare(strict_types=1);
namespace App\Services;

final class PortalReview
{
    public const MEDIA=['Finca Raíz','Cien Cuadras','Proppit'];

    public static function valid(string $from,string $to,string $today):bool
    {
        foreach([$from,$to] as $d)if(!preg_match('/^20\d\d-(0[1-9]|1[012])$/D',$d))return false;
        return $from>='2024-01' && $from<=$to && $to<=$today && substr($from,0,4)===substr($to,0,4);
    }

    private static function key(string $v):string
    {
        return str_replace([' ','_','-','í'],['','','','i'],mb_strtolower(trim($v)));
    }

    public static function calls(array $raw,string $name,string $topic):array
    {
        $d=$raw['data']??[];
        $n=$d['total_llamadas']??null;
        $t=$d['tickets_creados']??null;
        if(!is_numeric($n)||$n<0||!is_numeric($t)||$t<0||$t>$n)return [];
        if($n>0){
            foreach(['por_medio'=>$name,'por_motivo'=>$topic] as $field=>$expected){
                $rows=$d[$field]??[];
                if(count($rows)!==1||self::key($rows[0]['categoria']??$rows[0]['medio']??'')!==self::key($expected)
                    ||(int)($rows[0]['total']??-1)!==(int)$n)return [];
            }
        }
        $merit=$d['tickets_merecian']??null;
        $discard=is_numeric($merit)&&$merit>=$t&&$merit<=$n?(int)($n-$merit):null;
        return ['calls'=>(int)$n,'tasks'=>(int)$t,'discard'=>$discard,'pending'=>$discard===null?null:$n-$t-$discard];
    }

    public static function load(string $from,string $to,bool $sales,string $part):array
    {
        $year=(int)substr($from,0,4);
        $a=(int)substr($from,5);
        $b=(int)substr($to,5);
        $out=[];
        if($part==='visits'){
            $data=MarketDemandProfile::load($year,$a,$b,$sales,true)['search']['behavior']??[];
            foreach(self::MEDIA as $i=>$name){
                $out[$i]=null;
                foreach($data['media']??[] as $source=>$counts){
                    if(self::key($source)!==self::key($name))continue;
                    if(isset($data['socialVisits'][$source]))$out[$i]=[
                        'searches'=>array_sum($counts),'visited'=>$data['visitedSearches'][$source]??0,
                        'events'=>$data['socialVisits'][$source],'fallback'=>$counts['task']];
                }
            }
            return $out;
        }
        $topic=$sales?'Venta':'Arriendo';
        $queries=[];
        foreach(self::MEDIA as $i=>$name)$queries['c'.$i]=['route'=>'llamadas/estadisticas','motivo'=>$topic,
            'medio'=>$name,'ligero'=>1,'include_advanced'=>0,'year'=>$year,'month_from'=>$a,'month_to'=>$b];
        foreach(['origen','resultados'] as $tab)$queries[$tab]=['route'=>'reportes/portales/'.$tab,
            'rol'=>'gerencia','tema'=>$topic,'desde'=>$from,'hasta'=>$to];
        $raw=AdvisorReview::readSeries($queries);
        foreach(['origen','resultados'] as $tab)$reports[$tab]=MarketPortals::report($queries[$tab],$raw[$tab]??[])['data']??[];
        foreach(self::MEDIA as $i=>$name){
            $row=self::calls($raw['c'.$i]??[],$name,$topic);
            foreach($reports['origen']['canales']??[] as $c){
                if(self::key($c['canal']??'')!==self::key($name))continue;
                $row['searches']=$c['primero']??null;
                $row['wins']=$sales?($c['vendidas']??$c['entregas']??null):($c['entregas']??null);
            }
            foreach($reports['resultados']['portales']??[] as $c){
                if(self::key($c['nombre']??$c['portal']??'')!==self::key($name))continue;
                if(!empty($c['costo_distribuido'])&&empty($c['carga']['pendientes'])&&is_numeric($c['costo']??null))$row['cost']=$c['costo'];
            }
            $out[]=$row;
        }
        return $out;
    }
}
