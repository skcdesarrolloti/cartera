<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Services\AdvisorWeekly;

final class AdvisorActionRepository
{
    public const STATES=['Pendiente','En curso','Cerrada'];
    public function __construct(private \mysqli $db,private int $area){}

    public function current(string $week):array
    {
        $q=$this->db->prepare('SELECT * FROM finanzas_asesor_semanal WHERE area_id=? AND inicio<=? ORDER BY inicio DESC,version DESC');
        $q->bind_param('is',$this->area,$week);
        $q->execute();
        $latest=[];
        foreach($q->get_result() as $r){
            $latest[$r['inicio'].'-'.$r['asesor'].'-'.$r['etapa']]??=$r;
        }
        return array_filter($latest,static fn($r)=>$r['inicio']===$week||$r['estado']!=='Cerrada');
    }

    public function save(string $week,int $advisor,string $stage,array $input):void
    {
        $version=(int)$input['version']+1;
        $cause=$input['causa'];$action=$input['accion'];$owner=$input['responsable'];
        $due=$input['plazo'];$state=$input['estado'];$proof=$input['evidencia'];
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$due);
        if(!isset(AdvisorWeekly::LABELS[$stage])||$advisor<=0||$version<1||!$date||
            $date->format('Y-m-d')!==$due||$due<$week||!in_array($state,self::STATES,true)||
            !$cause||!$action||!$owner||($state==='Cerrada'&&!$proof)||
            mb_strlen($cause)>250||mb_strlen($action)>1000||mb_strlen($owner)>100||mb_strlen($proof)>1000)
            throw new \InvalidArgumentException('Revisa la causa, acción, responsable y plazo. Para cerrar se necesita evidencia.');
        $q=$this->db->prepare('INSERT INTO finanzas_asesor_semanal(area_id,inicio,asesor,etapa,version,causa,accion,responsable,plazo,estado,evidencia) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $q->bind_param('isisissssss',$this->area,$week,$advisor,$stage,$version,$cause,$action,$owner,$due,$state,$proof);
        if(!$q->execute())throw new \RuntimeException('No se pudo guardar.');
    }
}
