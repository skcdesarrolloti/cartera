<?php
declare(strict_types=1);
namespace App\Services;

final class FacadeControl
{
    public static function summary(array $rows):array
    {
        $base=json_decode(file_get_contents(__DIR__.'/../Data/facade_routes.json'),true,512,JSON_THROW_ON_ERROR);
        $catalog=[];
        foreach($base['routes'] as $route=>$names)foreach($names as $name)$catalog[mb_strtolower(trim($name))]=$route;
        $codes=[];
        foreach($rows as $row){
            $id=ltrim(trim((string)($row['codigo']??'')),'#');
            if(!ctype_digit($id)||!array_key_exists('ruta',$row)||!array_key_exists('funcionario',$row)
                ||!isset($row['estado'],$row['es_nuevo'],$row['es_retoque']))return [];
            $isNew=filter_var($row['es_nuevo'],FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
            $touch=filter_var($row['es_retoque'],FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE);
            if($isNew===null||$touch===null)return [];
            $state=mb_strtolower(trim((string)$row['estado']));
            $codes[$id]??=['barrio'=>trim((string)($row['barrio']??'')),'flags'=>[]];
            $flags=&$codes[$id]['flags'];
            $expected=$catalog[mb_strtolower(trim((string)($row['barrio']??'')))]??null;
            if($expected===null)$flags['Barrio por verificar']=1;
            elseif(!$expected)$flags['Barrio sin ruta en catálogo']=1;
            elseif(!self::missing($row['ruta'])){
                if(!preg_match('/^(?:ruta\s*#?\s*)?0*(\d+)$/iu',trim((string)$row['ruta']),$match))$flags['Formato de ruta por verificar']=1;
                elseif((int)$match[1]!==$expected)$flags['Aviso R'.(int)$match[1].' · catálogo R'.$expected]=1;
            }
            if(self::missing($row['ruta']))$flags['Sin ruta del aviso']=1;
            if(self::missing($row['funcionario']))$flags['Sin funcionario']=1;
            if($isNew)$flags['Nuevo']=1;
            if($touch)$flags['Retoque']=1;
            if($touch&&in_array($state,['vencido','vencida'],true))$flags['Vencido']=1;
            unset($flags);
        }
        if(!$codes)return [];
        $out=['date'=>$base['date'],'unmapped'=>count($base['routes'][0]),'conflicts'=>0,'total'=>count($codes),'issues'=>[],'assigned'=>0];
        foreach($codes as $id=>$item){
            $f=$item['flags'];
            foreach($f as $name=>$v)$out[$name]=($out[$name]??0)+1;
            if(array_filter(array_keys($f),static fn($s)=>str_starts_with($s,'Aviso R')))$out['conflicts']++;
            unset($f['Retoque']);
            if(!isset($f['Sin ruta del aviso'])&&!isset($f['Sin funcionario']))$out['assigned']++;
            if($f)$out['issues'][]=['#'.$id,$item['barrio']?:'Por confirmar',implode(' · ',array_keys($f))];
        }
        return $out;
    }

    private static function missing(mixed $value):bool
    {
        return in_array(mb_strtolower(trim((string)$value)),['','0','-','—','n/a','sin ruta','sin asignar','sin funcionario','sin responsable','no asignado','no asignada','sin asignación','sin dato','sin definir'],true);
    }
}
