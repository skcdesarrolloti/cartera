<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\{DashboardBudgetSyncRepository as R,BillingForecastRepository,BusinessMovementBudgetRepository,BusinessAdvisorAllocationRepository,BusinessCommercialControlRepository,RoleCollectionBudgetRepository};
final class DashboardBudgetSyncService
{
    public function __construct(private \mysqli $db,private DashboardBudgetApi $api=new DashboardBudgetApi()){}
    public function sources(int $area,int $year):array
    {
        return ['billing'=>(new BillingForecastRepository($this->db))->latestAdopted($area,$year-1),'income'=>(new BillingForecastRepository($this->db,'42100501'))->latestAdopted($area,$year-1),'sales'=>(new BillingForecastRepository($this->db,'41559503'))->latestAdopted($area,$year-1),'movement'=>(new BusinessMovementBudgetRepository($this->db))->versions($area,$year-1,false,1)[0]??null,'advisors'=>(new BusinessAdvisorAllocationRepository($this->db))->versions($area,$year)[0]??null,'control'=>(new BusinessCommercialControlRepository($this->db))->latest($area,$year-1),'collection'=>(new RoleCollectionBudgetRepository($this->db))->versions($area,$year)[0]??null];
    }
    public function plan(int $area,int $year):array
    {
        if($year!==2027)throw new \InvalidArgumentException('Esta conexión está habilitada únicamente para presupuestos aprobados de 2027.');
        $settings=(new R($this->db))->config($area,$year);$catalog=['areas'=>$this->api->request('areas/list')['areas']??[],'types'=>$this->api->request('tipos/list')['tipos']??[],'employees'=>$this->api->request('funcionarios/list')['funcionarios']??[]];
        $sources=$this->sources($area,$year);$groups=DashboardBudgetExportService::groups($sources,$settings,$catalog);return compact('settings','catalog','groups');
    }
    public static function manifest(array $groups,string $destination):array
    {
        if(!in_array($destination,['comercial','administrativo','todos'],true))throw new \InvalidArgumentException('Destino inválido.');
        $rows=[];$blocked=[];$refs=[];$keys=[];$groupCounts=[];
        foreach($groups as$key=>$g){if($destination!=='todos'&&$g['destination']!==$destination)continue;$refs[$key]=$g['hash'];
            if($g['issues']||!$g['rows']){$blocked[$key]=['label'=>$g['label'],'issues'=>$g['issues']?:['No hay metas completas.']];continue;}
            $series=[];foreach($g['rows']as$r){$identity=DashboardBudgetApi::key($r);if(isset($keys[$identity]))throw new \RuntimeException('Dos conjuntos apuntan al mismo registro. No se publicará hasta corregir la vinculación.');$keys[$identity]=true;$seriesIdentity=$r;$seriesIdentity['month']=0;$series[DashboardBudgetApi::key($seriesIdentity)][]=$r;}
            $groupCounts[$key]=count($series);foreach($series as$values){if(count($values)!==12)throw new \RuntimeException('Cada presupuesto debe contener doce meses.');$rows[]=['group'=>$key,'data'=>$values];}
        }
        return ['rows'=>$rows,'blocked'=>$blocked,'group_counts'=>$groupCounts,'group_hashes'=>$refs,'source_hash'=>hash('sha256',json_encode($refs,JSON_THROW_ON_ERROR)),'cursor'=>0,'counts'=>['created'=>0,'updated'=>0,'unchanged'=>0],'verified_groups'=>[],'error'=>''];
    }
    public function start(int $area,int $year,string $destination,string $expected):int
    {
        $manifest=self::manifest($this->plan($area,$year)['groups'],$destination);if(!hash_equals($manifest['source_hash'],$expected))throw new \RuntimeException('Cambió una fuente aprobada o una vinculación. Revisa los nuevos valores antes de actualizar.');
        $repo=new R($this->db);foreach($repo->recent($area,$year)as$run)if($run['destino']===$destination&&in_array($run['estado'],['pending','running'],true)&&$run['payload']['source_hash']===$expected)return(int)$run['id'];
        return$repo->create($area,$year,$destination,$manifest);
    }
    public function step(int $area,int $year,int $id,int $batch=2):array
    {
        $lock='dashboard-budget-sync-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,0) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Ya hay una actualización en curso. No se inició otra.');
        $repo=new R($this->db);
        try{
            $run=$repo->find($area,$year,$id);if(!$run)throw new \InvalidArgumentException('Actualización no encontrada.');
            if(!in_array($run['estado'],['pending','running'],true))return$run;
            $p=$run['payload'];$current=self::manifest($this->plan($area,$year)['groups'],$run['destino']);if(!hash_equals($p['source_hash'],$current['source_hash'])){$p['error']='Cambió la versión aprobada. Las metas restantes no se enviaron; inicia una nueva actualización.';$repo->saveRun($area,$year,$id,'obsolete',$p);return$repo->find($area,$year,$id);}
            for($i=0;$i<max(1,min(4,$batch))&&$p['cursor']<count($p['rows']);$i++){
                $item=$p['rows'][$p['cursor']];$previous=null;$sourceKey=$item['data'][0]['_source']??null;
                if($sourceKey)foreach($repo->recent($area,$year)as$past){foreach(array_slice($past['payload']['rows'],0,$past['payload']['cursor'])as$old){if(($old['data'][0]['_source']??null)===$sourceKey){$previous=$old['data'][0];break 2;}}}
                $result=$this->api->upsert($item['data'],$previous);$p['counts'][$result['action']]++;$p['cursor']++;
                $done=[];foreach(array_slice($p['rows'],0,$p['cursor'])as$r)$done[$r['group']]=($done[$r['group']]??0)+1;
                foreach($done as$group=>$count)if($count===$p['group_counts'][$group]&&!isset($p['verified_groups'][$group]))$p['verified_groups'][$group]=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
                $repo->saveRun($area,$year,$id,'running',$p);
            }
            $finished=$p['cursor']===count($p['rows']);$status=$finished?($p['blocked']?'partial':'success'):'running';if($finished)$p['checked_at']=(new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');$repo->saveRun($area,$year,$id,$status,$p);return$repo->find($area,$year,$id);
        }catch(\Throwable $e){if(isset($p)){$p['error']=$e->getMessage();$repo->saveRun($area,$year,$id,'error',$p);}throw$e;}
        finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
}
