<?php
declare(strict_types=1);
namespace App\Services;

/**
 * 4.4 · Cierre mensual de las 16 inmobiliarias: lee el CSV, arma los 32 controles (firma y operación) y dice cuáles se pueden
 * comparar con el mes anterior. No descarga nada: los archivos los entrega Mercadeo. No publica: eso lo aprueba otra persona.
 */
final class CompetitionClose
{
    public const HEADER=['firma','operacion','codigo','barrio','tipo','url','precio','area'];
    public const EXTRAS=['hab','bath','park','level','floor','lot','year','admin','lat','lng','state','use','furnished','basis'];
    public const CONTROL=['firma','operacion','fecha','esperados','paginas','paginas_total','alcance','evidencia','motivo'];
    public const SCOPES=['completo'=>'Catálogo completo','muestra'=>'Muestra','sin_acceso'=>'Sin acceso','sin_entrega'=>'Sin entrega'];
    public const MAX=60000;
    /** El identificador es la posición y no cambia. Una firma nueva va al final. Ruta: A catálogo, B muestra indexada, C por comprobar. */
    public const SOURCES=[
        ['Asesorar','asesorarinmobiliaria.com','A'],['Grupo Arenas','arenasinmobiliaria.co','A'],['Inmobiliaria Cartagena Ltda.','fincaraiz.com.co','B'],
        ['Segrera Mutis','segreramutis.co','A'],['Vélez Palomino','velezpalomino.com','A'],['Araújo & Segovia','araujoysegovia.com','A'],
        ['B&G Inmobiliarios','byginmobiliarios.com','A'],['Saher','inmobiliariasaher.com','B'],['Brisas del Mar','brisasdelmar.inmo.co','A'],
        ['Ortega Ortega y Asociados','ortegayasociados.inmo.co','A'],['Habitar Caribe','habitarcaribe.com','A'],['Inmobiliaria Viviendas','fincaraiz.com.co','B'],
        ['Cartagena Inmuebles SAS','cartagenainmuebles.com.co','C'],['Bustamante','ibustamante.com','C'],['OG Realty Partners','ogpropiedades.inmo.co','A'],
        ['Díaz Castro','metrocuadrado.com','B']
    ];
    public const OPERATIONS=['Arriendo','Venta'];

    private static function table(string $csv,array $header,array $extras=[]):array
    {
        $csv=preg_replace('/^\xEF\xBB\xBF/','',$csv);
        if(!mb_check_encoding($csv,'UTF-8'))throw new \InvalidArgumentException('El archivo debe estar en UTF-8.');
        $stream=fopen('php://temp','r+');fwrite($stream,$csv);rewind($stream);
        $head=fgetcsv($stream,null,';','"','')?:[];
        $head=array_map(static fn($v)=>trim((string)$v),$head);
        $more=array_slice($head,count($header));
        if(array_slice($head,0,count($header))!==$header||count(array_unique($more))!==count($more)||array_diff($more,$extras))
            throw new \InvalidArgumentException('Encabezado esperado: '.implode(';',$header));
        $out=[];$line=1;
        while(($f=fgetcsv($stream,null,';','"',''))!==false){
            $line++;
            if($f===[null])continue;
            if(count($out)>=self::MAX)throw new \InvalidArgumentException('El archivo pasa de '.self::MAX.' filas.');
            $out[$line]=count($f)===count($head)?array_combine($head,array_map(static fn($v)=>trim((string)$v),$f)):null;
        }
        fclose($stream);
        return $out;
    }

