<?php
declare(strict_types=1);
namespace App\Services;

final class MarketQuality21
{
    public const LEVELS=['Mínimo'=>85,'Objetivo'=>95,'Superior'=>100];
    public const DIMENSIONS=[
        'fecha_mudanza'=>'Fecha prevista de ocupación',
        'canon_incluye_administracion'=>'Presupuesto con o sin administración',
        'flexibilidad_presupuesto'=>'Flexibilidad presupuestal',
        'prioridad_requisitos'=>'Requisitos indispensables y negociables',
        'forma_pago'=>'Forma de pago en compra',
        'finalidad_compra'=>'Finalidad de compra',
        'sector_economico'=>'Sector económico comercial',
    ];
    private const LABELS=[
        'tipo_inmueble'=>'Tipo','barrios_pedidos'=>'Barrio','barrio'=>'Barrio','estratos_aceptados'=>'Estrato',
        'area_m2'=>'Área','area_m2_minima'=>'Área mínima','area_m2_maxima'=>'Área máxima',
        'habitaciones'=>'Habitaciones','banos'=>'Baños','parqueaderos'=>'Parqueaderos','amoblado'=>'Amoblamiento',
        'caracteristicas_especiales'=>'Características especiales','destinacion'=>'Destinación','uso'=>'Uso',
        'canon_tope'=>'Canon','precio_compra_maximo'=>'Precio','urgencia_dias'=>'Urgencia',
        'forma_pago'=>'Forma de pago','fecha_mudanza'=>'Fecha de ocupación',
    ];

    private static function text(mixed $v):?string
    {
        if(!is_string($v))return null;
        $s=str_replace('_',' ',trim($v));
        if(in_array(mb_strtolower($s),['sin dato','pendiente','por confirmar','no aplica','sin definir','desconocido'],true))return null;
        return preg_match('/^[\pL][\pL\pN .,()&-]{0,72}$/uD',$s)?$s:null;
    }

    private static function value(string $k,array $d):?string
    {
        $v=$d[$k]??null;
        if($k==='fecha_mudanza'){
            $day=substr((string)$v,0,10);
            return preg_match('/^\d{4}-\d\d-\d\d$/D',$day)&&checkdate((int)substr($day,5),(int)substr($day,8),(int)$day)?$day:null;
        }
        if($k==='canon_incluye_administracion')return match(is_string($v)?mb_strtolower(trim($v)):$v){
            true,1,'1','sí','si'=>'Incluye administración',false,0,'0','no'=>'Sin administración',default=>null
        };
        if($k==='prioridad_requisitos'){
            $list=[];
            foreach($d['confirmacion']['campos']??[] as $field=>$info){
                $status=$info['estado']??'';
                if(!isset(self::LABELS[$field]))continue;
                if(in_array($status,['obligatorio','deseable','negociable'],true))
                    $list[]=($status==='obligatorio'?'Indispensable':($status==='deseable'?'Deseable':'Negociable')).' · '.self::LABELS[$field];
                elseif($status==='sin_preferencia')$free=true;
            }
            sort($list);
            return $list?implode(' / ',array_unique($list)):(!empty($free)?'Sin preferencia':null);
        }
        if($k==='sector_economico'&&is_array($v))$v=$v['nombre']??null;
        if($k==='flexibilidad_presupuesto'&&is_bool($v))return $v?'Ampliable':'Fijo';
        if(is_array($v)){
            $list=array_filter(array_map([self::class,'text'],$v));
            sort($list);
            return $list?implode(' / ',array_unique($list)):null;
        }
        return self::text($v);
    }

    public static function record(array &$q,array &$cross,array $d,bool $sales,bool $base):void
    {
        $dest=mb_strtolower(trim((string)($d['destinacion']??'')));
        $commercial=in_array($dest,['comercio','comercial','industrial','uso comercial'],true)
            ||in_array(mb_strtolower(trim((string)($d['tipo_inmueble']??''))),['local','oficina','bodega','local comercial'],true);
        $fields=$d['confirmacion']['campos']??[];
        $ok=$base && self::text($dest)!==null && self::text($d['tipo_inmueble']??null)!==null && empty($d['confirmacion']['por_confirmar']);
        // Las dimensiones físicas requieren evidencia directa o una excepción expresa en la ficha.
        $physical=['estratos_aceptados','area_m2'];
        if(!$commercial)$physical[]='habitaciones';
        foreach($physical as $field){
            if(in_array($fields[$field]['estado']??'',['no_aplica','sin_preferencia'],true))continue;
            $values=$field==='area_m2'?['area_m2','area_m2_minima','area_m2_maxima']:[$field];
            $confirmed=false;
            foreach($values as $key)if(($cross[$key][1]??'')==='direct')$confirmed=true;
            if(!$confirmed)$ok=false;
        }
        foreach($fields as $f=>$info){
            $state=$info['estado']??'';
            if($state==='por_confirmar')$ok=false;
            if(in_array($f,['barrio','barrios_pedidos'],true)&&in_array($state,['obligatorio','deseable'],true)&&empty($d['barrios_aceptados'])&&empty($d['barrios_pedidos']))$ok=false;
            if(in_array($state,['obligatorio','deseable','negociable'],true)&&isset(self::LABELS[$f])
                && in_array($d[$f]??null,[null,[], ''],true) && !in_array($f,['barrio','barrios_pedidos'],true))$ok=false;
        }
        foreach(self::DIMENSIONS as $k=>$title){
            $applies=match($k){
                'fecha_mudanza','canon_incluye_administracion'=>!$sales,
                'forma_pago','finalidad_compra'=>$sales,
                'sector_economico'=>$commercial,
                default=>true
            };
            if(($fields[$k]['estado']??'')==='no_aplica'&&$k!=='prioridad_requisitos')$applies=false;
            if(!$applies){$cross[$k]=['No aplica','computed'];continue;}
            $q['needed'][$k]=true;
            $present=$k==='prioridad_requisitos'?array_key_exists('confirmacion',$d):array_key_exists($k,$d);
            if($present)$q['seen'][$k]=true;
            $value=self::value($k,$d);
            if($k==='forma_pago'&&$value===null&&($cross[$k][1]??'')==='note'){$ok=false;continue;}
            $cross[$k]=$value!==null?[$value,'direct']:['—','missing'];
            if($value===null)$ok=false;
        }
        $q['total']++;
        if($ok)$q['complete']++;
    }

    public static function result(array $q):array
    {
        $missing=array_diff_key($q['needed']??[],$q['seen']??[]);
        $pct=$q['total']&&!$missing?100*$q['complete']/$q['total']:null;
        $level=$pct===null?'Pendiente':'Bajo mínimo';
        foreach(self::LEVELS as $label=>$goal)if($pct!==null&&$pct>=$goal)$level=$label;
        return ['total'=>$q['total'],'complete'=>$pct===null?null:$q['complete'],'pct'=>$pct,'level'=>$level,
            'pending'=>array_intersect_key(self::DIMENSIONS,$missing)];
    }
}
