<?php
declare(strict_types=1);
namespace App\Services;

final class MarketBenefits
{
    public static function save(array $rows,array $input,int $actor):array
    {
        $id=$input['id']??'';
        if(!is_string($id)||($id!==''&&!isset($rows[$id]))||$actor<=0)
            throw new \InvalidArgumentException('Registro inválido.');
        $version=$rows[$id]['version']??0;
        if((string)$version!==($input['version']??''))
            throw new \InvalidArgumentException('El beneficio cambió. Recarga antes de editar.');
        $row=[];
        foreach(['name'=>100,'value'=>900,'conditions'=>900,'property'=>120,'delivery'=>160,'deadline'=>100,'owner'=>120,'start'=>10,'end'=>10,'cost'=>10,'quota'=>7] as $key=>$limit){
            $value=$input[$key]??'';
            if(!is_string($value)||mb_strlen($value)>$limit)throw new \InvalidArgumentException('Revisa la longitud de los campos.');
            $row[$key]=trim($value);
        }
        if($row['name']===''||$row['value']==='')throw new \InvalidArgumentException('Indica nombre y beneficio.');
        foreach(['line'=>['Ambos','Arriendo','Venta'],'state'=>['Borrador','En revisión','Archivado']] as $key=>$valid){
            if(!in_array($input[$key]??null,$valid,true))throw new \InvalidArgumentException('Revisa línea y estado.');
            $row[$key]=$input[$key];
        }
        foreach(['cost','quota'] as $key){
            if($row[$key]!==''&&(!ctype_digit($row[$key])||($key==='quota'&&(int)$row[$key]<1)))
                throw new \InvalidArgumentException('Revisa el costo y los cupos.');
        }
        foreach(['start','end'] as $key){
            $d=$row[$key];
            if($d!==''&&(!preg_match('/^\d{4}-\d\d-\d\d$/D',$d)||!checkdate((int)substr($d,5,2),(int)substr($d,8),(int)$d)))
                throw new \InvalidArgumentException('Fecha inválida.');
        }
        if($row['end']!==''&&$row['start']>$row['end'])throw new \InvalidArgumentException('La fecha final debe ser igual o posterior al inicio.');
        $allowed=array_column(require __DIR__.'/market_actors.php',0);
        $actors=$input['actors']??[];
        if(!is_array($actors)||!$actors)throw new \InvalidArgumentException('Selecciona al menos un actor.');
        foreach($actors as $a)if(!in_array($a,$allowed,true))throw new \InvalidArgumentException('Actor inválido.');
        $row['actors']=array_values(array_unique($actors));
        $rows[$id!==''?$id:bin2hex(random_bytes(12))]=$row+['version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
        return $rows;
    }
}