    private static function positive(string $v):float|int|null
    {
        if($v==='')return null;
        $v=str_replace(',','.',$v);
        if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<=0)throw new \InvalidArgumentException('número inválido');
        $n=(float)$v;
        return floor($n)===$n?(int)$n:$n;
    }

    private static function domain(string $url):string
    {
        return preg_replace('/^www\./','',mb_strtolower((string)parse_url($url,PHP_URL_HOST)));
    }

    /** @return array{rows:array,tally:array} filas válidas (mismo formato de app/Data/competencia) y conteo por «firma|operación» */
    public static function parse(string $csv):array
    {
        $firms=array_flip(array_column(self::SOURCES,0));
        $rows=$seen=$tally=[];
        foreach(self::table($csv,self::HEADER,self::EXTRAS) as $line=>$f){
            if($f===null)throw new \InvalidArgumentException("Columnas incompletas en la fila $line.");
            if(!isset($firms[$f['firma']])||!in_array($f['operacion'],self::OPERATIONS,true))throw new \InvalidArgumentException("Firma u operación desconocida en la fila $line.");
            $k=$firms[$f['firma']].'|'.$f['operacion'];
            $tally[$k]??=['received'=>0,'valid'=>0,'rejected'=>[],'duplicates'=>0,'conflicts'=>[]];
            $tally[$k]['received']++;
            try{
                if($f['codigo']===''||$f['tipo']===''||parse_url($f['url'],PHP_URL_SCHEME)!=='https'||self::domain($f['url'])==='')throw new \InvalidArgumentException('falta código, tipo o URL HTTPS');
                $meta=[];
                foreach(self::EXTRAS as $x){
                    if(($f[$x]??'')==='')continue;
                    $meta[$x]=in_array($x,['state','use','furnished','basis'],true)?$f[$x]:(in_array($x,['lat','lng'],true)?(float)str_replace(',','.',$f[$x]):self::positive($f[$x]));
                }
                if((isset($meta['lat'])||isset($meta['lng']))&&!(($meta['lat']??0)>10&&$meta['lat']<10.9&&($meta['lng']??0)>-75.9&&$meta['lng']<-75))throw new \InvalidArgumentException('coordenadas fuera de Cartagena');
                $row=[$firms[$f['firma']],$f['operacion'],$f['codigo'],$f['barrio']?:'Sin Precisar',$f['tipo'],$f['url'],self::positive($f['precio']),self::positive($f['area'])];
            }catch(\InvalidArgumentException $e){
                $tally[$k]['rejected'][]=[$line,$e->getMessage()];continue;
            }
            $id=$k.'|'.mb_strtolower($f['codigo']);
            if(isset($seen[$id])){
                // La misma ficha dos veces es un duplicado. Otra URL con el mismo código hay que conciliarla.
                if($seen[$id]===$f['url'])$tally[$k]['duplicates']++;else $tally[$k]['conflicts'][]=$f['codigo'];
                continue;
            }
            $seen[$id]=$f['url'];
            $tally[$k]['valid']++;
            $rows[]=$meta?[...$row,$meta]:$row;
        }
        if(!$rows)throw new \InvalidArgumentException('El archivo no trae anuncios válidos.');
        return ['rows'=>$rows,'tally'=>$tally];
    }

    /** Datos de la consulta por firma y operación, aparte del CSV de anuncios. */
    public static function sources(string $csv):array
    {
        $firms=array_flip(array_column(self::SOURCES,0));$out=[];
        foreach(self::table($csv,self::CONTROL) as $line=>$f){
            if($f===null||!isset($firms[$f['firma']])||!in_array($f['operacion'],self::OPERATIONS,true)||!isset(self::SCOPES[$f['alcance']]))throw new \InvalidArgumentException("Control: revise la fila $line.");
            $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$f['fecha']);
            if($f['fecha']!==''&&(!$d||$d->format('Y-m-d')!==$f['fecha']))throw new \InvalidArgumentException("Control: fecha inválida en la fila $line.");
            $k=$firms[$f['firma']].'|'.$f['operacion'];
            if(isset($out[$k]))throw new \InvalidArgumentException("Control: firma y operación repetidas en la fila $line.");
            foreach(['esperados','paginas','paginas_total'] as $n)if($f[$n]!==''&&!ctype_digit($f[$n]))throw new \InvalidArgumentException("Control: $n debe ser un entero en la fila $line.");
            $int=static fn(string $v):?int=>$v===''?null:(int)$v;
            $out[$k]=['date'=>$f['fecha']?:null,'expected'=>$int($f['esperados']),'pages'=>$int($f['paginas']),'pagesTotal'=>$int($f['paginas_total']),
                'scope'=>$f['alcance'],'evidence'=>mb_substr($f['evidencia'],0,500),'note'=>mb_substr($f['motivo'],0,500)];
        }
        return $out;
    }

    private static function domains(array $rows):array
    {
        $out=[];foreach($rows as $r)$out[$r[0].'|'.$r[1]][self::domain((string)$r[5])]=true;
        return $out;
    }

    /**
     * Los 32 controles. green: catálogo completo y comparable. amber: se ve, pero no se comparan movimientos. red: sin dato.
     * $previous: ['rows','controls'] del corte publicado del mes anterior, o null.
     */
    public static function controls(array $rows,array $tally,array $sources,?array $previous):array
    {
        $now=self::domains($rows);$before=self::domains($previous['rows']??[]);$out=[];
        foreach(self::SOURCES as $i=>[$name,,$route])foreach(self::OPERATIONS as $op){
            $k="$i|$op";$t=$tally[$k]??null;$s=$sources[$k]??null;$old=$previous['controls'][$k]??null;$why=[];
            $n=$t['valid']??0;
            $zero=$n===0&&$s&&$s['scope']==='completo'&&$s['expected']===0&&$s['evidence']!=='';
            if($n===0&&!$zero){
                $state='red';
                $why[]=$s&&in_array($s['scope'],['sin_acceso','sin_entrega'],true)?self::SCOPES[$s['scope']]:'Sin anuncios recibidos';
            }else{
                if(!$s)$why[]='Falta el control de la fuente';
                else{
                    if($s['scope']!=='completo')$why[]='Alcance: '.mb_strtolower(self::SCOPES[$s['scope']]);
                    if($s['evidence']==='')$why[]='Falta la evidencia';
                    if($s['date']===null)$why[]='Falta la fecha real de consulta';
                    if($s['expected']===null)$why[]='Falta el total declarado por la fuente';
                    elseif($n<$s['expected'])$why[]="Llegaron $n de {$s['expected']} esperados";
                    if($s['pagesTotal']!==null&&($s['pages']??0)<$s['pagesTotal'])$why[]='Recorridas '.($s['pages']??0).' de '.$s['pagesTotal'].' páginas';
                    elseif(($old['pages']??0)>1&&$s['pages']!==null&&$s['pages']*2<$old['pages'])$why[]="Pasó de {$old['pages']} a {$s['pages']} páginas";
                }
                if($t&&$t['rejected'])$why[]=count($t['rejected']).' filas rechazadas';
                if($t&&$t['conflicts'])$why[]=count($t['conflicts']).' códigos con otra URL por conciliar';
                if(isset($now[$k],$before[$k])&&!array_intersect_key($now[$k],$before[$k]))$why[]='Cambió la fuente: confirmar que los códigos son los mismos';
                $state=$why?'amber':'green';
            }
            if($s&&$s['note']!=='')$why[]=$s['note'];
            $out[$k]=['state'=>$state,'why'=>implode('. ',$why),'route'=>$route,'received'=>$t['received']??0,'valid'=>$n,'rejected'=>array_slice($t['rejected']??[],0,50),
                'rejectedTotal'=>count($t['rejected']??[]),'duplicates'=>$t['duplicates']??0,'conflicts'=>array_slice($t['conflicts']??[],0,50),
                'date'=>$s['date']??null,'expected'=>$s['expected']??null,'pages'=>$s['pages']??null,'scope'=>$s['scope']??null,'evidence'=>$s['evidence']??''];
        }
        return $out;
    }

    /** Cambia solo las firmas y operaciones que vienen en el archivo nuevo: para reintentar una fuente sin repetir las demás. */
    public static function merge(array $base,array $parsed,array $sources):array
    {
        $touched=$parsed['tally']+$sources;
        $rows=array_values(array_filter($base['rows'],static fn($r)=>!isset($touched[$r[0].'|'.$r[1]])));
        return ['rows'=>[...$rows,...$parsed['rows']],'tally'=>$parsed['tally']+array_diff_key($base['tally'],$touched),'sources'=>$sources+$base['sources']];
    }

    /** @return array<string,string> firma|operación => por qué no se comparan sus movimientos */
    public static function blocked(?array $controls):array
    {
        $out=[];
        // Los cortes anteriores al control mensual: B y C fueron muestras (matriz del 4.4), no catálogos.
        if($controls===null){
            foreach(self::SOURCES as $i=>$s)if($s[2]!=='A')foreach(self::OPERATIONS as $op)$out["$i|$op"]=$s[2]==='B'?'Muestra indexada':'Alcance por comprobar';
            return $out;
        }
        foreach($controls as $k=>$c)if($c['state']!=='green')$out[$k]=$c['why'];
        return $out;
    }

    public static function counts(array $controls):array
    {
        $n=['green'=>0,'amber'=>0,'red'=>0];foreach($controls as $c)$n[$c['state']]++;
        return $n;
    }

    /** Un corte aprobado reemplaza al archivo del mismo mes. @param array $files y $approved: ['date','rows',…] */
    public static function published(array $files,array $approved):array
    {
        $months=[];foreach($approved as $c)$months[substr($c['date'],0,7)]=true;
        $out=$approved;
        foreach($files as $c)if(!isset($months[substr($c['date'],0,7)]))$out[]=$c;
        usort($out,static fn($a,$b)=>strcmp($b['date'],$a['date']));
        return $out;
    }

    /** Qué toca hoy del cierre, con la hora de Cartagena. */
    public static function due(string $today,array $months):string
    {
        $day=(int)substr($today,8);$month=substr($today,0,7);
        $last=(int)date('t',strtotime($today));$prior=date('Y-m',strtotime("$month-01 -1 day"));
        if($day<27&&!in_array($prior,$months,true))return "Falta aprobar el corte de $prior.";
        if($day>=27&&$day<$last)return 'Verificar accesos, cobertura esperada y fuentes pendientes. Pedir las exportaciones que falten.';
        if($day===$last&&!in_array($month,$months,true))return "Hoy es el corte de $month: preparar los 32 controles.";
        return 'Sin tareas del cierre por ahora.';
    }
}
