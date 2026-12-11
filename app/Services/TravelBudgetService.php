<?php
declare(strict_types=1);
namespace App\Services;

final class TravelBudgetService
{
    public const ACCOUNT='51052105';
    public const ITEMS=[
        'breakfast'=>['Desayunos','Alimentación',1.5], 'lunch'=>['Almuerzos','Alimentación',2.5], 'dinner'=>['Cenas','Alimentación',2.5],
        'standard'=>['Noches estándar','Alojamiento',12.], 'executive'=>['Noches ejecutivo','Alojamiento',18.],
        'urban'=>['Días de transporte urbano','Transporte terrestre',3.], 'other'=>['Días de otros gastos justificados','Otros',1.],
        'air'=>['Pasajes aéreos','Transporte aéreo',null], 'land'=>['Transporte intermunicipal','Transporte terrestre',null],
        'fuel'=>['Combustible','Combustible',null], 'tolls'=>['Peajes','Peajes',null], 'parking'=>['Parqueaderos','Parqueaderos',null], 'sea'=>['Marítimo / fluvial','Marítimo / fluvial',null],
        'additional'=>['Otros costos del viaje por cotización','Otros',null],
    ];
    public static function defaults(int $year):array
    {
        return ['allocation'=>'centralized_travel','year'=>$year,'status'=>'pending','reference_year'=>2026,'minimum'=>1750905.,'increase_pct'=>0.,'rates'=>array_map(fn($d)=>$d[2],array_filter(self::ITEMS,fn($d)=>$d[2]!==null)), 'trips'=>[], 'parameter_notes'=>'Referencia de la plantilla suministrada: SMMLV 2026. Topes internos propuestos, pendientes de aprobación. El incremento de proyección no equivale al salario mínimo legal del año futuro.'];
    }
    public static function text(mixed $v,int $max=4000):string {if(!is_string($v)||mb_strlen($v)>$max)throw new \InvalidArgumentException('Texto inválido o demasiado largo.');return trim($v);}
    private static function number(mixed $v,float $max,bool $integer=false):?float
    {
        if($v===null||$v==='')return null;
        if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>$max||($integer&&floor((float)$v)!=(float)$v))throw new \InvalidArgumentException('Revisa cantidades, tarifas y porcentajes: deben ser números válidos no negativos.');
        return (float)$v;
    }
    public static function validate(array $raw,bool $preserveLegacyAllocation=false):array
    {
        $year=$raw['year']??null;if(!is_int($year)||$year<2000||$year>2199)throw new \InvalidArgumentException('Año inválido.');$out=self::defaults($year);$centralized=!$preserveLegacyAllocation||($raw['allocation']??'')==='centralized_travel';if(!$centralized)unset($out['allocation']);
        $status=$raw['status']??'pending';if(!in_array($status,['pending','none','included'],true))throw new \InvalidArgumentException('Estado inválido.');$out['status']=$status;
        $ref=self::number($raw['reference_year']??null,2199,true);if($ref===null||$ref<2000)throw new \InvalidArgumentException('Indica el año del salario de referencia.');$out['reference_year']=(int)$ref;
        $out['minimum']=self::number($raw['minimum']??null,1e9);$out['increase_pct']=self::number($raw['increase_pct']??null,300);$out['parameter_notes']=self::text($raw['parameter_notes']??'');
        foreach($out['rates']as$k=>$v)$out['rates'][$k]=self::number($raw['rates'][$k]??null,100);
        $trips=$raw['trips']??[];if(!is_array($trips)||count($trips)>200)throw new \InvalidArgumentException('Máximo 200 grupos de viajes.');$out['trips']=[];$ids=[];
        foreach($trips as$t){if(!is_array($t))throw new \InvalidArgumentException('Viaje inválido.');$id=self::text($t['id']??'',100);if($id===''||isset($ids[$id]))throw new \InvalidArgumentException('Identificación de viaje repetida o vacía.');$ids[$id]=true;
            $r=['id'=>$id];foreach(['name','area','destination','objective','observations']as$k)$r[$k]=self::text($t[$k]??'',$k==='observations'?4000:500);
            $r['month']=self::number($t['month']??null,12,true);if($r['month']===null||$r['month']<1)throw new \InvalidArgumentException('Selecciona el mes de cada viaje.');$r['month']=(int)$r['month'];
            foreach(['travelers','journeys']as$k)$r[$k]=self::number($t[$k]??null,10000,true);
            $r['nature']=$t['nature']??'review';if(!in_array($r['nature'],['review','occasional','permanent'],true))throw new \InvalidArgumentException('Naturaleza del viático inválida.');
            $r['items']=[];foreach(self::ITEMS as$k=>$d){$i=$t['items'][$k]??['quantity'=>0,'unit_price'=>null];if(!is_array($i))throw new \InvalidArgumentException('Concepto inválido.');$r['items'][$k]=['quantity'=>self::number($i['quantity']??null,10000), 'unit_price'=>self::number($i['unit_price']??null,1e10),'included'=>$centralized||($i['included']??true)===true];}
            $out['trips'][]=$r;
        }
        return $out;
    }
    public static function calculate(array $c):array
    {
        $months=array_fill(1,12,0.);$known=$months;$groups=[];foreach(self::ITEMS as$d)$groups[$d[1]]=array_fill(1,12,0.);$lines=[];$excluded=0.;$warnings=[];
        $reference=$c['minimum']===null||$c['increase_pct']===null?null:round($c['minimum']*(1+$c['increase_pct']/100),2);
        $sum=static fn($v)=>in_array(null,$v,true)?null:round(array_sum($v),2);
        foreach($c['trips']as$t){$values=[];$omitted=0.;$m=$t['month'];$factor=$t['travelers']===null||$t['journeys']===null?null:$t['travelers']*$t['journeys'];$detail=[];
            foreach(self::ITEMS as$k=>$d){$i=$t['items'][$k]??['quantity'=>0,'unit_price'=>null,'included'=>true];$included=($c['allocation']??'')==='centralized_travel'||$i['included'];$qty=$i['quantity'];$price=$i['unit_price'];
                if($price===null&&$d[2]!==null)$price=$reference===null||$c['rates'][$k]===null?null:round($reference*$c['rates'][$k]/100,0);
                $amount=(($qty!==null&&(float)$qty===0.)||($factor!==null&&(float)$factor===0.))?0.:($qty===null||$factor===null||$price===null?null:round($qty*$factor*$price,2));
                if($amount!==null&&$amount>1e13)throw new \InvalidArgumentException('Importe excesivo; revisa las cantidades.');
                $detail[$k]=['quantity'=>$qty,'unit_price'=>$price,'amount'=>$amount,'included'=>$included];
                if(!$included){$omitted+=$amount??0.;continue;}$values[]=$amount;$known[$m]=round($known[$m]+($amount??0.),2);
                $groups[$d[1]][$m]=$groups[$d[1]][$m]===null||$amount===null?null:round($groups[$d[1]][$m]+$amount,2);
            }
            $annual=$sum($values);$months[$m]=$months[$m]===null||$annual===null?null:round($months[$m]+$annual,2);$excluded+=$omitted;
            if($t['nature']!=='occasional')$warnings[]=$t['name'].': revisar naturaleza salarial de manutención/alojamiento. No se calculan cargas de nómina automáticamente.';
            $lines[]=$t+['detail'=>$detail,'annual'=>$annual,'excluded'=>round($omitted,2),'months_values'=>array_replace(array_fill(1,12,0.),[$m=>$annual])];
        }
        if($c['status']==='pending'||($c['status']==='included'&&!$c['trips'])){$months=array_fill(1,12,null);if($c['status']==='included')$warnings[]='Agrega viajes o indica que no se presupuestan.';}
        if($c['status']==='none'){$months=$known=array_fill(1,12,0.);$lines=[];foreach($groups as&$g)$g=$months;unset($g);$excluded=0.;$warnings=[];}
        return ['lines'=>$lines,'months'=>$months,'known_months'=>$known,'annual'=>$sum($months),'known_annual'=>round(array_sum($known),2),'groups'=>$groups,'reference'=>$reference,'excluded'=>round($excluded,2),'warnings'=>$warnings];
    }
    public static function assertApplicable(array $c):void
    {
        if($c['status']==='pending')throw new \InvalidArgumentException('Completa el estado del presupuesto antes de aplicarlo.');
        if($c['status']==='none'&&$c['trips'])throw new \InvalidArgumentException('Hay viajes diligenciados: retíralos de la propuesta o elige Incluir viajes.');
        foreach($c['trips']as$t){foreach(['name','area','destination','objective']as$k)if($t[$k]==='')throw new \InvalidArgumentException('Completa funcionario/grupo, área, destino y objetivo.');if(($t['travelers']??0)<1||($t['journeys']??0)<1)throw new \InvalidArgumentException('Indica al menos un viajero y un viaje por grupo.');}
        if(self::calculate($c)['annual']===null)throw new \InvalidArgumentException('Faltan cantidades o tarifas. Escribe 0 cuando un concepto no aplique.');
    }
}
