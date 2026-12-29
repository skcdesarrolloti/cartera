<?php
declare(strict_types=1);
namespace App\Services;

final class MarketBalance47
{
    // Proyección mínima. Ni contactos ni referencias internas salen de este método.
    public static function stock(bool $manager): array
    {
        $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $day=$today->format('Y-m-d');
        $data=AdvisorReview::readSeries(['current'=>['route'=>'reportes/oferta/cobertura',
            'desde'=>$today->format('Y-m-01'),'fecha_corte'=>$day,'incluir_inmuebles'=>1]]);
        $source=$data['current']??[];
        $stock=MarketInventory::inventory($source);
        if(($stock['date']??null)!==$day)return ['stock'=>null];
        return ['day'=>$day,'stock'=>self::units($stock,$source,$manager)];
    }

    public static function units(array $stock,array $source,bool $manager):array
    {
        $public=MarketInventory::operational($source);
        $codes=[];
        if($manager)foreach($source['inmuebles']??[] as $r){
            $code=$r['codigo_inmueble']??$r['promocion']['codigo']??'';
            if(preg_match('/^[0-9]{1,12}$/D',(string)$code))$codes[$r['ref']]=$code;
        }
        $rows=[];
        foreach($stock['units'] as $u){
            $ref=$u['ref'];
            foreach(['arriendo'=>'rent','venta'=>'sale'] as $line=>$flag){
                if(!$u[$flag])continue;
                $state=InventoryAvailability::coverage($public[$ref]??[],$line);
                $rows[]=[$state,ucfirst($line),$codes[$ref]??null,$u['zone'],$u['type'],null,
                    $line==='venta'?$u['price']:$u['canon'],empty($u['areaReview'])?$u['area']:null,
                    ['hab'=>$u['rooms'],'bath'=>$u['features']['banos']??null,'park'=>$u['features']['parqueaderos']??null,
                    'level'=>$u['stratum'],'furnished'=>$u['furnished'],'admin'=>$u['admin'],'use'=>$u['use']]];
            }
        }
        return $rows;
    }

    public static function demand(int $year,int $month,int $cut,bool $sale):array
    {
        if(!$cut||$month>$cut)return ['closed'=>false];
        $s=MarketDemandProfile::load($year,$month?:1,$month?:$cut,$sale,summaryOnly:true,balance47:true)['search']??null;
        if(!isset($s['requests47']))return ['closed'=>true,'rows'=>null];
        return ['closed'=>true,'rows'=>$s['requests47'],'budget'=>$s['budget47'],'count'=>$s['count'],
            'year'=>$year,'from'=>$month?:1,'to'=>$month?:$cut];
    }
}
