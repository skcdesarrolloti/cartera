<?php
declare(strict_types=1);
namespace App\Services;

/** Read-only, fixed origin. Cache contains monthly totals, never event/person details. */
final class StrategicObjectivesRemoteApi
{
    public static function mappings():array
    {
        $out=[];foreach(StrategicObjectivesService::catalog()as$id=>$r)if($r['source']==='remote')$out[$id]=[$r['remote_type'],'cantidad',$r['category']];
        return $out+['entries_count'=>['Número de Negocios','cantidad','Arriendo'],'entries_canon'=>['Número de Negocios','valor','Arriendo'],'exits_count'=>['Desocupaciones del Mes en Numeros','cantidad',''],'exits_canon'=>['Desocupaciones del Mes en Valores','valor',''],'sales_value'=>['Número de Negocios','valor','Venta'],'loan_count'=>['credits','cantidad',''],'loan_value'=>['credits','valor','']];
    }
    public static function normalize(array $r,int $year):array
    {
        if(($r['success']??false)!==true||!is_array($r['items']??null))throw new \RuntimeException('El dashboard no confirmó los resultados.');
        $out=StrategicObjectivesService::blank();$seen=[];$hasBudget=false;$lastActual=0;
        foreach($r['items']as$row){$m=(int)($row['month']??0);if($m<1||$m>12||isset($seen[$m]))throw new \RuntimeException('Meses inválidos o duplicados en el origen; no se sumaron.');$seen[$m]=true;
            $b=$row['meta']??null;$a=$row['ejecutado']??null;
            if(is_numeric($b)){$out['budget'][$m]=(float)$b;if((float)$b!=0)$hasBudget=true;}
            if(is_numeric($a)&&$m<=StrategicObjectivesService::closedMonth($year)){$out['actual'][$m]=(float)$a;if((float)$a!=0||!empty($row['detalle']))$lastActual=max($lastActual,$m);}
        }
        if(!$hasBudget)$out['budget']=array_fill(1,12,null);
        for($m=$lastActual+1;$m<=12;$m++)$out['actual'][$m]=null;
        $out['source']='Dashboard comercial · ejecución mensual consolidada';$out['issue']='Se excluyen meses abiertos y posteriores al último movimiento identificado. Verifica en origen los cierres con cero.';
        return $out;
    }
    public static function parameters(string $id,int $year):array
    {
        [$type,$unit,$category]=self::mappings()[$id]??throw new \InvalidArgumentException('Fuente desconocida.');
        if($type==='credits')return ['route'=>'reportes/financiero','year'=>$year];
        if(in_array($id,['entries_count','entries_canon','sales_count','sales_value'],true))$type='Numero de negocios';
        $params=['route'=>'ejecucion/mensual','year'=>$year,'tipo'=>$type,'tipo_valor'=>$unit];
        // The receiver filters budget identities by area; categoria alone only filters actual events.
        if($category!==''){$params['categoria']=$category;$params['area']=$category==='Venta'?'Ventas':'Arrendamientos';}
        if(str_starts_with($id,'exits'))$params['area']='Arrendamientos';
        return$params;
    }
    public function read(string $id,int $year,bool $refresh=false):array
    {
        $map=self::mappings()[$id]??null;if(!$map||$year<2020||$year>2199)throw new \InvalidArgumentException('Fuente desconocida.');
        $dir=sys_get_temp_dir().'/skc-objectives-'.substr(hash('sha256',dirname(__DIR__,2)),0,12);if(!is_dir($dir))@mkdir($dir,0700,true);
        $file=$dir.'/'.hash('sha256','v2|'.$id.'|'.$year).'.json';
        if(!$refresh&&is_file($file)&&filemtime($file)>time()-300){$cached=json_decode((string)file_get_contents($file),true);if(is_array($cached))return$cached;}
        [$type,$unit,$category]=$map;$finance=$type==='credits';$url=DashboardBudgetApi::URL.'?'.http_build_query(self::parameters($id,$year));$ch=curl_init($url);
        $headers=['Accept: application/json'];$token=getenv('CARTERA_REPORTES_TOKEN');if(is_string($token)&&$token!=='')$headers[]='Authorization: Bearer '.$token;
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>14,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);$raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if(!is_string($raw)||strlen($raw)>12_000_000||$status!==200)throw new \RuntimeException('No se pudo consultar el dashboard. El dato queda pendiente; no se sustituye por cero.');
        $decoded=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if($finance){if(($decoded['error']??true)!==false||!is_array($decoded['credits']['monthly']??null))throw new \RuntimeException('No se confirmó la estadística de créditos.');$items=[];foreach($decoded['credits']['monthly']as$r)if((int)($r['year']??0)===$year)$items[]=['month'=>$r['month'],'meta'=>$r[$unit==='cantidad'?'budget_count':'budget_value']??null,'ejecutado'=>$r[$unit==='cantidad'?'placed_count':'placed_value']??null];$decoded=['success'=>true,'items'=>$items];}
        $data=self::normalize($decoded,$year);if($finance)$data['source']='Indicadores de préstamos · puente financiero del dashboard';$data['updated_at']=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');$data['timestamp_label']='Consultado';
        if(is_dir($dir)){@file_put_contents($file,json_encode($data,JSON_THROW_ON_ERROR),LOCK_EX);@chmod($file,0600);}return$data;
    }
}
