<?php
declare(strict_types=1);
namespace App\Repositories;

final class AuditReplies
{
    public function __construct(private \mysqli $db,private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_respuesta_auditoria (
            area_id INT NOT NULL, periodo CHAR(7) NOT NULL, linea VARCHAR(10) NOT NULL,
            llamada BIGINT NOT NULL, revision INT NOT NULL, autor INT NOT NULL,
            paso INT NOT NULL, accion VARCHAR(16) NOT NULL, actor INT NOT NULL, fecha DATETIME NOT NULL,
            nota VARCHAR(800) NOT NULL, evidencia VARCHAR(60) NOT NULL,
            PRIMARY KEY(area_id,periodo,linea,llamada,paso), KEY propios(area_id,linea,autor,periodo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function needsReply(string $result):bool
    {
        return in_array($result,['confirmed','resolved','recover','conflict','investigated','overturned'],true);
    }

    public function record(string $period,string $line,array $case,int $version,string $result,int $actor,string $date):void
    {
        $author=filter_var($case['author']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
        $code=(string)($case['code']??'');
        $location=preg_match('/^[A-Za-z0-9_-]{1,9}$/D',$code)?' · Inmueble '.$code:'';
        $q=$this->db->prepare('SELECT paso,autor FROM finanzas_respuesta_auditoria WHERE area_id=? AND periodo=? AND linea=? AND llamada=? ORDER BY paso DESC LIMIT 1 FOR UPDATE');
        $q->execute([$this->area,$period,$line,$case['id']]);
        $prior=$q->get_result()->fetch_assoc();
        if($prior&&$author>0&&!(int)$prior['autor']){
            $fix=$this->db->prepare('UPDATE finanzas_respuesta_auditoria SET autor=? WHERE area_id=? AND periodo=? AND linea=? AND llamada=? AND autor=0');
            $fix->execute([$author,$this->area,$period,$line,$case['id']]);
            $prior['autor']=$author;
        }
        if($prior&&$author>0&&(int)$prior['autor']!==$author)throw new \DomainException('Cambió el autor. Concilie el caso antes de continuar.');
        if(!$prior||self::needsReply($result)){
            $this->insert($period,$line,(int)$case['id'],$version,$author?:($prior['autor']??0),(int)($prior['paso']??0)+1,
                self::needsReply($result)?'request':'info',$actor,$date,($case['priority']===1?'Solicitud de visita':($case['priority']===2?'Motivo o soporte por verificar':'Control de descarte')).$location,'');
        }
    }

    private function insert(...$fields):void
    {
        $q=$this->db->prepare('INSERT INTO finanzas_respuesta_auditoria (area_id,periodo,linea,llamada,revision,autor,paso,accion,actor,fecha,nota,evidencia) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        if(!$q->execute([$this->area,...$fields]))throw new \RuntimeException();
    }

    public function read(int $year,int $m,string $line,int $author):array
    {
        $q=$this->db->prepare('SELECT r.periodo,r.llamada,r.revision,r.autor,r.paso,r.accion,r.actor,r.fecha,r.nota,r.evidencia,a.resultado
           FROM finanzas_respuesta_auditoria r JOIN finanzas_revision_descarte a ON a.area_id=r.area_id AND a.periodo=r.periodo AND a.linea=r.linea AND a.llamada=r.llamada AND a.version=r.revision
           WHERE r.area_id=? AND r.linea=? AND r.periodo BETWEEN ? AND ? AND (?=0 OR r.autor=?) ORDER BY r.periodo DESC,r.llamada,r.paso');
        $q->execute([$this->area,$line,"$year-01",sprintf('%04d-%02d',$year,$m?:12),$author,$author]);
        $groups=[];
        foreach($q->get_result() as $row){
            $key=$row['periodo'].'-'.$row['llamada'];
            $groups[$key][]=$row;
        }
        return $groups;
    }

    public static function validate(array $row,bool $manager,int $actor,string $action,string $note,string $proof):void
    {
        $author=(int)$row['autor'];
        if($actor<=0||$author<=0||($manager?$actor===$author:$actor!==$author))throw new \DomainException('Autor no habilitado.');
        $allowed=$manager?match($row['accion']){
            'reply'=>['clear','return','unknown',...($row['resultado']==='overturned'?['fault']:[])],
            'clear','fault','unknown'=>['return'],
            default=>[]
        }:(in_array($row['accion'],['request','return'],true)?['reply']:[]);
        if(!in_array($action,$allowed,true))throw new \DomainException('Primero revise la etapa y la explicación requerida.');
        if(mb_strlen(trim($proof))<3||mb_strlen(trim($note))<15||mb_strlen($note)>800||!preg_match('/^[\pL\d#_.\/ -]{3,60}$/uD',$proof)||preg_match('/\d{10,}|@|https?:/iu',$note.' '.$proof))
            throw new \DomainException('Explique la gestión y la corrección en 15 a 800 caracteres. Incluya una referencia interna sin datos personales.');
    }

    public function decide(array $row,bool $manager,int $actor,string $action,string $note,string $proof):void
    {
        self::validate($row,$manager,$actor,$action,$note,$proof);
        $this->insert($row['periodo'],$row['linea'],$row['llamada'],$row['revision'],$row['autor'],$row['paso']+1,$action,$actor,
            (new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),$note,$proof);
    }

    public static function score(array $groups,int $month,int $weight):array
    {
        $clear=$fault=$pending=$unknown=0;
        foreach($groups as $events){
            $r=end($events);
            if($month&&(int)substr($r['periodo'],5)!==$month)continue;
            match($r['accion']){
                'clear'=>$clear++,'fault'=>$fault++,'unknown'=>$unknown++,'info'=>null,default=>$pending++
            };
        }
        $total=$clear+$fault;
        $quality=$total?100*$clear/$total:null;
        $factor=$total&&!$pending?round(100-$weight*$fault/$total,4):null;
        return compact('clear','fault','pending','unknown','quality','factor','weight');
    }
}
