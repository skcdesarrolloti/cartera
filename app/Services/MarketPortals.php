<?php
declare(strict_types=1);
namespace App\Services;

final class MarketPortals
{
    public const TABS=[
        'origen'=>'Primer contacto','evaluacion'=>'Evaluación de portales','cupos'=>'Contratos y cupos','resultados'=>'Resultados y costos',
        'lectura'=>'Lectura diaria','conciliacion'=>'Inventario por línea','anuncios'=>'Anuncios y errores',
        'campanas'=>'Campañas y atribución','fachadas'=>'Avisos en fachada y rutas operativas','red'=>'Red de relaciones y oportunidades comerciales','pendientes'=>'Pendientes',
    ];

    public static function canInspect(array $auth):bool
    {
        return SalesReview::portalAccess($auth) || (
            (int)($auth['id_empleado']??0)>0 &&
            in_array(mb_strtolower(trim($auth['cargo']??'')),['gerencia','gerencia general','gerente general'],true)
        );
    }

    public static function allowed(string $tab,bool $diagnose):bool
    {
        return isset(self::TABS[$tab])&&($diagnose||in_array($tab,['evaluacion','origen','cupos','resultados','campanas','fachadas','red','pendientes'],true));
    }

    public static function query(string $tab,int $year,int $month,bool $sales,int $cursor,bool $errors,string $today):array
    {
        if(!isset(self::TABS[$tab])||in_array($tab,['evaluacion','pendientes','fachadas','red'],true))return [];
        $route='reportes/portales/'.($tab==='campanas'?'origen':$tab);
        $query=['route'=>$route,'rol'=>'gerencia'];
        if(in_array($tab,['origen','resultados','campanas'],true)){
            $query['desde']=sprintf('%04d-%02d',$year,$month?:1);
            $query['hasta']=min(sprintf('%04d-%02d',$year,$month?:12),substr($today,0,7));
            if($query['desde']>$query['hasta'])return [];
            $query['tema']=$sales?'Venta':'Arriendo';
        }
        if($tab==='anuncios'){
            $query+=['operacion'=>$sales?'venta':'arriendo','limit'=>100,'cursor'=>$cursor,'incluir_codigo'=>1];
            if($errors)$query['estado']='error';
        }
        return $query;
    }

    public static function load(string $tab,int $year,int $month,bool $sales,int $cursor,bool $errors):array
    {
        $today=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d');
        if(in_array($tab,['red','evaluacion'],true))return [];
        if($tab==='fachadas')return FacadeReport::load($year,$month,$sales,$today);
        $query=self::query($tab,$year,$month,$sales,$cursor,$errors,$today);
        if(!$query)return ['message'=>'Período futuro. Los resultados se habilitarán cuando comience.'];
        try{
            $data=AdvisorReview::readSeries(['portal'=>$query])['portal']??[];
            return self::report($query,$data);
        }catch(\Throwable){
            return ['message'=>'Consulta pendiente. Reintenta con Actualizar.'];
        }
    }

    public static function report(array $query,array $data):array
    {
        if(!$data||in_array($data['estado']??'',['sin_tablas','sin_calcular'],true))
            return ['message'=>'Sin información disponible en Reportes. Revisa la conexión o el cálculo y pulsa Actualizar.'];
        foreach(['desde','hasta','tema','operacion'] as $key){
            if(isset($query[$key],$data['filters'][$key])&&strcasecmp($query[$key],(string)$data['filters'][$key])!==0)
                return ['message'=>'Los filtros devueltos no coinciden con la consulta. Datos pendientes de verificación.'];
        }
        return ['data'=>$data,'query'=>$query];
    }

    public static function ads(array $items,string $line):array
    {
        $rows=[];$unknown=0;
        foreach($items as $item){
            $ops=array_column($item['operaciones']??[],'operacion');
            if(!array_intersect($ops,['arriendo','venta'])){$unknown++;continue;}
            if(in_array($line,$ops,true))$rows[]=$item;
        }
        return [$rows,$unknown];
    }
}
