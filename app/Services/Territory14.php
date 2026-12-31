<?php
declare(strict_types=1);
namespace App\Services;

final class Territory14
{
    public const REFERRAL_SCENARIO=50;
    public static function read(int $year,int $month=0):array
    {
        $today=(new \DateTimeImmutable('today',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
        if($month<0||$month>12||($month&&$month>StrategicObjectivesService::closedMonth($year)))return [];
        $end=$month?date('Y-m-t',strtotime(sprintf('%04d-%02d-01',$year,$month))):min($today,"$year-12-31");
        if($end<"$year-01-01")return [];
        $query=MarketRefresh::queries('origenes',$year,0,$end,false);
        $raw=AdvisorReview::readSeries(['stock'=>['route'=>'reportes/oferta/cobertura','desde'=>"$year-01-01",'fecha_corte'=>$end,'incluir_inmuebles'=>1]]);
        if($month&&substr((string)($raw['stock']['corte']['fecha']??''),0,10)!==$end)return [];
        $units=$raw['stock']['inmuebles']??[];
        if(!$units)return [];
        if($month)return ['end'=>$end]+self::group($units,null);
        $links=$club=null;
        try{
            $data=AdvisorReview::readSeries(['Captacion'=>$query['Captacion'],'club'=>MarketRefresh::queries('red',$year,0,$end,false)['club']]);
            $club=MarketNetwork::summary('club',$data['club']??[])['barrios']??null;
            $report=MarketRefresh::project('origenes','Captacion',$data['Captacion']??[],0,$year);
            $links=$report['links59']??null;
        }catch(\Throwable){}
        return ['end'=>$end,'club'=>$club]+self::group($units,$links);
    }

    public static function group(array $units,?array $links):array
    {
        $stock=$codes=$linked=$area=[];
        foreach($units as $u)if(!empty($u['ref']))$stock[$u['ref']]=$u;
        $counts=['arriendo'=>[],'venta'=>[],'total'=>[]];
        $list=[];
        foreach($stock as $id=>$u){
            $code=$u['codigo_inmueble']??$u['promocion']['codigo']??null;
            if($code)$codes[$code][]=$id;
        }
        foreach($links??[] as $x){
            $ids=$codes[$x['inmueble']]??[];
            if($x['resultado']&&count($ids)===1)$linked[$ids[0]]=true;
        }
        foreach($stock as $id=>$u){
            $z=trim($u['barrio']??'')?:'Sin barrio';
            $area[$z]??=['files'=>0,'contracts'=>0,'contractFields'=>0];
            $area[$z]['files']++;
            if(array_key_exists('contrato_al_corte',$u))$area[$z]['contractFields']++;
            if(!empty($u['contrato_al_corte']))$area[$z]['contracts']++;
            $lines=[];
            foreach(['arriendo','venta'] as $op){
                if(!in_array($u['modalidad']??'',[$op,'mixta'],true))continue;
                $available=($u['situacion_al_corte']??'')==='disponible'&&($op==='venta'||empty($u['contrato_al_corte']));
                if(!$available&&!isset($linked[$id]))continue;
                $counts[$op][$z]??=[0,0];
                if($available){$counts[$op][$z][0]++;$lines[]=$op;}
                if(isset($linked[$id]))$counts[$op][$z][1]++;
            }
            if($lines){
                $counts['total'][$z]??=[0,0];
                $counts['total'][$z][0]++;
                $list[]=[$z,$lines,$u['codigo_inmueble']??$u['promocion']['codigo']??null,
                    $u['tipo']??'Sin tipo',$u['area_m2']??null,$u['canon']??null,$u['precio_venta']??null,$u['estrato']??null];
            }
        }
        return ['list14'=>$list,'counts'=>$counts,'matched'=>count($linked),'area'=>$area];
    }
}
