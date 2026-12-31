<?php
declare(strict_types=1);
namespace App\Repositories;

final class MarketCommitments
{
    public const STATES=['Pendiente','En curso','Cumplido'];
    public function __construct(private \mysqli $db,private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_mercadeo_acuerdos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL, periodo INT NOT NULL, asesor INT NOT NULL,
            accion VARCHAR(500) NOT NULL, responsable VARCHAR(100) NOT NULL, plazo DATE NOT NULL,
            estado VARCHAR(20) NOT NULL,cierre INT NULL,evidencia VARCHAR(500) NOT NULL,version INT NOT NULL,autor INT NOT NULL,
            actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX por_area(area_id,periodo)) DEFAULT CHARSET=utf8mb4");
    }

    public function rows(int $year,int $month):array
    {
        $end=$year*100+($month?:12);$start=$year*100+($month?:1);
        $q=$this->db->prepare("SELECT * FROM finanzas_mercadeo_acuerdos WHERE area_id=? AND periodo<=? AND (periodo>=? OR estado<>'Cumplido' OR cierre>=?) ORDER BY estado='Cumplido',plazo,id");
        $q->bind_param('iiii',$this->area,$end,$start,$start);$q->execute();
        return $q->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function recoveryTasks(string $line):array
    {
        $prefix='[2.3 · '.($line==='venta'?'Ventas':'Arriendos').' · %] 2.3.4.4 Recuperación · %';
        $q=$this->db->prepare('SELECT id,accion,estado,responsable,plazo FROM finanzas_mercadeo_acuerdos WHERE area_id=? AND accion LIKE ?');
        $q->execute([$this->area,$prefix]);
        return array_column($q->get_result()->fetch_all(MYSQLI_ASSOC),null,'id');
    }

    public function save(array $input,int $period,int $advisor,int $actor,bool $manager):void
    {
        $id=(int)($input['id']??0);$v=(int)($input['version']??0);
        $state=$input['state']??'Pendiente';$proof=trim($input['proof']??'');
        if(!$actor||!in_array($state,self::STATES,true)||mb_strlen($proof)>500||($state==='Cumplido'&&$proof===''))
            throw new \InvalidArgumentException('Para cerrar, registra evidencia del resultado.');
        if($id){
            $period=$period%100?$period:$period+12;
            $close=$state==='Cumplido'?$period:null;
            $s=$this->db->prepare('UPDATE finanzas_mercadeo_acuerdos SET estado=?,evidencia=?,autor=?,cierre=?,version=version+1 WHERE area_id=? AND id=? AND version=? AND periodo<=?');
            $s->bind_param('ssiiiiii',$state,$proof,$actor,$close,$this->area,$id,$v,$period);
        }else{
            $action=trim($input['action']??'');$owner=trim($input['owner']??'');$due=$input['due']??'';
            $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$due);
            if(!$manager||!($period%100)||!$d||$d->format('Y-m-d')!==$due||(int)$d->format('Ym')<$period||!$action||!$owner||mb_strlen($action)>500||mb_strlen($owner)>100)
                throw new \InvalidArgumentException('Selecciona mes, acción, responsable y fecha del período o posterior.');
            $s=$this->db->prepare("INSERT INTO finanzas_mercadeo_acuerdos(area_id,periodo,asesor,accion,responsable,plazo,estado,evidencia,version,autor) VALUES (?,?,?,?,?,?,'Pendiente','',1,?)");
            $s->bind_param('iiisssi',$this->area,$period,$advisor,$action,$owner,$due,$actor);
        }
        if(!$s->execute()||$s->affected_rows!==1)throw new \RuntimeException('Versión desactualizada');
    }
}
