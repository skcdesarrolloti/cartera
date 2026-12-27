<?php
declare(strict_types=1);
namespace App\Services;

final class ExternalSales322
{
    public static function load(int $year):array
    {
        if(!in_array($year,[2024,2025,2026],true))return [];
        $last=$year===2026?11:12;
        $end="$year-".($last===11?'11-30':'12-31');
        $data=AdvisorReview::readSeries([
          'closed'=>['route'=>'reportes/negocios/cerrados','linea'=>'venta','year'=>$year,'month_from'=>1,'month_to'=>$last,'incluir_negocios'=>1],
          'coverage'=>['route'=>'reportes/oferta/cobertura','desde'=>"$year-01-01",'fecha_corte'=>$end,'incluir_inmuebles'=>1]
        ]);
        return self::rows($data['closed']??[],$data['coverage']??[],"$year-01-01",$end);
    }

    public static function rows(array $closed,array $stock,string $from,string $end):array
    {
        $line=[];
        foreach($closed['lineas']??[] as $l)if(strtolower($l['linea']??'')==='venta')$line=$l;
        $cases=$closed['ventas_por_conciliar']??$line['ventas_por_conciliar']??[];
        $total=$line['conciliacion']['externas']??null;
        $byRef=$byCode=$out=$seen=[];
        $valid=substr($stock['corte']['fecha']??'',0,10)===$end&&substr($stock['corte']['ventana_desde']??'',0,10)===$from;
        foreach($valid?($stock['inmuebles']??[]):[] as $i=>$unit){
            if(!empty($unit['ref']))$byRef[$unit['ref']][]=$i;
            $code=$unit['codigo_inmueble']??$unit['promocion']['codigo']??'';
            if($code)$byCode[$code][]=$i;
        }
        foreach($cases as $c){
            if(($c['clase']??'')!=='externa')continue;
            $id=$c['id_caso']??null;
            if($id&&isset($seen[$id]))continue;
            if($id)$seen[$id]=true;
            $date=substr($c['fecha']??'',0,10);
            $code=$c['codigo_inmueble']??'';
            $ref=$c['ref']??'';
            $a=$byRef[$ref]??[];$b=$byCode[$code]??[];
            $idx=$a&&$b?array_intersect($a,$b):($a?:$b);
            $u=count($idx)===1?$stock['inmuebles'][reset($idx)]:[];
            if($code&&isset($u['codigo_inmueble'])&&(string)$u['codigo_inmueble']!==(string)$code)$u=[];
            $code=$code?:($u['codigo_inmueble']??$u['promocion']['codigo']??'');
            $reason=DistrictCoverage::key((string)($c['razon']??''));
            $flag=preg_match('/arrend|alquil|arriend/',$reason)?'Revisar arriendo':(preg_match('/vend|venta/',$reason)?'Menciona venta':($reason?'Otro motivo':'Sin motivo'));
            $days=null;$matches=[];
            foreach($u['intervalos']??[] as $span){
                $start=substr($span['inicio']??'',0,10);
                if(!$date||substr($span['fin']??'',0,10)!==$date||!empty($span['fin_desconocido'])||!$start||$start>$date)continue;
                $matches[$start]=InventoryStrategy::elapsed($start,$date);
            }
            if(count($matches)===1)$days=reset($matches);
            $p=$u['promocion']??[];
            $start=substr($p['desde']??'',0,10);$stop=substr($p['hasta']??'',0,10);
            $cycle=$start&&$start<=$date&&$stop===$date&&(!isset($p['inicio_ciclo'])||$p['inicio_ciclo']<=$date);
            $row=[$code?:'—',$date,$c['vendedor']??'desconocido',$flag,$u['barrio']??null,$u['tipo']??null,$u['modalidad']??null,$u['precio_venta']??null,$days,$u['consultas']['tareas']??null,$start,$stop];
            foreach(['leads','toques','cotizaciones','visitas','ofertas'] as $key){
                $quality=$p['calidad'][$key]??[];
                $row[]=$cycle&&in_array($key,['leads','cotizaciones','visitas'],true)&&is_numeric($p[$key]??null)&&($quality['estado']??'')==='completo'?$p[$key]:null;
                $row[]=null;
            }
            // Excepciones comprobadas manualmente en Comercial el 27/12/2026. No alterar la fuente.
            if($from==='2026-01-01'&&in_array((string)$code,['63420','97146','74955','72184','13293','47935','63682'],true)){
                $row[3]='Revisar · arriendo directo en el panel';
            }
            if((string)$code==='11062'&&$date==='2024-04-29'&&!$u){
                $row[4]='Manga';$row[7]=2800000000;
                $row[3]='Ficha manual · tipo por verificar';
            }
            $out[]=$row;
        }
        return compact('total','valid','out');
    }
}
