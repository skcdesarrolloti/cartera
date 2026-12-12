<?php
declare(strict_types=1);
namespace App\Services;

/** Total annual capture plan valued by rent, relative to the normal capture forecast. */
final class BusinessCaptureValueService
{
    public static function defaults():array{return ['basis'=>'model','average_canon'=>null,'segments'=>[],'scenarios'=>[],'scenarios_initialized'=>false];}
    /** Safe rendering of an invalid form; never used for calculation or persistence. */
    public static function formValues(array $raw):array
    {
        $out=self::defaults();$out['basis']=in_array($raw['basis']??null,['model','average','mix'],true)?$raw['basis']:'model';
        $text=static fn($v,$n)=>is_scalar($v)?mb_substr((string)$v,0,$n):'';
        $out['average_canon']=$text($raw['average_canon']??'',40);$out['scenarios_initialized']=($raw['scenarios_initialized']??false)===true||(string)($raw['scenarios_present']??'')==='1'||!empty($raw['scenarios']);
        foreach(array_slice(is_array($raw['scenarios']??null)?$raw['scenarios']:[],0,24)as$r)if(is_array($r)){$scenario=[];foreach(['name','date','notes','canon','months','count']as$key)$scenario[$key]=$text($r[$key]??'', $key==='notes'?2000:80);$out['scenarios'][]=$scenario;}
        foreach(array_slice(is_array($raw['segments']??null)?$raw['segments']:[],0,8)as$r)if(is_array($r))$out['segments'][]=['name'=>$text($r['name']??'',80),'canon'=>$text($r['canon']??'',40),'share'=>$text($r['share']??'',40)];
        return$out;
    }

    public static function validate(mixed $raw,bool $active):array
    {
        if(!is_array($raw))throw new \InvalidArgumentException('Configuración de cánones inválida.');
        $out=self::defaults();$basis=$raw['basis']??'model';
        if(!in_array($basis,['model','average','mix'],true))throw new \InvalidArgumentException('Selecciona una base válida para valorar la captación.');
        $out['scenarios']=BusinessOccupationScenarioService::validate($raw['scenarios']??[]);$out['scenarios_initialized']=($raw['scenarios_initialized']??false)===true||(string)($raw['scenarios_present']??'')==='1'||$out['scenarios']!==[];
        $out['basis']=$basis;$value=$raw['average_canon']??null;
        if($value!==null&&$value!==''){
            if(!is_numeric($value)||!is_finite((float)$value)||(float)$value<=0||(float)$value>1e11)throw new \InvalidArgumentException('El canon mensual debe ser positivo y no superar $100.000 millones.');
            $out['average_canon']=round((float)$value,2);if($out['average_canon']<=0)throw new \InvalidArgumentException('El canon mensual mínimo es $0,01.');
        }
        $rows=$raw['segments']??[];if(!is_array($rows)||count($rows)>8)throw new \InvalidArgumentException('Usa hasta ocho segmentos de captación.');
        foreach($rows as$r){
            if(!is_array($r))throw new \InvalidArgumentException('Segmento de captación inválido.');
            $name=$r['name']??'';$canon=$r['canon']??'';$share=$r['share']??'';
            if($name===''&&$canon===''&&$share==='')continue;
            if(!is_string($name)||mb_strlen($name)>80||!is_numeric($canon)||!is_finite((float)$canon)||(float)$canon<=0||(float)$canon>1e11||!is_numeric($share)||!is_finite((float)$share)||(float)$share<=0||(float)$share>100)throw new \InvalidArgumentException('Cada segmento requiere un canon positivo y una participación mayor que cero, hasta 100 %.');
            if(round((float)$canon,2)<=0||round((float)$share,2)<=0)throw new \InvalidArgumentException('Canon y participación deben ser al menos 0,01.');
            $out['segments'][]=['name'=>trim($name),'canon'=>round((float)$canon,2),'share'=>round((float)$share,2)];
        }
        if($active&&$basis==='average'&&$out['average_canon']===null)throw new \InvalidArgumentException('Indica el canon mensual objetivo de los inmuebles que quieres captar.');
        if($active&&$basis==='mix'&&(!$out['segments']||abs(array_sum(array_column($out['segments'],'share'))-100)>.001))throw new \InvalidArgumentException('Las participaciones del aporte anual de captación deben sumar 100 %.');
        return$out;
    }

    public static function revenue(array $canons):array
    {
        $active=0.;$months=[];
        for($m=1;$m<=12;$m++){$value=$canons[$m];$months[$m]=round($active+$value/2,2);$active+=$value;}
        return ['months'=>$months,'annual'=>round(array_sum($months),2)];
    }

    private static function shares(float $total,array $segments):array
    {
        $cents=(int)round($total*100);$allocated=[];$fractions=[];$used=0;
        foreach($segments as$i=>$row){$raw=$cents*$row['share']/100;$allocated[$i]=(int)floor($raw);$used+=$allocated[$i];$fractions[$i]=$raw-$allocated[$i];}
        arsort($fractions,SORT_NUMERIC);$keys=array_keys($fractions);
        for($i=0;$i<$cents-$used;$i++)$allocated[$keys[$i%count($keys)]]++;
        ksort($allocated);return array_map(static fn($n)=>$n/100,$allocated);
    }

    public static function calculate(float $gap,array $model,array $config):array
    {
        $base=self::revenue($model['months_canon']);$target=round($base['annual']+max(0.,$gap),2);
        $modelCanon=$model['count']>0?$model['canon']/$model['count']:null;$basis=$config['basis']??'model';
        if($basis==='mix')$segments=$config['segments']??[];
        else{$canon=$basis==='average'?($config['average_canon']??null):$modelCanon;$segments=$canon===null?[]:[['name'=>$basis==='model'?'Canon medio del modelo':'Canon mensual objetivo','canon'=>$canon,'share'=>100.]];}
        $out=['available'=>false,'basis'=>$basis,'baseline_revenue'=>$base['annual'],'required_revenue'=>$target,'reason'=>'Define un canon mensual objetivo o una mezcla cuya participación sume 100 %.'];
        if(!$segments||abs(array_sum(array_column($segments,'share'))-100)>.001)return$out;
        $counts=array_fill(1,12,0);$canons=array_fill(1,12,0.);$lines=[];$targets=self::shares($target,$segments);
        foreach($segments as$i=>$segment){
            if(($segment['canon']??0)<=0)return$out;
            $result=BusinessCommercialGapService::capture($targets[$i],$model,(float)$segment['canon']);
            if(!$result['available'])return array_replace($out,['reason'=>$result['reason']]);
            foreach($counts as$m=>$n){$counts[$m]+=$result['counts'][$m];$canons[$m]=round($canons[$m]+$result['canons'][$m],2);}
            $lines[]=$segment+['target'=>$targets[$i],'count'=>$result['count'],'contribution'=>$result['annual'],'months_count'=>$result['counts'],'months_canon'=>$result['canons'],'months_revenue'=>$result['monthly']];
        }
        $revenue=self::revenue($canons);$extra=[];foreach($revenue['months']as$m=>$v)$extra[$m]=round($v-$base['months'][$m],2);
        return array_replace($out,['available'=>true,'reason'=>'','count'=>array_sum($counts),'counts'=>$counts,'canons'=>$canons,'canon_total'=>round(array_sum($canons),2),'average_canon'=>array_sum($counts)>0?array_sum($canons)/array_sum($counts):null,'segments'=>$lines,'monthly_revenue'=>$revenue['months'],'revenue'=>$revenue['annual'],'additional_revenue'=>round(array_sum($extra),2),'monthly_additional'=>$extra]);
    }
}
