<?php
declare(strict_types=1);
namespace App\Services;

final class DistrictCoverage
{
    public const TYPES=['Apartamento','Casa','Apartaestudio','Local','Bodega','Oficina','Lote','Edificio','Casa lote','Hotel','Consultorio'];
    private const MODES=['rent'=>'Arriendo','both'=>'Arriendo/Venta'];

    public static function key(string $name):string
    {
        $s=strtr(mb_strtolower(trim($name)),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
        $s=preg_replace('/\s+/u',' ',$s);
        return $s==='castillo grande'?'castillogrande':$s;
    }

    public static function load(int $year,int $end,string $type):array
    {
        $q=['directory'=>['route'=>'barrios/listar']];
        foreach(self::MODES as $key=>$mode){
            $q[$key]=['route'=>'reportes/oferta','year'=>'all','tipo_negocio'=>$mode,'cutoff_year'=>$year,'cutoff_month'=>$end]
                +($type!==''?['tipo_inmueble'=>$type]:[]);
        }
        $data=[];
        foreach(ReportesApi::many($q,4,16) as $key=>[$raw,$http]){
            $d=json_decode((string)$raw,true);
            if($http===200&&ReportesApi::valid($d))$data[$key]=$d;
        }
        return self::supply($data,$type);
    }

    public static function supply(array $data,string $type):array
    {
        $names=$stock=[];
        foreach($data['directory']['items']??[] as $item){
            $name=trim($item['barrio']??'');
            if($name!=='')$names[self::key($name)]=$name;
        }
        $catalog=count($names);
        foreach(self::MODES as $key=>$mode){
            $d=$data[$key]??[];
            $counts=[];
            $n=(int)($d['total_year']??-1);
            if($n<0||!is_array($d['por_barrio']??null))continue;
            foreach(['por_tipo_negocio'=>$mode,'por_estado'=>'Publico','por_tipo_inmueble'=>$type] as $field=>$value){
                if(!$value||!$n)continue;
                $list=$d[$field]??[];
                if(count($list)!==1||self::key($list[0]['categoria']??'')!==self::key($value)||(int)$list[0]['total']!==$n)continue 2;
            }
            foreach($d['por_barrio'] as $entry){
                $name=trim($entry['categoria']??'');
                $k=self::key($name);
                $names[$k]??=$name?:'Sin barrio';
                $counts[$k]=($counts[$k]??0)+(int)$entry['total'];
            }
            if(array_sum($counts)===$n)$stock[$key]=$counts;
        }
        return compact('names','stock','catalog');
    }

    public static function cross(array $supply,array $profiles,string $type):array
    {
        $names=$supply['names']??[];
        $counts=$mix=[];
        foreach($profiles as $profile){
            $kind=$profile['type'];
            if($type!==''&&self::key($kind)!==self::key($type))continue;
            $seen=[];
            foreach(['asked','notes'] as $source){
                foreach($profile[$source] as $name){
                    $k=self::key($name);
                    if(isset($seen[$k])||in_array($k,['','sin determinar','sin dato','sin identificar','desconocido'],true))continue;
                    $seen[$k]=true;
                    $names[$k]??=$name;
                    $counts[$k][$source]=($counts[$k][$source]??0)+1;
                    if(!$profile['lost'])continue;
                    $counts[$k]['lost']=($counts[$k]['lost']??0)+1;
                    $label=$kind?:'Sin tipo';
                    $mix[$k][$label]=($mix[$k][$label]??0)+1;
                }
            }
        }
        $rows=[];
        foreach($names as $k=>$name){
            $row=($counts[$k]??[])+['name'=>$name,'asked'=>0,'notes'=>0,'lost'=>0];
            foreach(self::MODES as $key=>$_)$row[$key]=isset($supply['stock'][$key])?($supply['stock'][$key][$k]??0):null;
            $row['total']=isset($row['rent'],$row['both'])?$row['rent']+$row['both']:null;
            $types=$mix[$k]??[];
            arsort($types);
            $row['mix']=$types;
            $row['action']=match(true){
                $row['total']===null=>'Verificar oferta',
                !$row['asked']&&!$row['notes']=>!$row['total']?'Explorar con campaña':'Medir exposición',
                !$row['asked']&&!$row['total']&&$row['lost']>0=>'Validar zona sin oferta',
                !$row['asked']=>'Validar menciones',
                !$row['total']=>'Validar para captar',
                default=>'Contrastar requisitos'
            };
            $rows[]=$row;
        }
        usort($rows,static fn($a,$b)=>[$b['asked'],$b['lost'],$b['notes'],$b['total']]<=>[$a['asked'],$a['lost'],$a['notes'],$a['total']]?:strcmp($a['name'],$b['name']));
        return $rows;
    }
}
