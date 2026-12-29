<?php
declare(strict_types=1);
namespace App\Services;

final class FieldReview331
{
    public const MODES=['Arriendo','Venta','Arriendo/Venta'];

    public static function read(int $year,int $month,int $cut,bool $manager,bool $facade):array
    {
        $queries=$facade?['signs'=>['route'=>'reportes/avisos-en-fachada/listar','action'=>'listar']]:[];
        foreach([$year-1,$year] as $y){
            $range=['year'=>$y,'month_from'=>$month?:1,'month_to'=>$month?:$cut];
            if(!$facade){
                $queries["club$y"]=['route'=>'reportes/club-pph']+$range;
                foreach(MarketOrigins::queries($y,$month,$cut) as $k=>$q){
                    if(str_starts_with($k,'new_'))$queries[$y.$k]=$q;
                }
            }elseif($manager){
                $end=new \DateTimeImmutable(sprintf('%d-%02d-01',$y,$range['month_to']));
                $queries["out$y"]=['route'=>'reportes/avisos-en-fachada/rendimiento','rol'=>'gerencia',
                    'desde'=>sprintf('%d-%02d-01',$y,$range['month_from']),'hasta'=>$end->format('Y-m-t')];
            }
        }
        $data=AdvisorReview::readSeries($queries);
        $history=[];
        if(!$facade)foreach([$year-1,$year] as $y){
            $source=[];
            foreach(['rent','sale','mixed'] as $m)$source['new_'.$m]=$data[$y.'new_'.$m]??[];
            $groups=MarketOrigins::build($source,$month,$cut);
            $club=$data["club$y"]??[];
            $totals=$club['totales']??[];
            $history[$y]=['altas'=>$totals['total']??null,'refieren'=>$totals['refieren']??null,
                'tarjeta'=>$totals['con_tarjeta']??null,'total'=>$club['captaciones_pph']['total']??null];
            foreach($groups as $g)$history[$y][$g['label']]=$g['items']['Club PPH'][0]??0;
        }
        $club=$data["club$year"]??[];
        $pad=$club['padron']??[];
        $quality=$club['calidad']??[];
        $ads=self::ads($data['signs']['data']??[]);
        $out=[];
        if($facade&&$manager)foreach([$year-1,$year] as $y)$out[$y]=$data["out$y"]??[];
        return compact('history','pad','quality','ads','out');
    }

    public static function ads(array $rows):array
    {
        $summary=FacadeControl::summary($rows);
        if(!$summary||count($rows)!==$summary['total'])return [];
        $counts=$routes=$late=[];
        foreach(['Empresa',...self::MODES,'Por clasificar'] as $mode)$counts[$mode]=[0,0,0,0,0];
        foreach($rows as $r){
            $mode=in_array($r['tipo_negocio']??'',self::MODES,true)?$r['tipo_negocio']:'Por clasificar';
            $new=filter_var($r['es_nuevo'],FILTER_VALIDATE_BOOLEAN);
            $touch=filter_var($r['es_retoque'],FILTER_VALIDATE_BOOLEAN);
            if($new===$touch)return [];
            $state=mb_strtolower(trim($r['estado']));
            $over=$new&&in_array($state,['atrasado','atrasada'],true);
            $due=$touch&&in_array($state,['vencido','vencida'],true);
            $route=trim((string)$r['ruta'])?:'Sin ruta';
            $routes[$route]??=[0,0,0];
            $routes[$route][0]+=(int)$touch;
            $routes[$route][1]+=(int)$due;
            $routes[$route][2]+=(int)$over;
            foreach(['Empresa',$mode] as $key){
                $counts[$key][0]+=(int)$new;
                $counts[$key][1]+=(int)$over;
                $counts[$key][2]+=(int)$touch;
                $counts[$key][3]+=(int)$due;
                $counts[$key][4]+=(int)($touch&&$state==='alerta');
            }
            if($over)$late[]=[$r['codigo'],$mode,$r['barrio']??'—',$route,$r['dias']??null,$r['max']??null];
        }
        uasort($routes,static fn($a,$b)=>($b[1]+$b[2])<=>($a[1]+$a[2]));
        usort($late,static fn($a,$b)=>$b[4]<=>$a[4]);
        return compact('counts','routes','late')+['total'=>$summary['total'],'assigned'=>$summary['assigned'],
            'conflicts'=>$summary['conflicts'],'missing'=>$summary['Barrio sin ruta en catálogo']??0];
    }
}
