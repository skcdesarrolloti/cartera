<?php
declare(strict_types=1);
namespace App\Services;

final class RentalOffer
{
    public static function load(int $year,int $month,int $cut,int $id,?array $profiles,array $supply,bool $planning=false):array
    {
        $queries=[];
        foreach(['rent'=>'Arriendo','mixed'=>'Arriendo/Venta'] as $key=>$category){
            $queries[$key]=['route'=>'reportes/oferta','year'=>$year,'categoria'=>$category]+($id?['id_empleado'=>$id]:[]);
        }
        foreach([3=>'Precaptaciones',5=>'Captaciones'] as $k=>$label)
            $queries[$k]=['route'=>'ejecucion/mensual','year'=>$year,'area'=>'Arrendamientos','categoria'=>'Arriendo','tipo'=>$label,'tipo_valor'=>'cantidad','incluir_detalle'=>1];
        $queries['targets']=['route'=>'presupuestos/list','year'=>$year,'sin_cache'=>1];
        if($planning&&$cut&&$month<=$cut){
            $queries[14]=['route'=>'reportes/estudios-aseguradoras','year'=>$year];
            $queries['exits']=['route'=>'reportes/contratos/desocupaciones','year'=>$year];
        }
        $data=AdvisorReview::readSeries($queries);
        $portfolio=self::portfolio($data,$id);
        $goals=self::targets($data['targets']['presupuestos']??[],$id,$year,$planning?[3,5,13,9,14,50]:[3,5,13]);
        $coverage=self::coverage($profiles,$supply);
        $results=[];
        foreach([3,5] as $k)foreach($data[$k]['items']??[] as $item){
            $count=$id?AdvisorReview::ownActivity($item,$id):($item['ejecutado']??null);
            if($item['month']<=($month?:$cut)&&$item['month']<=$cut&&is_numeric($count)&&($id||$count>0))
                $results[(int)$item['month']][$k]=(int)$count;
        }
        $offer=compact('portfolio','goals','coverage','results');
        if($planning)$offer['growthSources']=array_intersect_key($data,[14=>true,'exits'=>true]);
        return $offer;
    }

    public static function targets(array $rows,int $id,int $year,array $types=[3,5,13]):array
    {
        $goals=$seen=[];
        foreach($rows as $r){
            $m=(int)$r['month'];$k=(int)$r['id_tipo'];$person=(int)$r['id_empleado'];
            if((int)$r['year']!==$year||(int)$r['id_area']!==1||!$person||($id&&$person!==$id)
                ||$m<1||$m>12||!in_array($k,$types,true)||$r['tipo_valor']!=='cantidad'||!is_numeric($r['cantidad']))continue;
            if(isset($seen[$m][$k][$person]))throw new \RuntimeException('Meta repetida');
            $seen[$m][$k][$person]=true;
            $goals[$m][$k]=($goals[$m][$k]??0)+(int)$r['cantidad'];
        }
        return $goals;
    }

    // El inventario actual y las franjas de canon se repiten para ambas modalidades.
    public static function portfolio(array $data,int $id):?array
    {
        if(!isset($data['rent']['inventario_actual'],$data['mixed']['inventario_actual']))return null;
        $count=$sum=$known=0;$seen=[];
        foreach($data['rent']['inventario_actual'] as $r){
            $key=(int)$r['id_funcionario'];
            if($id&&$id!==$key)continue;
            if(isset($seen[$key]))return null;
            $seen[$key]=true;
            $count+=(int)$r['arriendo'];$known+=(int)$r['canon_n'];$sum+=(float)$r['canon_sum'];
        }
        if(!$seen||$known>$count)return null;
        $mix=[];
        foreach(['barrio','tipo','valor_arriendo'] as $field){
            $totals=[];
            foreach($field==='valor_arriendo'?['rent']:['rent','mixed'] as $key){
                foreach($data[$key]['por_'.$field.'_historico_por_mes']??[] as $item){
                    $label=trim($item['categoria']??'')?:'Sin dato';
                    $totals[$label]=($totals[$label]??0)+(int)$item['total'];
                }
            }
            arsort($totals);
            $mix[$field]=array_sum($totals)===($field==='valor_arriendo'?$known:$count)?$totals:null;
        }
        return compact('count','known','sum','mix');
    }

    public static function coverage(?array $profiles,array $supply):?array
    {
        if($profiles===null)return null;
        $n=count($profiles);$measured=$gap=$lostGap=$ranges=$limits=$full=0;
        $priority=$monthly=$unknown=[];
        foreach($profiles as $r){
            $date=is_numeric($r['date'])?gmdate('Y-m-d',(int)$r['date']-18000):substr((string)$r['date'],0,10);
            $m=(int)substr($date,5,2);
            $monthly[$m]??=['all'=>0,'measured'=>0,'gap'=>0,'lost'=>0,'full'=>0];
            $row=&$monthly[$m];$row['all']++;
            $zones=array_values(array_unique(array_map(DistrictCoverage::key(...),$r['asked'])));
            $type=$r['type'];
            $range=isset($r['rangeMin'],$r['rangeMax']);
            if($range)$ranges++;
            elseif(isset($r['limit']))$limits++;
            if($zones&&$type&&($range||isset($r['limit']))){$full++;$row['full']++;}
            foreach(['Barrio pedido'=>!$zones,'Tipo solicitado'=>!$type,'Presupuesto'=>!isset($r['limit'])&&!$range] as $label=>$missing)
                if($missing)$unknown[$label]=($unknown[$label]??0)+1;
            $flags=[];
            foreach($zones as $zone)$flags[]=DistrictCoverage::compareDay($supply,$zone,$type,$date);
            if(!$flags||(!in_array('listed',$flags,true)&&in_array('unknown',$flags,true)))continue;
            $row['measured']++;$measured++;
            if(in_array('listed',$flags,true))continue;
            $row['gap']++;$gap++;
            if($r['lost']){$row['lost']++;$lostGap++;}
            sort($zones);
            $key=implode(' / ',$zones).' · '.$type;
            $priority[$key]=($priority[$key]??0)+1;
        }
        unset($row);
        arsort($priority);ksort($monthly);
        return compact('n','measured','gap','lostGap','ranges','limits','full','priority','monthly','unknown');
    }
}
