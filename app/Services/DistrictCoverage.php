<?php
declare(strict_types=1);
namespace App\Services;

final class DistrictCoverage
{
    public const TYPES=['Apartamento','Casa','Apartaestudio','Local','Bodega','Oficina','Lote','Edificio','Casa lote','Hotel','Consultorio','Finca'];

    public static function key(string $name):string
    {
        $s=strtr(mb_strtolower(trim($name)),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
        $s=preg_replace('/\s+/u',' ',$s);
        return $s==='castillo grande'?'castillogrande':$s;
    }

    public static function load(int $year,int $end,string $type,int $start=1,bool $inventory=false,?string $through=null,array $options=[]):array
    {
        $from=sprintf('%04d-%02d-01',$year,$start);
        $date=sprintf('%04d-%02d-01',$year,$end);
        $to=(new \DateTimeImmutable($date))->format('Y-m-t');
        if($through!==null&&$through>=$date&&$through<=$to)$to=$through;
        $q=['directory'=>['route'=>'barrios/listar','detalle'=>1],
            'coverage'=>['route'=>'reportes/oferta/cobertura','desde'=>$from,'fecha_corte'=>$to,'incluir_inmuebles'=>1]
            +($type!==''?['tipo_inmueble'=>$type]:[])];
        $data=[];
        foreach(ReportesApi::many($q,5,30) as $key=>[$raw,$http]){
            $d=json_decode((string)$raw,true);
            if($http===200&&ReportesApi::valid($d))$data[$key]=$d;
        }
        $d=$data['coverage']??[];
        if(substr($d['corte']['fecha']??'',0,10)!==$to||substr($d['corte']['ventana_desde']??'',0,10)!==$from||
           self::key($d['filters']['tipo_inmueble']??'')!==self::key($type))return [];
        $supply=self::supply($d,$data['directory']['items']??[]);
        if($inventory&&$supply)$supply['inventory']=MarketInventory::inventory($d,$options);
        return $supply;
    }

    public static function supply(array $d,array $directory):array
    {
        if(!is_array($d['inmuebles']??null)||!is_array($d['por_barrio']??null))return [];
        $duplicates=$names=$stock=$dates=$refs=$catalog=$typeStock=[];
        foreach($directory as $item){
            $k=self::key($item['clave']??$item['barrio']);
            $names[$k]=$item['barrio'];
            $catalog[$k]=true;
        }
        $tot=['rent'=>0,'both'=>0,'leased'=>0,'uncertain'=>0,'occupiedMix'=>0,'uncertainRent'=>0];
        foreach($d['por_barrio'] as $row){
            $k=self::key($row['clave']);
            if(isset($stock[$k]))return [];
            $names[$k]??=$row['barrio'];
            $stock[$k]=array_fill_keys(array_keys($tot),0);
            if(!empty($row['en_catalogo']))$catalog[$k]=true;
        }
        foreach($d['inmuebles'] as $unit){
            $ref=$unit['ref']??'';
            if(!$ref)return [];
            $signature=[$unit['clave_barrio'],$unit['tipo'],$unit['modalidad'],$unit['situacion_al_corte'],!empty($unit['contrato_al_corte'])];
            $repeat=isset($refs[$ref]);
            if($repeat&&$refs[$ref]!==$signature)return [];
            $refs[$ref]=$signature;
            $k=self::key($unit['clave_barrio']);
            $names[$k]??=$unit['barrio'];
            $stock[$k]??=array_fill_keys(array_keys($tot),0);
            $item=&$stock[$k];
            $state=$unit['situacion_al_corte'];
            $mode=$unit['modalidad'];
            $contract=$unit['contrato_al_corte']??null;
            $before=$item;
            if($contract)$item['leased']++;
            if($state==='incierto')$item['uncertain']++;
            if(in_array($mode,['mixta','arriendo'],true)){
                $kind=self::key($unit['tipo']);
                if($state==='incierto'&&!$contract)$item['uncertainRent']++;
                if($state==='disponible'){
                    if($mode==='mixta'){
                        $item['both']++;
                        if($contract)$item['occupiedMix']++;
                    }elseif(!$contract)$item['rent']++;
                    if(!$contract&&!$repeat)$typeStock[$k][$kind]=($typeStock[$k][$kind]??0)+1;
                }
                foreach($unit['intervalos']??[] as $span){
                    $lo=substr($span['inicio']??'',0,10);
                    $hi=substr($span['fin']??'',0,10);
                    $ambiguous=!$lo||!empty($span['fin_desconocido'])||(!$hi&&empty($span['vigente']));
                    $dates[$k][$kind][]=[$lo,$hi,$ambiguous];
                }
            }
            if($repeat)$duplicates[]=['key'=>$k,'label'=>$names[$k].' · '.$unit['tipo'],'delta'=>array_map(static fn($a,$b)=>$a-$b,$item,$before)];
        }
        unset($item);
        foreach($stock as $values)foreach($values as $field=>$value)$tot[$field]+=$value;
        $api=$d['totales'];
        if($tot['rent']!==($api['publicados']['arriendo']??null)||$tot['both']!==($api['publicados']['mixta']??null)
            ||$tot['leased']!==($api['arrendados']??null)||$tot['uncertain']!==($api['inciertos']??null))return [];
        foreach($d['por_barrio'] as $row){
            $r=$stock[self::key($row['clave'])];
            if($r['rent']!==$row['publicados']['arriendo']||$r['both']!==$row['publicados']['mixta']||
               $r['leased']!==$row['arrendados']||$r['uncertain']!==$row['inciertos'])return [];
        }
        $raw=$tot;
        foreach($duplicates as $dup){
            foreach(array_keys($tot) as $pos=>$field){
                $stock[$dup['key']][$field]-=$dup['delta'][$pos];
                $tot[$field]-=$dup['delta'][$pos];
            }
        }
        $repeated=array_column($duplicates,'label');
        $full=($d['cobertura_historica']['completa']??false)===true;
        $date=$d['corte']['fecha']??'';
        return compact('raw','repeated','names','stock','tot','dates','typeStock','catalog','full','date');
    }

    // Se compara el día civil, sin afirmar compatibilidad de precio o de condiciones.
    private static function day(mixed $date):string
    {
        if(is_numeric($date))return gmdate('Y-m-d',(int)$date-18000);
        return substr((string)$date,0,10);
    }

    public static function compareDay(array $supply,string $k,string $kind,string $day):string
    {
        if(empty($supply['full'])||!isset($supply['catalog'][$k])||!in_array(self::key($kind),array_map(self::key(...),self::TYPES),true)
            ||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))return 'unknown';
        $unknown=false;
        foreach($supply['dates'][$k][self::key($kind)]??[] as [$lo,$hi,$ambiguous]){
            if(($lo&&$lo>$day)||($hi&&$hi<$day))continue;
            if(!$ambiguous)return 'listed';
            $unknown=true;
        }
        return $unknown?'unknown':'gap';
    }

