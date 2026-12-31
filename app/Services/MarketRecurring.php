<?php
declare(strict_types=1);
namespace App\Services;

final class MarketRecurring
{
    public static function allowed(array $auth):bool
    {
        return in_array(mb_strtolower(trim($auth['cargo']??'')),['gerencia','gerencia general','gerente general'],true);
    }

    public static function detail(array $rows,array $index,bool $sales=false):array
    {
        $chains=$people=$result=[];
        foreach($rows as $task){
            if(($task['estado']['grupo']??'')==='excluida')continue;
            $chains[trim((string)$task['id_busqueda'])][]=$task;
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
                $d=$last['demanda']??[];
                $areas=[];
                foreach(($d['barrios_aceptados']??[])?:($d['barrios_pedidos']??[]) as $area){
                    $name=trim((string)(is_array($area)?($area['barrio']??''):$area));
                    if(preg_match('/^[\pL0-9 ._-]{1,60}$/uD',$name))$areas[$name]=true;
                }
                $max=$d[$sales?'precio_compra_maximo':'canon_tope']??null;
                $budget=is_numeric($max)&&$max>0&&strtoupper($d['moneda']??'COP')==='COP'&&($sales||empty($d['canon_tope_descartado']))
                    ?'$'.number_format((float)$max,0,',','.'):'Sin tope registrado';
                $offer=[];
                foreach(array_keys($quoted) as $ref){
                    $u=$index[$ref]??[];
                    $offer[]=trim((isset($u['codigo_inmueble'])?'#'.$u['codigo_inmueble']:'Sin código').' '.($u['tipo']??'').' '.($u['barrio']??''));
                }
                $visits=array_filter(array_column($chain,'visits224'),'is_numeric');
                [, $cause,$source]=MarketUnmet::classification($last,MarketDemandTrend::outcome($chain,$last,$sales));
                $why=$cause==='silent'?'Sin respuesta':(MarketUnmet::CAUSES[$cause]??'Sin confirmar');
                $owners=$origins=[];
                foreach($chain as $task){
                    $owner=trim((string)($task['responsable']['nombre']??''));
                    if(preg_match('/^[\pL ._-]{2,90}$/uD',$owner))$owners[]='#'.(int)$task['id'].' '.$owner;
                    $origin=trim((string)($task['medio_primer_contacto']??''));
                    if($origin!=='')$origins[$origin]=true;
                }
                $result[]=['C'.str_pad((string)$case,2,'0',STR_PAD_LEFT),substr($chain[0]['creada'],0,10),
                    implode(', ',array_map('intval',array_column($chain,'id'))),
                    $refs?implode(' · ',$refs):trim($type.' · Sin referencia',' ·'),
                    count(array_diff_key($quoted,$refs)),$label,$state,
                    ($type?:'Tipo pendiente').' · '.($areas?implode(', ',array_keys($areas)):'Barrio pendiente').' · '.$budget,
                    $offer?implode(' · ',$offer):'Sin referencias cotizadas',
                    count($visits)===count($chain)?array_sum($visits):'—',
                    $status==='negocio'?'—':$why.' · '.$source,
                    MarketDemandAttributes::requested($d,$sales),
                    $owners?implode(' · ',$owners):'Sin responsable registrado',
                    count($origins)===1?array_key_first($origins):(count($origins)>1?'Por conciliar':'Sin medio inicial registrado')];
            }
        }
        return $result;
    }
}
