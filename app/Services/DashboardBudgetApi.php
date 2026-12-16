<?php
declare(strict_types=1);
namespace App\Services;

/** Fixed-origin, server-to-server transport. No credentials or writable API calls reach the browser. */
final class DashboardBudgetApi
{
    public const URL='https://sucasainmobiliaria.com.co/reportesgerenciales/index.php';
    public function __construct(private ?\Closure $transport=null){}
    public function request(string $route,array $data=[],bool $write=false):array
    {
        if(!in_array($route,['areas/list','tipos/list','funcionarios/list','presupuestos/list','presupuestos/create'],true)||$write!==($route==='presupuestos/create'))throw new \InvalidArgumentException('Operación de sincronización inválida.');
        if($this->transport){$r=($this->transport)($route,$data,$write);if(!is_array($r)||($r['success']??false)!==true)throw new \RuntimeException('El dashboard rechazó la operación. No se marcó como actualizada.');return$r;}
        $url=self::URL.'?'.http_build_query(['route'=>$route]+($write?[]:$data));$ch=curl_init($url);
        $headers=['Accept: application/json'];$token=getenv('CARTERA_REPORTES_TOKEN');if(is_string($token)&&$token!=='')$headers[]='Authorization: Bearer '.$token;
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>18,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        if($write)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);
        $raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if(!is_string($raw)||strlen($raw)>12_000_000||$status<200||$status>=300)throw new \RuntimeException('El dashboard no confirmó la operación. Se verificará su estado antes de reintentar; no se repetirá una creación a ciegas.');
        try{$r=json_decode($raw,true,64,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new \RuntimeException('La respuesta del dashboard no es válida.');}
        if(!is_array($r)||($r['success']??false)!==true)throw new \RuntimeException('El dashboard rechazó la operación. No se marcó como actualizada.');
        return $r;
    }
    public function budgets(int $year):array{$r=$this->request('presupuestos/list',['year'=>$year,'sin_cache'=>1]);if(!is_array($r['presupuestos']??null))throw new \RuntimeException('No se recibió el listado completo de metas. No se creará ningún registro.');return $r['presupuestos'];}
    public static function key(array $r):string
    {
        return implode('|',array_map(static fn($k)=>(string)($r[$k]??''),['year','month','id_area','id_tipo','id_empleado','tipo_valor']));
    }
    public static function same(array $a,array $b):bool
    {
        $field=$a['tipo_valor']==='cantidad'?'cantidad':'amount';return isset($b[$field])&&is_numeric($b[$field])&&abs((float)$a[$field]-(float)$b[$field])<.005;
    }
    /** Uses the receiver's own 12-month replacement contract, as its current frontend does. */
    public function upsert(array $targets,?array $previous=null):array
    {
        if(count($targets)!==12)throw new \InvalidArgumentException('Solo se envían presupuestos completos de doce meses.');
        $target=$targets[0]??reset($targets);$expected=[];$seriesKey=null;
        foreach($targets as$t){$m=(int)($t['month']??0);$identity=$t;$identity['month']=0;$k=self::key($identity);if($m<1||$m>12||isset($expected[$m])||($seriesKey!==null&&$seriesKey!==$k))throw new \InvalidArgumentException('Los meses no corresponden al mismo presupuesto.');$expected[$m]=$t;$seriesKey=$k;}
        if((int)($target['year']??0)!==2027||!ctype_digit((string)($target['id_empleado']??''))||(int)$target['id_empleado']<1||!in_array($target['tipo_valor']??'', ['cantidad','valor'],true))throw new \InvalidArgumentException('Falta una identidad válida de destino.');
        if((int)($target['month']??0)<1||(int)$target['month']>12||!ctype_digit((string)($target['id_area']??''))||(int)$target['id_area']<1||!ctype_digit((string)($target['id_tipo']??''))||(int)$target['id_tipo']<1)throw new \InvalidArgumentException('Mes, área o indicador de destino inválidos.');
        $field=$target['tipo_valor']==='cantidad'?'cantidad':'amount';foreach($expected as$t)if(!is_numeric($t[$field]??null)||!is_finite((float)$t[$field])||$t[$field]<0)throw new \InvalidArgumentException('Meta de destino inválida.');
        $find=static function($rows)use($seriesKey){$out=[];foreach($rows as$r){$identity=$r;$identity['month']=0;if(self::key($identity)!==$seriesKey)continue;$m=(int)$r['month'];if($m<1||$m>12||isset($out[$m]))throw new \RuntimeException('Hay meses duplicados o inválidos en el destino. No se eliminaron ni modificaron.');$out[$m]=$r;}return$out;};
        $all=$this->budgets(2027);
        // The commercial UI can reclassify a rental value series under indicator 9.
        // A missing exact key must not create the same consultant's values under 10 again.
        if($target['tipo_valor']==='valor'&&str_starts_with((string)($target['_source']??''),'rental:')&&str_ends_with((string)$target['_source'],':canon')){
            foreach($all as$r)if((string)($r['year']??'')==='2027'&&(string)($r['id_area']??'')===(string)$target['id_area']&&(string)($r['id_empleado']??'')===(string)$target['id_empleado']&&($r['tipo_valor']??'')==='valor'&&in_array((string)($r['id_tipo']??''),['9','10'],true)&&(string)$r['id_tipo']!==(string)$target['id_tipo'])throw new \RuntimeException('El valor de negocios de este consultor ya existe con otro indicador. Revisa su vinculación antes de actualizar; no se creó una segunda serie.');
        }
        if($previous){$previous['month']=0;$oldKey=self::key($previous);if($oldKey!==$seriesKey)foreach($all as$r){$identity=$r;$identity['month']=0;if(self::key($identity)===$oldKey)throw new \RuntimeException('Esta meta conserva una identidad provisional o vinculación anterior. Reasigna sus doce meses en el dashboard antes de publicar con otra identidad; no se creó una segunda copia.');}}
        $existing=$find($all);$same=count($existing)===12;foreach($existing as$m=>$r)if(!self::same($expected[$m],$r))$same=false;
        if($same)return ['action'=>'unchanged','remote_ids'=>array_column($existing,'_ID')];
        $body=array_intersect_key($target,array_flip(['year','id_area','id_tipo','id_empleado','tipo_valor','nombre_funcionario','area','tipo_presupuesto','currency','id_sucursal']));$body['overwrite']=1;
        foreach($expected as$m=>$r)$body['mes_'.$m]=$r[$field];
        $this->request('presupuestos/create',$body,true);$after=$find($this->budgets(2027));
        if(count($after)!==12)throw new \RuntimeException('El dashboard no confirmó los doce meses. Revisa el historial antes de reintentar.');
        foreach($expected as$m=>$r)if(!self::same($r,$after[$m]))throw new \RuntimeException('No coincide la verificación de una meta guardada. La sincronización quedó pendiente de revisión.');
        return ['action'=>$existing?'updated':'created','remote_ids'=>array_column($after,'_ID')];
    }
}
