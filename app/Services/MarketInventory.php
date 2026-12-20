<?php
declare(strict_types=1);
namespace App\Services;

final class MarketInventory
{
    public const PACKAGES=[
        'finca_raiz_silver'=>'Finca Raíz · Silver','finca_raiz_gold'=>'Finca Raíz · Gold',
        'finca_raiz_black'=>'Finca Raíz · Black','ciencuadras_ascendidos'=>'Ciencuadras · Ascendidos',
        'ciencuadras_destacados'=>'Ciencuadras · Destacados','proppit_promocionados'=>'Proppit · Promocionados',
        'mercado_libre_destacados'=>'Mercado Libre · Destacados'
    ];

    public static function inventory(array $source):array
    {
        $units=$issues=$seen=$interest=[];
        $modes=['arriendo'=>0,'mixta'=>0,'venta'=>0];
        $occupied=$duplicates=$uncertain=0;
        foreach($source['inmuebles']??[] as $r){
            $ref=$r['ref']??'';
            $mode=$r['modalidad']??'';
            if(!$ref||!isset($modes[$mode]))return [];
            $leased=!empty($r['contrato_al_corte']);
            $status=$r['situacion_al_corte'];
            $label=$r['barrio'].' · '.$r['tipo'].' · '.$mode;
            $signature=[$status,$mode,$leased,$r['tipo'],$r['barrio']];
            if(isset($seen[$ref])){
                if($seen[$ref]!==$signature)return [];
                if($status==='disponible'){$duplicates++;$issues[]=['Referencia repetida',$label,$ref];}
                continue;
            }
            $seen[$ref]=$signature;
            $hits=$r['consultas']['tareas']??null;
            if($hits>0&&$mode!=='mixta'){
                $key=$mode.'|'.DistrictCoverage::key($r['barrio']).'|'.$r['tipo'];
                $interest[$key]??=[$mode,$r['barrio'],$r['tipo'],0,0];
                $interest[$key][3]+=(int)$hits;
                $interest[$key][4]++;
            }
            if($status==='incierto'){
                $uncertain++;
                if(DistrictCoverage::key($r['estado_actual']??'')==='publico')$issues[]=['Fecha incierta',$label,$ref];
            }
            if($status!=='disponible')continue;
            if($leased&&$mode==='arriendo'){$issues[]=['Verificar contrato vigente',$label,$ref];continue;}
            if($leased&&$mode==='mixta'){$occupied++;$issues[]=['Mixto ocupado · solo venta',$label,$ref];}
            $modes[$mode]++;
            $units[]=['ref'=>$ref,'zone'=>$r['barrio']?:'Sin barrio','type'=>$r['tipo']?:'Sin tipo','mode'=>$mode,
                'rent'=>$mode!=='venta'&&!$leased,'sale'=>$mode!=='arriendo','canon'=>$r['canon']??null,
                'price'=>$r['precio_venta']??null,'area'=>$r['area_m2']??null,'queries'=>$r['consultas']['tareas']??null,
                'days'=>empty($r['dias_publicado']['incierto'])?($r['dias_publicado']['dias']??null):null,
                'route'=>$r['ruta']??null,'stratum'=>$r['estrato']??null];
        }
        if(!$seen)return [];
        $date=substr($source['corte']['fecha']??'',0,10);
        return compact('date','units','modes','occupied','duplicates','uncertain','issues','interest');
    }

    public static function signals(array $stock,array $current):array
    {
        $available=[];
        foreach($current['units']??[] as $r){
            foreach(['arriendo'=>'rent','venta'=>'sale'] as $mode=>$flag){
                if(!$r[$flag])continue;
                $key=$mode.'|'.DistrictCoverage::key($r['zone']).'|'.$r['type'];
                $available[$key][]=$r[$flag==='rent'?'canon':'price'];
            }
        }
        $signals=[];
        foreach($stock['interest']??[] as $key=>$signal){
            $prices=array_filter($available[$key]??[],static fn($price)=>$price>0);
            $qty=$current?count($available[$key]??[]):null;
            $signals[]=[...$signal,$qty,$prices?min($prices):null,$prices?max($prices):null];
        }
        usort($signals,static fn($a,$b)=>$b[3]<=>$a[3]?:$a[5]<=>$b[5]);
        return $signals;
    }

