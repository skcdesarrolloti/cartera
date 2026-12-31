<?php
declare(strict_types=1);
namespace App\Repositories;

final class MonthlyCommitments
{
    public const ROLES=['consultor'=>'Consultor','empresa'=>'Empresa'];
    public const STATES=['pending'=>'Pendiente','progress'=>'En curso','done'=>'Cumplido','missed'=>'No cumplido'];
    public function __construct(private \mysqli $db,private int $area,private string $line,private int $advisor)
    {
        if($advisor<1||!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        if(!$db->query("CREATE TABLE IF NOT EXISTS finanzas_compromisos_mensuales (
            area_id INT NOT NULL, linea VARCHAR(10) NOT NULL, asesor INT NOT NULL, periodo CHAR(7) NOT NULL,
            version INT NOT NULL, autor INT NOT NULL, registrado DATETIME NOT NULL, contenido TEXT NOT NULL,
            PRIMARY KEY(area_id,linea,asesor,periodo,version)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"))throw new \RuntimeException();
    }

    public function read(string $period):array
    {
        $s=$this->db->prepare('SELECT version,contenido FROM finanzas_compromisos_mensuales WHERE area_id=? AND linea=? AND asesor=? AND periodo=? ORDER BY version DESC LIMIT 1');
        $s->execute([$this->area,$this->line,$this->advisor,$period]);
        $row=$s->get_result()->fetch_assoc();
        return $row?['version'=>(int)$row['version']]+json_decode($row['contenido'],true,512,JSON_THROW_ON_ERROR):['version'=>0];
    }

    public static function build(string $period,string $name,array $old,array $form,bool $review):array
    {
        $next=(new \DateTimeImmutable($period.'-01'))->modify('+1 month')->format('Y-m');
        $text=static function($v,int $limit):string{
            if(!is_string($v)||trim($v)===''||mb_strlen($v)>$limit)throw new \DomainException('Completa los campos de ambas partes dentro del límite indicado.');
            return trim($v);
        };
        $items=[];
        foreach(self::ROLES as $key=>$title){
            $f=$form[$key]??[];
            if($review){
                $item=$old['items'][$key]??null;
                $state=$f['state']??'';
                if(!$item||!is_string($state)||!isset(self::STATES[$state]))throw new \DomainException('Verifica el estado de los dos compromisos.');
                $item['state']=$state;
                $item['result']=$text($f['result']??null,240);
            }else{
                if(isset($old['items'][$key]['result']))throw new \DomainException('Este compromiso ya tiene seguimiento. Revisa el siguiente mes.');
                $date=$f['date']??'';
                if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||substr($date,0,7)!==$next||
                    !checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))
                    throw new \DomainException('Ambas fechas deben corresponder al mes siguiente.');
                $item=['owner'=>$key==='consultor'?$name:$text($f['owner']??null,80),'date'=>$date,'action'=>$text($f['action']??null,240)];
                if($key==='empresa'&&mb_strtolower($item['owner'])===mb_strtolower(trim($name)))throw new \DomainException('Indica quién apoyará al consultor desde la empresa.');
            }
            $items[$key]=$item;
        }
        return ['items'=>$items];
    }

    public function save(string $period,int $version,int $actor,array $record):void
    {
        if($actor<1||$actor===$this->advisor)throw new \DomainException('Se requiere un supervisor independiente.');
        $q=$this->db->prepare('INSERT INTO finanzas_compromisos_mensuales(area_id,linea,asesor,periodo,version,autor,registrado,contenido) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP(),?)');
        if(!$q->execute([$this->area,$this->line,$this->advisor,$period,$version+1,$actor,json_encode($record,JSON_THROW_ON_ERROR)]))throw new \RuntimeException();
    }

    public static function lines(array $current,array $prior):array
    {
        $lines=[];
        foreach(['Seguimiento del mes anterior'=>$prior,'Acuerdos para el mes siguiente'=>$current] as $group=>$record){
            if(empty($record['items'])){$lines[$group]='Sin compromisos registrados.';continue;}
            foreach(self::ROLES as $key=>$role){
                $item=$record['items'][$key];
                $value=$item['owner'].' · '.$item['date'].' · '.$item['action'];
                if($record===$prior)$value.=' · '.(isset($item['result'])?self::STATES[$item['state']].' · '.$item['result']:'Pendiente de revisión');
                $lines[$group.' · '.$role]=$value;
            }
        }
        return $lines;
    }
}
