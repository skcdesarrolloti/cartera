<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorListingQuality
{
    public static function load(int $year,int $month,int $id,string $line):array
    {
        $today=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $from=sprintf('%04d-%02d-01',$year,$month?:1);
        if($from>$today->format('Y-m-d'))return ['notice'=>'Este período todavía no ha comenzado.'];
        $end=min($today->format('Y-m-d'),$month?date('Y-m-t',strtotime($from)):"$year-12-31");
        $sale=$line==='venta';
        $data=AdvisorReview::readSeries([
            'exec'=>['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>'Captaciones','tipo_valor'=>'cantidad','area'=>$sale?'Ventas':'Arrendamientos','categoria'=>$sale?'Venta':'Arriendo','incluir_detalle'=>1],
            'offer'=>['route'=>'reportes/oferta/cobertura','desde'=>$from,'fecha_corte'=>$end,'incluir_inmuebles'=>1]
        ]);
        if(empty($data['exec']['items'])||!isset($data['offer']['inmuebles'])||substr($data['offer']['corte']['fecha']??'',0,10)!==$end)
            return ['notice'=>'Falta confirmar el detalle de captaciones o el corte de oferta.'];
        $result=self::inspect($data['exec']['items'],$data['offer']['inmuebles'],$id,$line,$month,(int)substr($end,5,2));
        return $result+compact('from','end');
    }

    private static function profile(array $r,string $line):array
    {
        $missing=[];
        $price=$line==='venta'?'precio_venta':'canon';
        $attrs=[];
        foreach(['barrio'=>'Barrio','tipo'=>'Tipo','destinacion'=>'Destinación','estrato'=>'Estrato o no aplica'] as $field=>$label){
            $v=mb_strtolower(trim((string)($r[$field]??'')));
            if(in_array($v,['','sin confirmar','sin dato','por confirmar','desconocido'],true))$missing[]=$label;
            $attrs[]=$v;
        }
        $attrs[]=$f=InventoryStrategy::furnishing($r['amoblado']??null);
        if($f==='Sin confirmar')$missing[]='Amoblamiento o aplicabilidad';
        foreach(['area_m2'=>'Área en m²',$price=>$line==='venta'?'Precio de venta':'Canon mensual'] as $field=>$label)
            if(!is_numeric($r[$field]??null)||$r[$field]<=0)$missing[]=$label;
        if(InventoryValue::reviewArea($r))$missing[]='Área en revisión';
        $area=(float)($r['area_m2']??0);
        $rate=$area>0&&is_numeric($r[$price]??null)&&$r[$price]>0&&!InventoryValue::reviewArea($r)?$r[$price]/$area:null;
        $code=(string)($r['codigo_inmueble']??$r['promocion']['codigo']??'');
        $zone=$r['barrio']??'—';
        return compact('code','zone','attrs','area','rate','missing');
    }

    public static function inspect(array $items,array $stock,int $id,string $line,int $month,int $last):array
    {
        $refs=$seen=$months=$pool=$conflicts=$rows=[];
        $unlinked=0;
        foreach($items as $item){
            $n=(int)$item['month'];
            if($n<1||$n>$last||($month&&$month!==$n))continue;
            if(!is_numeric($item['ejecutado']??null)||count($item['detalle']??[])!=(float)$item['ejecutado'])continue;
            $months[$n]=true;
            foreach($item['detalle']??[] as $e){
                if($id&&(int)($e['id_empleado']??0)!==$id)continue;
                $category=mb_strtolower(trim((string)($e['categoria']??'')));
                if(!in_array($category,[$line,'arriendo o venta','arriendo/venta','arriendo y venta','mixta'],true))continue;
                if(empty($e['_ID'])||empty($e['ref'])){$unlinked++;continue;}
                if(isset($seen[$e['_ID']]))continue;
                $seen[$e['_ID']]=true;
                $refs[$e['ref']]=true;
            }
        }
        if(!$months)return ['notice'=>'El detalle mensual aún no se puede conciliar con las captaciones.'];
        foreach($stock as $r){
            $ref=$r['ref']??'';
            if(!$ref||!in_array($r['modalidad']??'',[$line,'mixta'],true))continue;
            $profile=self::profile($r,$line);
            $profile['available']=($r['situacion_al_corte']??'')==='disponible'&&($line==='venta'||empty($r['contrato_al_corte']));
            if(isset($pool[$ref])&&$pool[$ref]!==$profile)$conflicts[$ref]=true;
            $pool[$ref]=$profile;
        }
        $pool=array_diff_key($pool,$conflicts);
        foreach($refs as $ref=>$_){
            if(!isset($pool[$ref])){$unlinked++;continue;}
            $r=$pool[$ref];$rates=[];
            if(!$r['missing'])foreach($pool as $key=>$other){
                if($key===$ref||!$other['available']||$other['missing']||$other['attrs']!==$r['attrs'])continue;
                if($other['area']>=$r['area']*.8&&$other['area']<=$r['area']*1.2)$rates[]=$other['rate'];
            }
            sort($rates,SORT_NUMERIC);
            $size=count($rates);
            $median=$size>=5?($rates[intdiv($size,2)]+$rates[intdiv($size-1,2)])/2:null;
            $diff=$median?100*($r['rate']/$median-1):null;
            $state=$r['missing']?'Revisar datos':($diff===null?'Muestra insuficiente':(abs($diff)>15.00000001?($diff>0?'Por encima':'Por debajo'):'En rango'));
            $rows[]=$r+compact('size','median','diff','state');
        }
        return ['rows'=>$rows,'unlinked'=>$unlinked,'partial'=>count($months)!==($month?1:$last)];
    }
}
