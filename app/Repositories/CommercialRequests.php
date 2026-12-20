<?php
declare(strict_types=1);
namespace App\Repositories;

final class CommercialRequests
{
    public function __construct(private \mysqli $db,private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_solicitudes_comerciales (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL, periodo INT NOT NULL,
            linea VARCHAR(12) NOT NULL, asesor INT NOT NULL, nombre VARCHAR(160) NOT NULL,
            clase VARCHAR(16) NOT NULL, solicitud VARCHAR(500) NOT NULL, plazo DATE NOT NULL,
            estrategia VARCHAR(500) NOT NULL, estado VARCHAR(20) NOT NULL, evidencia VARCHAR(500) NOT NULL,
            autor INT NOT NULL, editor INT NULL, cierre INT NULL, version INT NOT NULL,
            actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX consulta(area_id,periodo,linea,asesor)) DEFAULT CHARSET=utf8mb4");
    }

    public function read(int $year,int $month,string $line,int $advisor,bool $market,bool $manager):array
    {
        $end=$year*100+($month?:12);$start=$year*100+($month?:1);
        $q=$this->db->prepare("SELECT * FROM finanzas_solicitudes_comerciales WHERE area_id=? AND periodo<=?
            AND (periodo>=? OR cierre IS NULL OR cierre>=?) AND IF(?,clase='Apoyo',linea=? AND (?=0 OR asesor=?))
            ORDER BY cierre IS NOT NULL,plazo,id");
        $q->bind_param('iiiiisii',$this->area,$end,$start,$start,$market,$line,$advisor,$advisor);
        $q->execute();
        $rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);
        if(!$market&&!$manager)foreach($rows as &$row)unset($row['estrategia']);
        return $rows;
    }

    public function save(array $input,int $period,string $line,int $advisor,string $name,int $actor,bool $supervision,bool $market):void
    {
        $id=(int)($input['id']??0);
        $class=$market?'Apoyo':($supervision?'Compromiso':'Apoyo');
        if(!$actor||!($period%100)||(!$market&&(!$advisor||!$name))||($market&&!$id))
            throw new \InvalidArgumentException('Selecciona un mes y un responsable.');
        if($id){
            $version=(int)($input['version']??0);
            $state=$input['estado']??'';
            $proof=trim($input['evidencia']??'');
            $strategy=$market?trim($input['estrategia']??''):'';
            if((!$market&&!$supervision)||!in_array($state,['En curso','Cumplido'],true)||($market&&$strategy==='')||
                ($state==='Cumplido'&&$proof==='')||max(mb_strlen($proof),mb_strlen($strategy))>500)
                throw new \InvalidArgumentException('Revisa la acción y registra evidencia al cerrar.');
            $close=$state==='Cumplido'?$period:null;
            $q=$this->db->prepare("UPDATE finanzas_solicitudes_comerciales SET estado=?, estrategia=?,evidencia=?,editor=?,cierre=?,version=version+1
                WHERE area_id=? AND clase=? AND id=? AND version=? AND periodo<=? AND cierre IS NULL AND (? OR (linea=? AND asesor=?))");
            $q->bind_param('sssiiisiiiisi',$state,$strategy,$proof,$actor,$close,$this->area,$class,$id,$version,$period,$market,$line,$advisor);
        }else{
            $text=trim($input['solicitud']??'');
            $date=$input['plazo']??'';
            $due=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if(!$due||$due->format('Y-m-d')!==$date||(int)$due->format('Ym')<$period||$text===''||mb_strlen($text)>500)
                throw new \InvalidArgumentException('Indica la necesidad y una fecha del período o posterior.');
            $q=$this->db->prepare("INSERT INTO finanzas_solicitudes_comerciales
                (area_id,periodo,linea,asesor,nombre,clase,solicitud,plazo,estrategia,estado,evidencia,autor,version)
                VALUES (?,?,?,?,?,?,?,?,'','Pendiente','',?,1)");
            $q->bind_param('iisissssi',$this->area,$period,$line,$advisor,$name,$class,$text,$date,$actor);
        }
        if(!$q->execute()||$q->affected_rows!==1)throw new \RuntimeException('Consulta desactualizada');
    }
}
