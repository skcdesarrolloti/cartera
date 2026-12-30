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

    // Datos de origen pendientes del contrato de conciliación con Llamadas.
    // Nunca atribuir al asignado de la tarea el dato que registró otra persona.
    public static function registration(array $d,bool $sale,string $status):?array
    {
        $trace=$d['registro_presupuesto']??[];
        $editor=filter_var($trace['id_empleado']??null,FILTER_VALIDATE_INT);
        if(!$editor||$editor<1||($trace['conciliado']??null)!==true)return null;
        $answer=self::answer($d['tiene_presupuesto']??null);
        if($answer===null)return null;
        $min=$d[$sale?'precio_compra_minimo':'canon_minimo']??null;
        $max=$d[$sale?'precio_compra_maximo':'canon_tope']??null;
        $empty=static fn($v)=>$v===null||$v==='';
        $valid=$answer
            ? $status==='direct'&&is_numeric($max)&&$max>0
                &&strtoupper(trim((string)($d['moneda']??'')))==='COP'
                &&($empty($min)||(is_numeric($min)&&$min>0&&$min<=$max))
                &&($sale||self::answer($d['canon_incluye_administracion']??null)!==null)
            : $empty($min)&&$empty($max)&&$status!=='invalid';
        return [$editor,$valid];
    }

    public static function answer(mixed $v):?bool
    {
        return match(is_string($v)?mb_strtolower(trim($v)):$v){
            true,1,'1','si','sí','true'=>true,false,0,'0','no','false'=>false,default=>null
        };
    }

    public static function score(array $audit,int $advisor):array
    {
        $base=$valid=0;
        foreach($audit as $editor=>$counts){
            if($advisor&&$advisor!==$editor)continue;
            $base+=$counts['base'];
            $valid+=$counts['valid'];
        }
        return compact('base','valid')+['rate'=>$base?100*$valid/$base:null];
    }

    public static function demand(int $year,int $month,int $cut,bool $sale,?int $advisor=null):array
    {
        if(!$cut||$month>$cut)return ['closed'=>false];
        $s=MarketDemandProfile::load($year,$month?:1,$month?:$cut,$sale,summaryOnly:true,balance47:true)['search']??null;
        if(!isset($s['requests47']))return ['closed'=>true,'rows'=>null];
        $base=['closed'=>true,'year'=>$year,'from'=>$month?:1,'to'=>$month?:$cut];
        if($advisor!==null){
            $result=self::score($s['registration47'],$advisor);
            if(!$advisor)$result+=['total'=>$s['count'],'direct'=>$s['budget47']['direct'],'notes'=>$s['budget47']['note']];
            return $base+['result'=>$result];
        }
        return $base+['audit42'=>$s['audit42']??null,'sources'=>$s['sources'],'rows'=>$s['requests47'],'budget'=>$s['budget47'],'count'=>$s['count']];
    }
}
