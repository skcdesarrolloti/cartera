<?php
declare(strict_types=1);
namespace App\Services;

final class MarketRecurring
{
    public static function allowed(array $auth):bool
    {
        return in_array(mb_strtolower(trim($auth['cargo']??'')),['gerencia','gerencia general','gerente general'],true);
    }

    public static function detail(array $rows,array $index):array
    {
        $chains=$people=$result=[];
        foreach($rows as $task){
            if(($task['estado']['grupo']??'')==='excluida')continue;
            $chains[$task['id_busqueda']][]=$task;
        }
        foreach($chains as $chain){
            $tokens=[];
            foreach($chain as $r){
                $token=$r['id_cliente_anonimo']??null;
                if(is_string($token)&&trim($token)!=='')$tokens[trim($token)]=true;
            }
            if(count($tokens)!==1)continue;
            usort($chain,static fn($a,$b)=>[$a['creada'],$a['id']]<=>[$b['creada'],$b['id']]);
            $people[array_key_first($tokens)][]=$chain;
        }
        $case=0;
        foreach($people as $searches){
            if(count($searches)<2)continue;
            ++$case;
            usort($searches,static fn($a,$b)=>$a[0]['creada']<=>$b[0]['creada']);
            foreach($searches as $chain){
                $last=end($chain);
                $refs=$quoted=[];
                foreach($chain as $r){
                    foreach($r['demanda']['anuncios_relacionados']??[] as $ad){
                        $ref=trim((string)($ad['ref']??''));
                        if(!preg_match('/^[A-Za-z0-9_-]{1,24}$/D',$ref))continue;
                        if(($ad['relacion']??'')==='consultado'){
                            $unit=$index[$ref]??[];
                            $refs[$ref]=trim((!empty($unit['codigo_inmueble'])?'#'.$unit['codigo_inmueble']:'Código por verificar').(!empty($unit)?' '.trim(($unit['tipo']??'').' '.($unit['barrio']??'')):''));
                        }elseif(($ad['relacion']??'')==='cotizado')$quoted[$ref]=true;
                    }
                }
                $status=$last['resultado_busqueda']['estado']??'';
                $label=['negocio'=>'Negocio','perdida'=>'Perdida','sin_respuesta'=>'Sin respuesta','postergada'=>'Postergada',
                    'abierta'=>'Abierta','por_aclarar'=>'Por aclarar','excluida'=>'Excluida'][$status]??'Por verificar';
                $state=$last['estado']['comercial']??'';
                if(!preg_match('/^[\pL _-]{1,35}$/uD',(string)$state))$state='—';
                $type=$last['demanda']['tipo_inmueble']??'';
                if(!preg_match('/^[\pL -]{1,30}$/uD',(string)$type))$type='';
                $result[]=['C'.str_pad((string)$case,2,'0',STR_PAD_LEFT),substr($chain[0]['creada'],0,10),
                    implode(', ',array_map('intval',array_column($chain,'id'))),
                    $refs?implode(' · ',$refs):trim($type.' · Sin referencia',' ·'),
                    count(array_diff_key($quoted,$refs)),$label,$state];
            }
        }
        return $result;
    }
}
