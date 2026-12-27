<?php
declare(strict_types=1);
namespace App\Services;

final class OfferProjection
{
    public const DAYS_PER_MONTH=365.25/12;
    public const LIMITS=[
        'min'=>['Consultas mínimas',3,1,1000],
        'sample'=>['Cierres mínimos con fechas',3,1,100],
        'max'=>['Máximo por segmento',3,1,500],
        'reserve'=>['Margen adicional (%)',0,0,200],
        'fallback'=>['Consultas por opción sin histórico',5,1,1000]
    ];
    public const BANDS=['arriendo'=>'1;1,5;2;3;4;5;7;10','venta'=>'150;250;400;600;1000;1500'];

    public static function options(array $input=[]):array
    {
        $settings=[];
        foreach(self::LIMITS as $key=>[$label,$default,$min,$max]){
            $n=filter_var($input[$key]??$default,FILTER_VALIDATE_INT);
            if($n===false||$n<$min||$n>$max)throw new \InvalidArgumentException("Revisa el campo «{$label}».");
            $settings[$key]=$n;
        }
        foreach(self::BANDS as $op=>$default){
            $text=$input[$op]??$default;
            $previous=0;
            if(!is_string($text)||strlen($text)>200)throw new \InvalidArgumentException('Revisa los límites de precio.');
            foreach(explode(';',$text) as $limit){
                $limit=trim(str_replace(',','.',$limit));
                $value=(int)round((float)$limit*1000000);
                if(!preg_match('/^\d{1,7}(\.\d{1,6})?$/D',$limit)||$value<=$previous)
                    throw new \InvalidArgumentException("Usa precios positivos en orden ascendente para $op, separados por punto y coma.");
                $settings['bands'][$op][]=$previous=$value;
            }
            $settings[$op]=$text;
        }
        return $settings;
    }

    // One outcome per listing. The API does not attribute a unique ticket to each closing.
    public static function outcome(array $unit,string $from,string $to):array
    {
        $reason=$unit['modalidad']==='venta'?'vendido':'arrendado';
        $last='';
        $days=null;
        foreach($unit['intervalos']??[] as $span){
            $end=substr($span['fin']??'',0,10);
            if(!$from||!$to||!$end||$end<$from||$end>$to||$end<=$last||!empty($span['fin_desconocido'])
                ||DistrictCoverage::key($span['motivo_fin']??'')!==$reason)continue;
            $finish=\DateTimeImmutable::createFromFormat('!Y-m-d',$end);
            if(!$finish||$finish->format('Y-m-d')!==$end)continue;
            $last=$end;
            $start=substr($span['inicio']??'',0,10);
            $begin=\DateTimeImmutable::createFromFormat('!Y-m-d',$start);
            $days=$begin&&$begin->format('Y-m-d')===$start&&$start<=$end?max(1,$begin->diff($finish)->days):null;
        }
        return [$last!=='',$days];
    }

    public static function trials(array $options):array
    {
        return [
            'min'=>min(self::LIMITS['min'][3],$options['min']+2),
            'sample'=>min(self::LIMITS['sample'][3],$options['sample']+2),
            'max'=>min(self::LIMITS['max'][3],$options['max']+2),
            'fallback'=>max(1,$options['fallback']-2)
        ];
    }

    public static function sensitivity(array $row,array $pool,int $months,array $options):array
    {
        $cases=[];
        foreach(self::trials($options) as $key=>$value){
            if($key==='min' && $row['hits']<$value){
                $cases[$key]=null;
                continue;
            }
            $scenario=self::estimate($row,$pool,$months,[$key=>$value]+$options);
            $cases[$key]=[$scenario['goal'],$scenario['source']==='Segmento'];
        }
        return $cases;
    }

    public static function estimate(array $row,array $pool,int $months,array $options,?float $monthlyDemand=null):array
    {
        $source='Regla provisional';
        $base=$row;
        if(count($row['durations']??[])>=$options['sample'])$source='Segmento';
        elseif(count($pool['durations']??[])>=$options['sample']){
            $base=$pool;
            $source='Mismo tipo y operación · todos los barrios';
        }
        $days=$base['durations']??[];
        sort($days,SORT_NUMERIC);
        $n=count($days);
        $median=$n?($days[intdiv($n-1,2)]+$days[intdiv($n,2)])/2:null;
        $monthly=$monthlyDemand??($row['hits']/$months);
        $rate=($base['closed']??0)/$base['hits'];
        $raw=$n>=$options['sample']?$monthly*$rate*$median/self::DAYS_PER_MONTH:$monthly/$options['fallback'];
        $uncapped=(int)ceil($raw*(1+$options['reserve']/100));
        return compact('source','median','monthly','rate','uncapped')+['sampleSize'=>$n,'baseHits'=>$base['hits'],
            'baseClosed'=>$base['closed']??0,'goal'=>min($options['max'],$uncapped)];
    }
}
