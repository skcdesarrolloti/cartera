<?php
declare(strict_types=1);
namespace App\Services;

/** Una distribución por atributo. Los totales nunca suman anuncios ni menciones. */
final class MarketDemandAttributes
{
    public static function index(array $data,string $from,string $to,bool $sales):?array
    {
        if(substr($data['corte']['fecha']??'',0,10)!==$to ||
           substr($data['corte']['ventana_desde']??'',0,10)!==$from ||
           !is_array($data['inmuebles']??null))return null;
        $index=$duplicates=$codes=[];
        foreach($data['inmuebles'] as $unit){
            $ref=$unit['ref']??'';
            if(!$ref || !in_array($unit['modalidad']??'',[$sales?'venta':'arriendo','mixta'],true))continue;
            if(isset($index[$ref]))$duplicates[$ref]=true;
            $index[$ref]=array_intersect_key($unit,array_flip(['barrio','tipo','estrato','area_m2','habitaciones','banos','parqueaderos','amoblado','caracteristicas_especiales']));
            $index[$ref]['importe']=$unit[$sales?'precio_venta':'canon']??null;
            $index[$ref]['history225']=MarketBehavior::history($unit,$from,$to,$sales);
            $values=array_unique(array_filter(array_map(static fn($v)=>is_scalar($v)?trim((string)$v):'',
                [$unit['promocion']['codigo']??null,$unit['codigo_inmueble']??null]),static fn($v)=>$v!==''));
            $code=reset($values);
            if(count($values)===1&&preg_match('/^[0-9]{1,12}$/D',$code)&&(int)$code>0)$codes[$code][$ref]=true;
        }
        foreach($codes as $code=>$refs){
            if(count($refs)===1)$index[array_key_first($refs)]['codigo_inmueble']=(string)$code;
        }
        return array_diff_key($index,$duplicates);
    }

    public static function fields(bool $sales):array
    {
        return [
            'estratos_aceptados'=>'Estrato','destinacion'=>'Destinación','uso'=>'Uso o finalidad',
            ($sales?'precio_compra_minimo':'canon_minimo')=>$sales?'Compra mínima':'Canon mínimo',
            'area_m2'=>'Área (m²)','area_m2_minima'=>'Área mínima (m²)','area_m2_maxima'=>'Área máxima (m²)',
            'habitaciones'=>'Habitaciones','banos'=>'Baños','parqueaderos'=>'Parqueaderos',
            'amoblado'=>'Amoblamiento','caracteristicas_especiales'=>'Características especiales',
            'urgencia_dias'=>$sales?'Plazo de compra':'Urgencia de mudanza',
        ]+($sales?['forma_pago'=>'Forma de pago']:[]);
    }

    private static function label(string $field,mixed $v):?string
    {
        if($field==='amoblado'){
            if(in_array($v,[true,1,'1','si','sí','amoblado'],true))return 'Amoblado';
            if(in_array($v,[false,0,'0','no','sin_amoblar','sin amoblar'],true))return 'Sin amoblar';
            return $v==='indiferente'?'Indiferente':null;
        }
        if(in_array($field,['uso','destinacion','forma_pago','caracteristicas_especiales'],true)){
            return is_string($v)&&preg_match('/^[\pL][\pL _-]{0,55}$/u',trim($v))?str_replace('_',' ',trim($v)):null;
        }
        if(!is_numeric($v)||$v<0)return null;
        if($field==='urgencia_dias')return match(true){
            $v==0=>'Inmediata',$v<=15=>'1 a 15 días',$v<=30=>'16 a 30 días',$v<=60=>'31 a 60 días',default=>'Más de 60 días'
        };
        if($field==='estratos_aceptados')return in_array((string)$v,['1','2','3','4','5','6'],true)?(string)$v:null;
        if(str_starts_with($field,'area_m2'))return $v>0?(string)(float)$v:null;
        if(in_array($field,['canon_minimo','precio_compra_minimo'],true))return $v>0?'$'.number_format((float)$v,0,',','.'):null;
        return (int)$v==$v?(string)(int)$v:null;
    }

