<?php
declare(strict_types=1);
namespace App\Services;

final class AutomationProgress35
{
    public const LAUNCH='2027-01-15';

    // La reunión conserva el corte del tablero, sin crear una segunda lista de tareas.
    public static function snapshot(array $rows):array
    {
        return array_map(static fn($r)=>array_diff_key($r,['history'=>true,'actor'=>true]),$rows);
    }

    public static function revision(array $data):string
    {
        $versions=array_map(static fn($r)=>$r['version'],$data['progress35']??[]);
        ksort($versions);
        return hash('sha256',serialize([$versions,count($data['meetings35']??[])]));
    }

    public static function meeting(array $data,array $input,int $actor,\DateTimeImmutable $now):array
    {
        $now=$now->setTimezone(new \DateTimeZone('America/Bogota'));
        $date=$now->format('Y-m-d');
        if($actor<1||($input['revision']??null)!==self::revision($data)||($input['day']??null)!==$date)throw new \DomainException();
        if(isset($data['meetings35'][$date]))throw new \InvalidArgumentException('El acta de hoy ya está cerrada.');
        foreach(['people'=>250,'decisions'=>2500,'next'=>10] as $k=>$limit){
            $v=$input[$k]??null;
            if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$limit)throw new \InvalidArgumentException('Revise los campos de la reunión.');
            $input[$k]=trim($v);
        }
        if(!$input['people']||!$input['decisions'])throw new \InvalidArgumentException('Indique participantes y decisiones.');
        $next=$input['next'];
        if($next!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$next)||!checkdate((int)substr($next,5,2),(int)substr($next,8,2),(int)substr($next,0,4))||$next<=$date))
            throw new \InvalidArgumentException('La próxima reunión debe ser posterior a hoy.');
        $data['meetings35'][$date]=['day'=>$date,'time'=>$now->format('H:i'),'actor'=>$actor,
            'people'=>$input['people'],'decisions'=>$input['decisions'],'next'=>$next,
            'rows'=>self::snapshot($data['progress35']??[])];
        return $data;
    }

    public static function update(array $rows,array $input,int $actor,\DateTimeImmutable $now):array
    {
        $now=$now->setTimezone(new \DateTimeZone('America/Bogota'));
        $str=static function(string $k,int $max=10)use($input):string{
            $v=$input[$k]??'';
            if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$max)throw new \InvalidArgumentException('Revise el campo '.$k);
            return trim($v);
        };
        $id=$str('id',2);
        if($actor<1||!preg_match('/^(0[1-9]|[12][0-9]|3[0-5])$/D',$id))throw new \InvalidArgumentException('Proceso inválido.');
        $old=$rows[$id]??[];
        $version=$old['version']??0;
        if($str('version')!==(string)$version)throw new \DomainException();
        $owner=$str('owner',80);
        $note=$str('note',500);
        $due=$str('due');
        $actual=$str('actual');
        $value=$str('value',3);
        $blocked=$str('blocked',1);
        if(!$owner||!preg_match('/^(100|[1-9]?[0-9])$/D',$value)||!in_array($blocked,['0','1'],true))
            throw new \InvalidArgumentException('Indique responsable y porcentaje entero de 0 a 100.');
        foreach([$due,$actual] as $date){
            if($date!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))))
                throw new \InvalidArgumentException('Fecha inválida.');
        }
        if($actual>$now->format('Y-m-d'))throw new \InvalidArgumentException('La entrega real no puede ser futura.');
        if($value==='100'&&(!$actual||!$note||$blocked==='1'))throw new \InvalidArgumentException('Para cerrar, quite el bloqueo e indique fecha real y evidencia de aceptación.');
        if($value!=='100'&&$actual)throw new \InvalidArgumentException('Registre la entrega real solo al completar el 100 %.');
        if($blocked==='1'&&!$note)throw new \InvalidArgumentException('Describa el bloqueo y el siguiente paso.');
        $history=$old['history']??[];
        unset($old['history']);
        if($old)$history[]=$old;
        $rows[$id]=['owner'=>$owner,'value'=>(int)$value,'due'=>$due,'actual'=>$actual,'blocked'=>$blocked==='1',
            'note'=>$note,'updated'=>$now->format('Y-m-d H:i'),'actor'=>$actor,'version'=>$version+1,'history'=>array_slice($history,-12)];
        return $rows;
    }
}
