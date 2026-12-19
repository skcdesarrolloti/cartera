<?php
declare(strict_types=1);
namespace App\Services;

final class CommercialHours
{
    // Días no laborables nacionales. Traslados al lunes según la Ley 51 de 1983.
    private static function holidays(int $year):array
    {
        static $cache=[];
        if(isset($cache[$year]))return $cache[$year];
        $dates=['01-01','05-01','07-20','08-07','12-08','12-25'];
        $utc=new \DateTimeZone('UTC');
        foreach(['01-06','03-19','06-29','08-15','10-12','11-01','11-11'] as $mmdd){
            $day=new \DateTimeImmutable("$year-$mmdd",$utc);
            $days=(8-(int)$day->format('N'))%7;
            $dates[]=$day->modify("+$days days")->format('m-d');
        }
        // Domingo de Pascua gregoriano, algoritmo de Meeus.
        $a=$year%19;
        $b=intdiv($year,100);
        $c=$year%100;
        $f=intdiv($b+8,25);
        $g=intdiv($b-$f+1,3);
        $h=(19*$a+$b-intdiv($b,4)-$g+15)%30;
        $l=(32+2*($b%4)+2*intdiv($c,4)-$h-$c%4)%7;
        $x=$h+$l-7*intdiv($a+11*$h+22*$l,451)+114;
        $easter=gmmktime(0,0,0,intdiv($x,31),$x%31+1,$year);
        foreach([-3,-2,43,64,71] as $offset)$dates[]=gmdate('m-d',$easter+$offset*86400);
        return $cache[$year]=array_fill_keys($dates,true);
    }

    private static function shifts(int $day):array
    {
        $dow=(int)gmdate('N',$day);
        if($dow===7||isset(self::holidays((int)gmdate('Y',$day))[gmdate('m-d',$day)]))return [];
        return $dow===6?[[8,12]]:[[8,12],[14,18]];
    }

    /** Instante del siguiente control de cinco minutos dentro de la jornada. */
    public static function checkAt(int $start,int $minutes):int
    {
        $remaining=$minutes*60;
        for($day=intdiv($start-18000,86400)*86400+18000;;$day+=86400){
            foreach(self::shifts($day) as [$from,$until]){
                $a=max($start,$day+$from*3600);
                $b=$day+$until*3600;
                if($a>=$b)continue;
                if($remaining<$b-$a){
                    $check=intdiv($a+$remaining+299,300)*300;
                    if($check<$b)return $check;
                }
                $remaining=max(0,$remaining-($b-$a));
            }
        }
    }

    public static function elapsed(?int $start,?int $end):?float
    {
        if(!$start||!$end||$start>$end)return null;
        // Medianoche civil en Bogotá (UTC-5). Intersección con cada turno.
        $seconds=0;
        $day=intdiv($start-18000,86400)*86400+18000;
        for(;$day<$end;$day+=86400){
            foreach(self::shifts($day) as [$from,$until]){
                $seconds+=max(0,min($end,$day+$until*3600)-max($start,$day+$from*3600));
            }
        }
        return $seconds/3600;
    }
}