    public static function requested(array $d,bool $sales):string
    {
        $parts=[];
        foreach(self::fields($sales) as $key=>$title){
            if(in_array($key,['canon_minimo','precio_compra_minimo'],true)&&strtoupper($d['moneda']??'COP')!=='COP')continue;
            $values=[];
            self::collect($values,$key,$d[$key]??null);
            if($values)$parts[]=$title.' '.implode(', ',$values);
        }
        return implode(' · ',$parts)?:'Sin requisitos adicionales registrados';
    }

    private static function collect(array &$bucket,string $field,mixed $value):void
    {
        foreach(is_array($value)?$value:[$value] as $v){
            $label=self::label($field,$v);
            if($label!==null)$bucket[mb_strtolower($label)]=$label;
        }
    }

    public static function record(array &$stats,array $latest,array $chain,bool $sales,?string $through,?array $index):array
    {
        $d=$latest['demanda']??[];
        $fields=self::fields($sales);
        $notes=$ads=$refs=[];
        foreach($fields as $key=>$_)$notes[$key]=$ads[$key]=[];
        foreach($chain as $row){
            $req=$row['demanda']??[];
            foreach($req['extraidos_de_texto']??[] as $e){
                if($through && substr($e['fecha']??'',0,7)>$through)continue;
                $key=$e['campo']??'';
                if(!isset($fields[$key]))continue;
                if(str_ends_with($key,'minimo') && strtoupper($e['moneda']??$req['moneda']??'COP')!=='COP')continue;
                self::collect($notes[$key],$key,$e['valor']??null);
            }
            foreach($req['anuncios_relacionados']??[] as $ad){
                if(($ad['relacion']??'')==='consultado' && !empty($ad['ref']))$refs[$ad['ref']]=true;
            }
        }
        foreach($refs as $ref=>$_){
            foreach($index[$ref]??[] as $key=>$v){
                $key=$key==='estrato'?'estratos_aceptados':$key;
                if(isset($fields[$key]))self::collect($ads[$key],$key,$v);
            }
        }
        if(!$sales){
            if(in_array($d['mudanza_inmediata']??null,[true,1,'1'],true))$d['urgencia_dias']=0;
            elseif(!isset($d['urgencia_dias'])&&!empty($d['fecha_mudanza'])){
                $start=substr($latest['creada'],0,10);
                $end=substr((string)$d['fecha_mudanza'],0,10);
                if($end>=$start && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$end) && checkdate((int)substr($end,5,2),(int)substr($end,8),(int)$end))
                    $d['urgencia_dias']=(new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days;
            }
        }
        $cross=['unit'=>count($refs)===1?($index[array_key_first($refs)]??null):null];
        foreach($fields as $key=>$title){
            $direct=[];
            if(!str_ends_with($key,'minimo')||strtoupper($d['moneda']??'COP')==='COP')
                self::collect($direct,$key,$d[$key]??null);
            $values=$direct?:($notes[$key]?:$ads[$key]);
            $source=$direct?'direct':($notes[$key]?'note':($ads[$key]?'ad':'missing'));
            if(count($values)>1 && str_ends_with($key,'minimo'))$source='missing';
            $stats[$key]??=['title'=>$title,'direct'=>0,'note'=>0,'ad'=>0,'missing'=>0,'values'=>[]];
            $stats[$key][$source]++;
            if($source==='missing')continue;
            ksort($values,SORT_NATURAL);
            $label=implode(' / ',$values);
            if($source!=='ad'||$cross['unit'])$cross[$key]=[$label,$source];
            $stats[$key]['values'][$label]??=['direct'=>0,'note'=>0,'ad'=>0,'count'=>0];
            $stats[$key]['values'][$label][$source]++;
            $stats[$key]['values'][$label]['count']++;
        }
        return $cross;
    }
}
