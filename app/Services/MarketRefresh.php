<?php
declare(strict_types=1);
namespace App\Services;

/** Solo lecturas. La sesión conserva resúmenes por corte, nunca contactos ni tickets. */
final class MarketRefresh
{
    public const GROUPS=['objetivos','origenes','fichas','seguimiento','cierres','mapa','negocios','promocion','portales','anuncios','cobertura','fachadas','red'];
    public static function queries(string $group,int $year,int $month,string $today,bool $inspect):array
    {
        $from=$month?:1;
        $end=min($month?:12,$year===(int)substr($today,0,4)?(int)substr($today,5,2):12);
        $start=sprintf('%04d-%02d-01',$year,$from);
        $range=['year'=>$year,'month_from'=>$from,'month_to'=>$end];
        $out=[];
        if($group==='objetivos')$out['metas']=['route'=>'presupuestos/metas-aprobadas','year'=>$year];
        if($group==='mapa')$out['mapa']=['route'=>'barrios/poligonos','geometria'=>1];
        if($group==='fachadas')$out['fachadas']=['route'=>'reportes/avisos-en-fachada/listar','action'=>'listar'];
        if($group==='cobertura')$out['cobertura']=['route'=>'reportes/oferta/cobertura','desde'=>$today,'fecha_corte'=>$today,'incluir_inmuebles'=>1];
        if($group==='anuncios'){
            foreach(['cupos',...($inspect?['anuncios','lectura','conciliacion']:[])] as $tab){
                $out[$tab]=MarketPortals::query($tab,$year,$month,false,0,false,$today);
                if($tab==='anuncios')$out['anunciosVenta']=MarketPortals::query($tab,$year,$month,true,0,false,$today);
            }
        }
        if($start<=$today){
            $dates=['desde'=>$start,'hasta'=>min($today,(new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,$end)))->format('Y-m-t'))];
            if($group==='red'){
                $out['club']=['route'=>'reportes/club-pph']+$range;
                foreach(['Arriendo','Venta','Captacion','Recaptacion','Arriendo o venta'] as $reason)
                    $out[$reason]=['route'=>'llamadas/estadisticas','motivo'=>$reason,'ligero'=>1,'include_advanced'=>0]+$range;
            }
            if($group==='negocios')$out['negocios']=['route'=>'reportes/negocios/cerrados','incluir_negocios'=>1]+$range;
            if($group==='cierres')$out['cierres']=['route'=>'reportes/tickets/control-cierres','incluir_eventos'=>0]+$range;
            if($group==='promocion')$out['promocion']=['route'=>'reportes/oferta/promocion']+$range;
            if($group==='origenes')$out['Captacion']=['route'=>'reportes/mercadeo/origenes','tema'=>'Captacion']+$dates;
            foreach(['Arriendo','Venta'] as $topic){
                if($group==='origenes')$out[$topic]=['route'=>'reportes/mercadeo/origenes','tema'=>$topic]+$dates;
                if(in_array($group,['fichas','seguimiento'],true)){
                    $out[$topic]=['route'=>$group==='fichas'?'reportes/demanda/caracterizacion':'reportes/demanda/oferta','tema'=>$topic,'compradores'=>1]+$range;
                }
                if($group==='portales')foreach(['resultados','origen'] as $tab)
                    $out[$tab.$topic]=MarketPortals::query($tab,$year,$month,$topic==='Venta',0,false,$today);
            }
        }
        foreach($out as &$q)$q['rol']='gerencia';
        return $out;
    }

    public static function load(string $group,int $year,int $month,string $today,bool $inspect):array
    {
        $queries=self::queries($group,$year,$month,$today,$inspect);
        $items=$failed=$pending=[];
        if(!$queries)return ['future'=>true,'items'=>[],'failed'=>[]];
        $raw=AdvisorReview::readSeries($queries);
        foreach($queries as $key=>$q){
            $d=$raw[$key]??[];
            try{
                foreach(['tema','operacion','year'] as $field){
                    $got=$d['filters'][$field]??$d[$field]??null;
                    if(isset($q[$field],$got)&&strcasecmp((string)$q[$field],(string)$got)!==0)$d=[];
                }
                if(!$d||in_array($d['estado']??'',['sin_tablas','sin_calcular'],true))throw new \UnexpectedValueException();
                $item=self::project($group,$key,$d,$month,$year);
                if(!$item)throw new \UnexpectedValueException();
                $items[$key]=$item;
                if(str_starts_with($key,'resultados')){
                    if(empty($d['portales']))$pending[]=$key;
                    foreach($d['portales']??[] as $portal)if(($portal['carga']['estado']??'')!=='completo')$pending[]=$key;
                }
                if($group==='objetivos'&&(!$d['metas']||array_filter($item,static fn($v)=>$v[2]===null)))$pending[]='Metas sin valor aprobado';
            }catch(\Throwable){$failed[]=$key;}
        }
        return ['items'=>$items,'failed'=>$failed,'pending'=>array_values(array_unique($pending))];
    }

    public static function project(string $group,string $key,array $d,int $month,?int $year=null):array
    {
        $take=static fn($a,$list)=>array_intersect_key((array)$a,array_flip(explode(' ',$list)));
        $rows=[];
        switch($group){
            case 'red':return MarketNetwork::summary($key,$d);
            case 'objetivos':
                foreach($d['metas']??[] as $v){
                    $entry=$v;
                    if($month){$entry=[];foreach($v['meses']??[] as $r)if((int)$r['mes']===$month)$entry=$r;}
                    $rows[]=[$v['nombre']??$v['clave'],$v['unidad']??'', $entry[$month?'aprobado':'total_aprobado']??null,$entry['estado']??'sin_meta',$v['version']??null];
                }
                return $rows?: (isset($d['metas'])?[['Sin metas aprobadas','',null,'sin_meta',null]]:[]);
            case 'origenes':
                foreach($d['origenes']??[] as $r)$rows[]=[$r['nombre']??'Por confirmar',$r['casos']??null,$r[match($key){'Arriendo'=>'entregadas','Venta'=>'vendidas',default=>'captadas'}]??null];
                if(!isset($d['total']['casos']))return [];
                $out=['total'=>$take($d['total'],'casos con_origen con_canal por_primer_contacto'),'rows'=>$rows];
                if(isset($d['referidos_verificados'])&&is_array($d['referidos_verificados'])){
                    $links=[];
                    foreach($d['referidos_verificados'] as $link){
                        if(!is_array($link)||($link['estado']??null)!=='verificado')continue;
                        $safe=$take($link,'caso aliado actor inmueble resultado');
                        foreach(['caso','aliado','actor'] as $id)if(!is_int($safe[$id]??null)||$safe[$id]<1)continue 2;
                        if($safe['actor']>18||!is_bool($safe['resultado']??null))continue;
                        if(!is_int($safe['inmueble']??null)||$safe['inmueble']<1)$safe['inmueble']=null;
                        $links[]=$safe;
                    }
                    $out['links59']=$links;
                }
                return $out;
            case 'fichas':
                foreach($d['caracteristicas']??[] as $r)$rows[]=[$r['nombre']??$r['clave'],$r['declarado']??null,$r['indicio']??null,$r['anuncio']??null,$r['sin_dato']??null];
                return isset($d['busquedas'])?['n'=>$d['busquedas'],'fichas'=>$d['busquedas_con_ficha']??null,'rows'=>$rows]:[];
            case 'seguimiento':
                return $take($d['total']??[],'busquedas con_oferta sin_oferta por_verificar cotizadas cotizadas_a_tiempo por_seguir con_seguimiento seguidas_a_tiempo cerradas');
            case 'cierres':
            case 'negocios':
                foreach($d['lineas']??[] as $r){
                    $t=$r['total']??[];if(!$t)continue;
                    $k=strtolower($r['linea']);
                    if($group==='cierres'){
                        $rec=$t['recuperacion_mercadeo']??null;
                        if(is_array($rec)&&($rec['estado']??'')==='conciliado'&&($rec['moneda']??'')==='COP'
                            && is_int($rec['negocios']??null)&&$rec['negocios']>=0
                            && is_numeric($rec['ingreso_cop']??null)&&is_finite((float)$rec['ingreso_cop'])){
                            $rows[$k]['recuperacion_mercadeo']=$take($rec,'negocios ingreso_cop');
                        }
                        foreach(['cierres','postergaciones','perdidas'] as $name)$rows[$k][$name]=$take($t[$name]??[],'total cumplen no_cumplen por_comprobar estado perdidas sin_causa_sustentada');
                    }else{
                        if(is_array($d['negocios']??null)){
                            $r['negocios']=array_filter($d['negocios'],static fn($n)=>strtolower($n['linea']??'')===$k);
                        }
                        $rows[$k]['detail']=MarketClosedDeals::project($r,$k==='venta',$month,$year);
                        $rows[$k]['total']=$take($t,'negocios observaciones mediana_m2 mediana_dias_desde_solicitud');
                        foreach(['por_barrio'=>'barrio','por_tipo'=>'tipo'] as $list=>$label)
                            foreach($r[$list]??[] as $b)$rows[$k][$list][]=[$b[$label]??'Sin dato',$b['negocios']??null,$b['observaciones']??null,($b['muestra_suficiente']??false)?($b['mediana_m2']??null):null];
                    }
                }
                return $rows;
            case 'mapa':
                foreach($d['features']??[] as $f){
                    $aliases=[];
                    foreach($f['properties']['correspondencias']??[] as $match){
                        if(!in_array($match['correspondencia']??'', ['nombre','equivalente'],true))continue;
                        $alias=$match['barrio']??null;
                        if(is_string($alias)&&trim($alias)!=='')$aliases[]=trim($alias);
                    }
                    $g=$f['geometry']??[];$paths=[];
                    foreach(($g['type']??'')==='MultiPolygon'?($g['coordinates']??[]):[$g['coordinates']??[]] as $poly){
                        foreach($poly[0]??[] as $xy)if(is_numeric($xy[0]??null)&&is_numeric($xy[1]??null))$paths[]=[round($xy[0],5),round($xy[1],5)];
                        if($paths)$rows[]=[$f['properties']['nombre']??'Barrio',$paths,array_values(array_unique($aliases))];
                        $paths=[];
                    }
                }
                return $rows?['n'=>$d['resumen']['poligonos']??null,'source'=>$d['fuente']['atribucion']??$d['fuente']['nombre']??'Cartagena','rows'=>$rows]:[];
            case 'promocion':
                return $take($d['total']??[],'vencimientos a_tiempo tarde sin_renovar arrendado_o_vendido retirado')+$take($d['avisos']??[],'mensajes respondieron renovados retirados');
            case 'fachadas':
                return FacadeControl::summary($d['data']??[]);
            case 'cobertura':
                return isset($d['inmuebles'])?['fichas'=>count($d['inmuebles']),'promocion'=>count(array_filter(array_column($d['inmuebles'],'promocion')))]:[];
            default:
                return ['generado'=>$d['generado']??null];
        }
    }
}
