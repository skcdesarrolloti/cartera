<?php
declare(strict_types=1);
namespace App\Services;

final class MarketClosedDeals
{
    /** Solo medidas y dimensiones de análisis. Las claves de los contratos nunca salen del proceso. */
    public static function project(array $line, bool $sale, int $month, ?int $year): array
    {
        $positive=static fn($v)=>is_numeric($v)&&$v>0?(float)$v:null;
        $days=static fn($v)=>is_numeric($v)&&$v>=0?(int)$v:null;
        $label=static fn($v)=>trim((string)$v)?:'Sin dato';
        $seen=[];$rows=[];$missing=0;$unconfirmed=0;
        foreach($line['negocios']??[] as $deal){
            $id=trim((string)($deal['id_negocio']??''));
            $date=substr((string)($deal['fecha_ejecucion']??''),0,10);
            $mo=(int)substr($date,5,2);
            if(!$id||!checkdate($mo,(int)substr($date,8,2),(int)substr($date,0,4))||
                ($year&&(int)substr($date,0,4)!==$year)||($month&&$mo!==$month)||
                strtolower($deal['linea']??$line['linea'])!==($sale?'venta':'arriendo')){
                $missing++;continue;
            }
            if(isset($seen[$id]))continue;
            $seen[$id]=true;
            if($sale&&(($deal['intermediacion']??'')!=='propia'||!in_array($deal['confirmada']??null,[true,1,'1'],true))){
                $unconfirmed++;continue;
            }
            $area=$positive($deal['area_m2']??null);
            $value=$positive($deal[$sale?'precio_venta':'canon_mensual']??null);
            $rate=$area&&$value?$positive($deal['valor_m2']??null):null;
            $rows[]=[$label($deal['barrio']??''),$label($deal['tipo']??''),$label($deal['estrato']??''),
                $value,$area,$days($deal['dias_desde_publicacion']??null),$mo,$label($deal['destinacion']??''),
                InventoryStrategy::furnishing($deal['amoblado']??null),$rate,$days($deal['dias_desde_solicitud']??null)];
        }
        $total=$line['total']['negocios']??null;
        return ['received'=>count($line['negocios']??[]),'rows'=>$rows,'complete'=>is_numeric($total)&&count($seen)===(int)$total&&!$missing,
            'unconfirmed'=>$unconfirmed,'missing'=>$missing,
            'reconciliation'=>array_intersect_key($line['conciliacion']??[],array_flip(['propias_confirmadas','propias_por_confirmar','externas','pendientes','anuladas','no_vendidas']))];
    }
}
