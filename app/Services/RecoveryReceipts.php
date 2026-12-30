<?php
declare(strict_types=1);
namespace App\Services;

/**
 * 1.6 / 2.3B · Cobros de los negocios que Mercadeo recuperó, para entregarlos a Reportes (reportes/negocios/recaudos/registrar).
 * Reportes dice qué negocios son; aquí solo se arma y revisa lo cobrado. Nunca se calcula con el canon, el precio ni un presupuesto.
 */
final class RecoveryReceipts
{
    public const HEADER=['id_movimiento','linea_concepto','id_negocio','tipo','fecha','ingreso_propio_cop','impuestos_cop','terceros_cop','ajusta','motivo'];
    public const CONCEPTS=['arriendo'=>'honorarios_administracion','venta'=>'comision_venta'];
    public const TYPES=['cobro','devolucion','anulacion'];
    public const MAX=2000;

    private static function day(string $v):?string
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);
        return $d&&$d->format('Y-m-d')===$v?$v:null;
    }

    private static function money(string $v,int $line,string $field):int|float
    {
        // Pesos sin separador de miles; coma o punto solo para centavos.
        if(!preg_match('/^-?\d{1,13}([.,]\d{1,2})?$/',$v))throw new \InvalidArgumentException("Fila $line: $field debe ser un valor en pesos sin separador de miles; 0 si no hay.");
        $n=(float)str_replace(',','.',$v);
        return floor($n)===$n?(int)$n:$n;
    }

    /** Los negocios de la línea que ya existían al final del período. Reportes los devuelve en reportes/negocios/recaudos. */
    public static function deals(array $report,string $line,string $to):array
    {
        $out=[];
        foreach($report['lineas']??[] as $l){
            if(($l['linea']??'')!==$line)continue;
            foreach($l['negocios']??[] as $n)if(substr((string)($n['fecha_negocio']??''),0,10)<=$to)$out[$n['id_negocio']]=$n;
        }
        return $out;
    }

    /**
     * Arma el envío y lo revisa con las mismas reglas de Reportes. $csv vacío solo con $none: se concilió y no hubo cobros.
     * @return array{payload:array,summary:array}
     */
    public static function build(string $line,string $from,string $to,string $csv,bool $none,array $deals,string $today):array
    {
        if(!isset(self::CONCEPTS[$line]))throw new \InvalidArgumentException('Elija arriendo o venta.');
        if(self::day($from)===null||self::day($to)===null||$from>$to)throw new \InvalidArgumentException('Revise las fechas del período.');
        if($to>$today)throw new \InvalidArgumentException('No se puede conciliar un día que no ha llegado.');
        $moves=$seen=[];$total=0;
        if(trim($csv)===''){
            if(!$none)throw new \InvalidArgumentException('Adjunte los cobros o marque que se concilió y no hubo.');
        }else{
            if($none)throw new \InvalidArgumentException('Marcó que no hubo cobros, pero adjuntó un archivo.');
            $csv=preg_replace('/^\xEF\xBB\xBF/','',$csv);
            if(!mb_check_encoding($csv,'UTF-8'))throw new \InvalidArgumentException('El archivo debe estar en UTF-8.');
            $s=fopen('php://temp','r+');fwrite($s,$csv);rewind($s);
            if(array_map('trim',array_map('strval',fgetcsv($s,null,';','"','')?:[]))!==self::HEADER)throw new \InvalidArgumentException('Encabezado esperado: '.implode(';',self::HEADER));
            $n=1;
            while(($f=fgetcsv($s,null,';','"',''))!==false){
                $n++;if($f===[null])continue;
                if(count($f)!==count(self::HEADER))throw new \InvalidArgumentException("Fila $n: columnas incompletas.");
                $f=array_combine(self::HEADER,array_map(static fn($v)=>trim((string)$v),$f));
                $f['linea_concepto']=$f['linea_concepto']!==''?$f['linea_concepto']:'1';
                if(!preg_match('/^[A-Za-z0-9:_.\-]{1,80}$/',$f['id_movimiento'])||!preg_match('/^[A-Za-z0-9:_.\-]{1,40}$/',$f['linea_concepto']))throw new \InvalidArgumentException("Fila $n: falta el identificador del movimiento.");
                $key=$f['id_movimiento'].'|'.$f['linea_concepto'];
                if(isset($seen[$key]))throw new \InvalidArgumentException("Fila $n: el movimiento {$f['id_movimiento']} está repetido.");
                $seen[$key]=true;
                if(!isset($deals[$f['id_negocio']]))throw new \InvalidArgumentException("Fila $n: {$f['id_negocio']} no está entre los negocios recuperados.");
                if(!in_array($f['tipo'],self::TYPES,true))throw new \InvalidArgumentException("Fila $n: tipo debe ser cobro, devolucion o anulacion.");
                $d=\DateTimeImmutable::createFromFormat('!Y-m-d H:i',$f['fecha'],new \DateTimeZone('America/Bogota'));
                if(!$d||$d->format('Y-m-d H:i')!==$f['fecha'])throw new \InvalidArgumentException("Fila $n: la fecha va como AAAA-MM-DD HH:MM.");
                if($d->format('Y-m-d')<$from||$d->format('Y-m-d')>$to)throw new \InvalidArgumentException("Fila $n: la fecha está fuera del período.");
                $own=self::money($f['ingreso_propio_cop'],$n,'ingreso_propio_cop');
                if($f['tipo']==='cobro'?$own<=0:$own>=0)throw new \InvalidArgumentException("Fila $n: un cobro es positivo; una devolución o anulación, negativa.");
                if($f['tipo']!=='cobro'&&($f['ajusta']===''||$f['motivo']===''))throw new \InvalidArgumentException("Fila $n: un ajuste lleva el cobro que corrige y el motivo.");
                $total+=$own;
                $moves[]=['id_movimiento'=>$f['id_movimiento'],'linea_concepto'=>$f['linea_concepto'],'id_negocio'=>$f['id_negocio'],'concepto'=>self::CONCEPTS[$line],'tipo'=>$f['tipo'],
                    'fecha'=>$d->format('c'),'ingreso_propio_cop'=>$own,'impuestos_cop'=>self::money($f['impuestos_cop'],$n,'impuestos_cop'),'terceros_cop'=>self::money($f['terceros_cop'],$n,'terceros_cop'),
                    'ajusta'=>$f['ajusta'],'motivo'=>mb_substr($f['motivo'],0,250)];
            }
            if(!$moves)throw new \InvalidArgumentException('El archivo no trae movimientos.');
            if(count($moves)>self::MAX)throw new \InvalidArgumentException('Máximo '.self::MAX.' movimientos por envío.');
        }
        $ids=array_map('strval',array_keys($deals));sort($ids);
        $body=['linea'=>$line,'desde'=>$from,'hasta'=>$to,'negocios'=>$ids,'movimientos'=>$moves];
        // El mismo contenido da el mismo identificador: reenviar no duplica.
        $hash=hash('sha256',json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION));
        $by=[];foreach($moves as $m)$by[$m['id_negocio']]=($by[$m['id_negocio']]??0)+$m['ingreso_propio_cop'];
        return ['payload'=>['id_corte'=>"cartera:$line:$from:$to:".substr($hash,0,16)]+$body,
            'summary'=>['hash'=>$hash,'deals'=>count($ids),'moves'=>count($moves),'own'=>round($total,2),'byDeal'=>$by,'without'=>array_values(array_diff($ids,array_keys($by)))]];
    }
}
