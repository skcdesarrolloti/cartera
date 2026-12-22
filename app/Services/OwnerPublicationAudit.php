<?php
declare(strict_types=1);
namespace App\Services;

final class OwnerPublicationAudit
{
    public static function parse(string $text):array
    {
        $tickets=[];
        foreach(preg_split('/\R/u',trim($text)) as $line){
            if(!preg_match('/^#?([1-9]\d{0,9})[|\t]([^|\t]{1,80})(?:[|\t]([^|\t]{1,60}))?$/u',trim($line),$fields))
                throw new \InvalidArgumentException('Usa un ticket y su medio por fila, separados por tabulación o |.');
            $id=(int)$fields[1];
            $pair=[trim($fields[2]),trim($fields[3]??'')];
            if(isset($tickets[$id])&&$tickets[$id]!==$pair)
                throw new \InvalidArgumentException("Confirma el primer medio y estado del ticket $id.");
            $tickets[$id]=$pair;
        }
        if(count($tickets)>2000)throw new \InvalidArgumentException('Máximo 2.000 tareas por consulta.');
        return $tickets;
    }

    public static function load(int $year,array $tickets):array
    {
        $params=['linea'=>'todas','desde'=>"$year-01-01",'hasta'=>"$year-12-31",'fecha_base'=>'creada_en',
            'limite'=>500,'rol'=>'gerencia','incluir_resumen'=>0];
        $rows=$seen=[];
        $total=$hash=null;
        do{
            [$body,$code]=ReportesApi::send('reportes/mercadeo/oportunidades',$params);
            $page=json_decode((string)$body,true);
            if($code!==200||empty($page['success'])||!isset($page['total'],$page['oportunidades']))
                throw new \RuntimeException("Consulta de oportunidades pendiente ($code).");
            $total??=(int)$page['total'];
            $hash??=$page['control']['huella']??'';
            if((int)$page['total']!==$total||($page['control']['huella']??'')!==$hash)
                throw new \RuntimeException('El corte cambió. Repite la consulta.');
            foreach($page['oportunidades'] as $row){
                $key=$row['id_oportunidad']??'';
                if(!$key||isset($seen[$key]))throw new \RuntimeException('Oportunidad repetida o sin identificador.');
                $seen[$key]=true;
                $id=(int)($row['id_ticket_captacion']??0);
                if(isset($tickets[$id]))$rows[$id][]=$row;
            }
            $cursor=$page['siguiente_cursor']??null;
            if(!$cursor||!$page['oportunidades']||$cursor===($params['cursor']??null))break;
            $params['cursor']=$cursor;
        }while(count($seen)<$total);
        if(count($seen)!==$total)throw new \RuntimeException('La API devolvió un corte incompleto.');
        return self::build($tickets,$rows);
    }

    public static function build(array $tickets,array $rows):array
    {
        $detail=$groups=$cycles=$refs=[];
        $attributed=0;
        foreach($tickets as $id=>[$source,$state]){
            $matches=$rows[$id]??[];
            $groups[$source]??=['n'=>0,'published'=>0,'modes'=>[],'converted'=>0,'repeat'=>0];
            $groups[$source]['n']++;
            foreach(($matches?:[[]]) as $r){
            $result=$r['resultado']??[];
            $ref=$result['ref']??$r['ref']??'';
            $cycle=$result['id_ciclo']??'';
            $date=substr((string)($result['fecha_publicacion']??''),0,10);
            $mode=trim((string)($r['modalidad']??''))?:'Sin modalidad';
            $area=$r['procedencia']['area_generadora']??'';
            $status=match(true){
                !$matches=>'Sin cruce anual',
                !empty($r['control']['anulada_en'])=>'Anulada',
                !$date=>'Sin fecha de publicación',
                !$ref||!$cycle||empty($result['id_captacion'])||empty($result['id_publicacion'])=>'Vínculo incompleto',
                !strtotime($date)||$date>date('Y-m-d')||$date<substr($r['gestion']['creada_en']??'',0,10)=>'Revisar fecha',
                default=>'Publicada'
            };
            if($status==='Publicada'){
                $cycles[$ref.'|'.$cycle][]=count($detail);
                $refs[$ref]=true;
            }
            $detail[]=compact('id','source','state','mode','status','date','area','ref','cycle')+[
                'topic'=>$r['tema']??'','channel'=>$r['procedencia']['canal']??'',
                'qualified'=>$r['calificacion']['estado']??'','created'=>substr($r['gestion']['creada_en']??'',0,10),
                'units'=>$r['unidades_en_la_tarea']??null,'captured'=>substr($result['fecha_captacion']??'',0,10)];
            }
        }
        foreach($cycles as $ids)if(count($ids)>1)foreach($ids as $id)$detail[$id]['status']='Ciclo compartido';
        $converted=[];
        foreach($detail as $item){
            $g=&$groups[$item['source']];
            if($item['status']==='Publicada'){
                if(!isset($converted[$item['id']]))$g['converted']++;
                $converted[$item['id']]=true;
                if(in_array(mb_strtolower($item['topic']),['recaptacion','recaptación'],true)||mb_strtolower($item['state'])==='recaptado')$g['repeat']++;
                $g['published']++;
                $mode=$item['mode'];
                $g['modes'][$mode]=($g['modes'][$mode]??0)+1;
                if(mb_strtolower($item['area'])==='mercadeo')$attributed++;
            }
            unset($g);
        }
        uasort($groups,static fn($a,$b)=>$b['n']<=>$a['n']);
        return compact('groups','detail','attributed')+['cycles'=>count($cycles),'refs'=>count($refs),'n'=>count($tickets)];
    }
}
