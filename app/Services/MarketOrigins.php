<?php
declare(strict_types=1);
namespace App\Services;

/** Captaciones nuevas por fecha de publicación, agrupadas por procedencia declarada. */
final class MarketOrigins
{
    private const MODES=['rent'=>'Arriendo','mixed'=>'Arriendo/Venta','sale'=>'Venta'];

    public static function queries(int $year,int $month,int $cut):array
    {
        if(!$cut||$month>$cut)return [];
        $queries=[];
        foreach(self::MODES as $mode=>$label){
            $base=['route'=>'reportes/captaciones','categoria'=>$label,'tipo_captacion'=>'Nueva',
                'month_from'=>$month?:1,'month_to'=>$month?:$cut];
            $queries["new_$mode"]=$base+['year'=>$year];
            $queries["prior_$mode"]=$base+['year'=>$year-1];
            $queries["state_$mode"]=$base+['year'=>$year,'estado'=>$mode==='sale'?'Vendido':'Arrendado'];
        }
        return $queries;
    }

    private static function extract(array $source,array $modes,string $prefix,int $month,int $cut):?array
    {
        $rows=[];
        foreach($modes as $mode){
            $r=$source[$prefix.'_'.$mode]??[];
            $total=$r['total_year']??null;
            if(!is_numeric($total)||$total<0)return null;
            $months=$origins=[];
            foreach($r['por_categoria']??[] as $category)
                if($category['categoria']!==self::MODES[$mode])return null;
            foreach($r['por_procedencia_por_mes']??[] as $item){
                $m=(int)$item['month'];
                if($m<1||$m>$cut||($month&&$m!==$month)||!is_numeric($item['total'])||$item['total']<0)return null;
                $key=trim($item['categoria']??'')?:'Sin identificar';
                $months[$key]=($months[$key]??0)+(int)$item['total'];
            }
            foreach($r['por_procedencia']??[] as $item){
                $key=trim($item['categoria']??'')?:'Sin identificar';
                $origins[$key]=($origins[$key]??0)+(int)$item['total'];
            }
            if(array_sum($months)!=(int)$total||$months!=$origins)return null;
            foreach($months as $key=>$quantity)$rows[$key]=($rows[$key]??0)+$quantity;
        }
        return $rows;
    }

    public static function build(array $source,int $month,int $cut):array
    {
        $groups=[];
        foreach(['Arriendo y mixtos'=>['rent','mixed'],'Solo venta'=>['sale']] as $name=>$modes){
            $new=self::extract($source,$modes,'new',$month,$cut);
            if($new===null)continue;
            $prior=self::extract($source,$modes,'prior',$month,$cut);
            $state=self::extract($source,$modes,'state',$month,$cut);
            foreach($state??[] as $key=>$n)if($n>($new[$key]??0)){$state=null;break;}
            $total=array_sum($new);
            $previous=$prior===null?null:array_sum($prior);
            $linked=$state===null?null:array_sum($state);
            $referrals=$new['Referido']??0;
            $referrals+=($new['Referido propietario']??0)+($new['Referido inquilino']??0);
            $items=[];
            arsort($new);
            foreach($new+($prior??[]) as $key=>$_){
                $items[]=[$key,$new[$key]??0,$prior===null?null:($prior[$key]??0),$state===null?null:($state[$key]??0)];
            }
            $groups[$name]=compact('total','previous','linked','referrals','items');
        }
        return $groups;
    }
}
