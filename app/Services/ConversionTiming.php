<?php
declare(strict_types=1);
namespace App\Services;

final class ConversionTiming
{
    public const BANDS=[
        'first'=>['≤ 1 h','> 1 a 4 h','> 4 h','Sin tiempo'],
        'quote'=>['≤ 2 h','> 2 a 4 h','> 4 h','Sin tiempo'],
        'after'=>['≤ 8 h','> 8 a 16 h','> 16 h','Sin retoma','Avance ≤ 8 h','Avance previo','Sin base']
    ];

    public static function summarize(array $times):array
    {
        $groups=[];
        foreach($times as $x){
            $flags=[
                'first'=>self::band($x['first'],1,4),
                'quote'=>self::band($x['quote'],2,4),
                'after'=>match(true){
                    $x['quote']===null=>6,
                    (bool)$x['prior']=>5,
                    (bool)$x['advanced']=>4,
                    default=>self::band($x['after'],8,16)
                },
                'total'=>0
            ];
            foreach(['all',$x['agent']] as $agent){
                foreach($flags as $field=>$bin){
                    $groups[$agent][$field][$bin]??=[0,0];
                    $groups[$agent][$field][$bin][0]+=$x['won'];
                    $groups[$agent][$field][$bin][1]++;
                }
            }
        }
        uasort($groups,static fn($a,$b)=>$b['total'][0][1]<=>$a['total'][0][1]);
        return $groups;
    }

    private static function band(?float $time,int $a,int $b):int
    {
        return $time===null?3:($time<=$a?0:($time<=$b?1:2));
    }

    // Only move already quoted tickets. Keep all unmeasured outcomes unchanged.
    public static function scenario(array $g,int $hours,float $fraction):float
    {
        [$wins,$tasks]=$g['total'][0];
        $early=$earlyN=$late=$lateN=0;
        foreach([0,1,2] as $i){
            [$w,$n]=$g['quote'][$i]??[0,0];
            if($i===0||($hours===4&&$i===1)){
                $early+=$w;$earlyN+=$n;
            }else{
                $late+=$w;$lateN+=$n;
            }
        }
        $change=$earlyN?($lateN*$early/$earlyN-$late)*$fraction:0;
        return ($wins+$change)/$tasks;
    }
}