    public static function cross(array $supply,array $profiles,string $type):array
    {
        $names=$supply['names']??[];
        $counts=$mix=$pairs=[];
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
                    $label=$kind?:'Sin tipo';
                    $mix[$k][$label]=($mix[$k][$label]??0)+1;
                    $status=self::compareDay($supply,$k,$label,self::day($profile['date']??null));
                    foreach(['lost',$status] as $metric)$counts[$k][$metric]=($counts[$k][$metric]??0)+1;
                    if($status==='gap'){
                        $pairs[$k][$label]??=['asked'=>0,'notes'=>0];
                        $pairs[$k][$label][$source]++;
                    }
                }
            }
        }
        $rows=[];
        foreach($names as $k=>$name){
            $row=($counts[$k]??[])+['name'=>$name,'asked'=>0,'notes'=>0,'lost'=>0,'listed'=>0,'gap'=>0,'unknown'=>0];
            $valid=isset($supply['stock'][$k])||isset($supply['catalog'][$k]);
            foreach(['rent','both','leased','occupiedMix','uncertainRent'] as $field)$row[$field]=$valid?($supply['stock'][$k][$field]??0):null;
            $row['total']=$valid?$row['rent']+$row['both']-$row['occupiedMix']:null;
            $types=$mix[$k]??[];
            arsort($types);
            $row['mix']=$types;
            $row['pairs']=[];
            foreach($pairs[$k]??[] as $label=>$pair){
                $row['pairs'][]=$pair+['type'=>$label,'zone'=>$name,'stock'=>$supply['typeStock'][$k][self::key($label)]??0,
                    'n'=>array_sum($pair),'lost'=>$types[$label]];
            }
            $row['action']=match(true){
                !$valid||empty($supply['full'])=>'Verificar cobertura',
                $row['gap']&&array_sum(array_column($row['pairs'],'asked'))>0=>'Revisar para captar',
                $row['gap']>0=>'Validar menciones',
                $row['unknown']>0=>'Confirmar fechas o tipo',
                $row['listed']>0=>'Revisar oferta y atención',
                $row['uncertainRent']>0=>'Confirmar disponibilidad',
                !$row['total']=>'Explorar con campaña',
                default=>'Medir exposición'
            };
            $rows[]=$row;
        }
        usort($rows,static fn($a,$b)=>[$b['gap'],$b['asked'],$b['lost'],$b['notes']]<=>[$a['gap'],$a['asked'],$a['lost'],$a['notes']]?:strcmp($a['name'],$b['name']));
        return $rows;
    }
}