    public static function load(int $year,int $month,int $cut,array $sales,?array $profiles,array $supply):array
    {
        $now=new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota'));
        $queries=['staff'=>['route'=>'funcionarios/list'],
            'current'=>['route'=>'reportes/oferta/cobertura','desde'=>$now->format('Y-m-01'),'fecha_corte'=>$now->format('Y-m-d'),'incluir_inmuebles'=>1]];
        foreach(['arriendo'=>'Arriendo','mixta'=>'Arriendo/Venta','venta'=>'Venta'] as $k=>$category)
            $queries[$k]=['route'=>'reportes/oferta','year'=>(int)$now->format('Y'),'categoria'=>$category];
        $data=AdvisorReview::readSeries($queries);
        $current=self::inventory($data['current']??[]);
        $stock=$supply['inventory']??[];
        $quotas=$strata=$counts=$agents=$byMonth=$needs=$media=[];
        foreach($data['staff']['funcionarios']??[] as $person){
            foreach(self::PACKAGES as $key=>$title){
                if(!is_numeric($person[$key]??null))continue;
                $qty=(int)$person[$key];
                $quotas[$key]=($quotas[$key]??0)+$qty;
                if($qty)$agents[$key][]=$person['nombre'].' ('.$qty.')';
            }
        }
        foreach(['arriendo','mixta','venta'] as $k){
            $rows=$data[$k]['por_tipo_negocio_historico']??[];
            if(count($rows)!==1)continue;
            $counts[$k]=(int)$rows[0]['total'];
            $groups=$data[$k]['por_estrato_historico']??[];
            if(array_sum(array_column($groups,'total'))!==$counts[$k])continue;
            foreach($groups as $g)$strata[$g['categoria']][$k]=(int)$g['total'];
        }
        ksort($strata);
        if(($sales['filters']['tema']??'')==='Venta'){
            foreach($sales['serie_mensual']??[] as $r)$byMonth[(int)$r['month']]['sales']=(int)$r['total'];
            foreach($sales['por_medio']??[] as $r)$media[$r['categoria']]=(int)$r['total'];
        }
        foreach($profiles??[] as $r){
            $date=is_numeric($r['date'])?gmdate('Y-m-d',(int)$r['date']-18000):substr((string)$r['date'],0,10);
            $m=(int)substr($date,5,2);
            if(!$m||$m>$cut||($month&&$month!==$m))continue;
            $byMonth[$m]['rent']=($byMonth[$m]['rent']??0)+1;
            $type=trim($r['type']??'');
            $zones=array_unique(array_filter(array_map(DistrictCoverage::key(...),$r['asked']??[])));
            if(!$type||!$zones)continue;
            sort($zones);
            $flags=array_map(static fn($zone)=>DistrictCoverage::compareDay($supply,$zone,$type,$date),$zones);
            $state=in_array('listed',$flags,true)?'listed':(in_array('unknown',$flags,true)?'unknown':'gap');
            $byMonth[$m][$state]=($byMonth[$m][$state]??0)+1;
            $limit=$r['rangeMax']??$r['limit']??null;
            $key=implode(' / ',$zones).' · '.$type.' · '.($limit?'hasta $ '.number_format($limit,0,',','.'):'sin tope').' · '.$state;
            if(!isset($needs[$key])){
                $matches=$unknown=0;
                foreach($current['units']??[] as $unit){
                    if(!$unit['rent']||!in_array(DistrictCoverage::key($unit['zone']),$zones,true)||DistrictCoverage::key($type)!==DistrictCoverage::key($unit['type']))continue;
                    if(!$limit||!($unit['canon']>0)){$unknown++;continue;}
                    if($unit['canon']<=$limit)$matches++;
                }
                $needs[$key]=[implode(' / ',$zones),$type,$limit,$state,0,$limit&&$current?$matches:null,$unknown];
            }
            $needs[$key][4]++;
        }
        usort($needs,static fn($a,$b)=>[$b[3]==='gap',$b[4]]<=>[$a[3]==='gap',$a[4]]);
        ksort($byMonth);
        $signals=self::signals($stock,$current);
        return compact('signals','current','stock','quotas','agents','counts','strata','byMonth','needs','media');
    }
}
