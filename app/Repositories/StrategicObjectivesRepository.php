<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Services\{StrategicObjectivesService as Objectives,BudgetAccountMatrixService};

final class StrategicObjectivesRepository
{
    public function __construct(private \mysqli $db){}
    public function snapshot(int $area,int $year):array
    {
        if(!$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_objetivos_seguimiento'")->num_rows)return ['id'=>0,'data'=>[]];
        $s=$this->db->prepare('SELECT id,contenido,created_at FROM finanzas_objetivos_seguimiento WHERE area_id=? AND target_year=? ORDER BY id DESC LIMIT 1');$s->bind_param('ii',$area,$year);$s->execute();$r=$s->get_result()->fetch_assoc();$s->close();if(!$r)return ['id'=>0,'data'=>[]];$r['data']=json_decode($r['contenido'],true,64,JSON_THROW_ON_ERROR);unset($r['contenido']);return$r;
    }
    /** Only this module's manual objectives and annotations; never writes a source account. */
    public function save(int $area,int $year,array $data,int $expected):int
    {
        $data=Objectives::validateManual($data,$year);
        $this->db->query('CREATE TABLE IF NOT EXISTS finanzas_objetivos_seguimiento(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,area_id INT NOT NULL,target_year INT NOT NULL,contenido LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX scope(area_id,target_year,id))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $lock='strategic-objectives-'.$area.'-'.$year;$s=$this->db->prepare('SELECT GET_LOCK(?,5) ok');$s->bind_param('s',$lock);$s->execute();$ok=(int)$s->get_result()->fetch_assoc()['ok'];$s->close();if($ok!==1)throw new \RuntimeException('Otro analista está guardando.');
        try{if((int)$this->snapshot($area,$year)['id']!==$expected)throw new \RuntimeException('Hay una versión más reciente. Conserva tus datos y actualiza antes de guardar.');$json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$s=$this->db->prepare('INSERT INTO finanzas_objetivos_seguimiento(area_id,target_year,contenido) VALUES(?,?,?)');$s->bind_param('iis',$area,$year,$json);$s->execute();$id=(int)$s->insert_id;$s->close();return$id;}finally{$s=$this->db->prepare('SELECT RELEASE_LOCK(?)');$s->bind_param('s',$lock);$s->execute();$s->close();}
    }
    public function sources(int $area,int $year,array $snapshot):array
    {
        $catalog=Objectives::catalog();$out=[];foreach($catalog as$id=>$meta)foreach([$year-1,$year]as$y){$out[$id][$y]=Objectives::blank();$out[$id][$y]['issue']=$meta['issue']??'';}
        // Read original history once, using consolidated records only. Do not add employee totals.
        $s=$this->db->prepare('SELECT * FROM finanzas_otros_indicadores_mensual WHERE periodo_anio IN (?,?) AND COALESCE(funcionario_id,0)=0 ORDER BY id DESC');$base=$year-1;$s->bind_param('ii',$base,$year);$s->execute();$seen=[];
        foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r){$key=implode('|',[$r['area_id'],$r['periodo_anio'],$r['periodo_mes'],$r['indicador']]);if(isset($seen[$key]))continue;$seen[$key]=true;
            foreach($catalog as$id=>$meta)if(($meta['indicator']??'')===$r['indicador']&&(int)$r['area_id']===(($meta['indicator_area']??1)===1?$area:3)){
                $y=(int)$r['periodo_anio'];$m=(int)$r['periodo_mes'];if($m<1||$m>12)continue;$cell=&$out[$id][$y];$cell['budget'][$m]=(float)$r['presupuesto'];
                $closed=$m<=Objectives::closedMonth($y);$end=(new \DateTimeImmutable("$y-$m-01"))->modify('first day of next month')->format('Y-m-d');
                $cell['actual'][$m]=$closed&&((float)$r['resultado']!=0||substr($r['updated_at'],0,10)>=$end)?(float)$r['resultado']:null;
                $cell['source']='Indicadores mensuales consolidados · '.$r['indicador'];$cell['updated_at']=max($cell['updated_at']??'',$r['updated_at']);unset($cell);
            }
        }$s->close();
        // Original P&G: zero placeholders do not establish that a result was uploaded.
        $hasAbsence=$this->db->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finanzas_resultado_ausencias'")->num_rows>0;
        $presence=$hasAbsence?'NOT EXISTS(SELECT 1 FROM finanzas_resultado_ausencias a WHERE a.catalogo_id=m.catalogo_id AND a.anio=m.anio AND a.mes=m.mes AND m.updated_at<=a.created_at)':'1';
        $s=$this->db->prepare("SELECT c.cuenta_aux,m.anio,m.mes,m.presupuesto,m.resultado,m.updated_at,$presence actual_present,NOT EXISTS(SELECT 1 FROM cuentas_catalogo child WHERE child.area_id=c.area_id AND child.activo=1 AND child.cuenta_aux LIKE CONCAT(c.cuenta_aux,'%') AND child.cuenta_aux<>c.cuenta_aux) leaf FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND c.activo=1 AND m.anio IN (?,?) ORDER BY m.id");$s->bind_param('iii',$area,$base,$year);$s->execute();$parts=[];
        foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$r)foreach($catalog as$id=>$meta)if(isset($meta['code'])&&($meta['code']===$r['cuenta_aux']||($meta['code']==='5105'&&(int)$r['leaf']===1&&str_starts_with($r['cuenta_aux'],'5105')))){
            $y=(int)$r['anio'];$m=(int)$r['mes'];if($m<1||$m>12)continue;$parts[$id][$y][$m][]=$r;
        }$s->close();
        foreach($parts as$id=>$years)foreach($years as$y=>$months){$anyBudget=false;foreach($months as$rows)foreach($rows as$r)if((float)$r['presupuesto']!=0)$anyBudget=true;
            foreach($months as$m=>$rows){$b=0.;$a=0.;$complete=true;$stamp='';foreach($rows as$r){$b+=(float)$r['presupuesto'];$end=(new \DateTimeImmutable("$y-$m-01"))->modify('first day of next month')->format('Y-m-d');if(!(int)$r['actual_present']||((float)$r['resultado']==0&&substr($r['updated_at'],0,10)<$end))$complete=false;else$a+=(float)$r['resultado'];$stamp=max($stamp,$r['updated_at']);}
                $out[$id][$y]['budget'][$m]=$anyBudget?$b:null;$out[$id][$y]['actual'][$m]=$complete&&$m<=Objectives::closedMonth((int)$y)?$a:null;$out[$id][$y]['source']='P&G mensual · '.$catalog[$id]['code'].($id==='payroll'?' · solo auxiliares, sin sumar cuentas padre':'');$out[$id][$y]['updated_at']=max($out[$id][$y]['updated_at']??'',$stamp);
            }
        }
        $matrix=(new BudgetAccountMatrixService())->build((new FinancialProjectionRepository($this->db))->catalog($area),(new AccountMatrixReadRepository($this->db))->rules($area),(new MonthlyPayrollRepository($this->db))->latestByYear($area,$year),$year,(new BudgetAccountAnalysisRepository($this->db))->latestByYear($area,$year),(new BillingForecastRepository($this->db))->adoptedByYear($area,$base),(new BusinessAdvisorAllocationRepository($this->db))->latestPayrollApplied($area,$year));
        foreach($matrix['groups']as$g)foreach($g['rows']as$r)foreach($catalog as$id=>$meta)if(($meta['code']??null)===(string)$r['code']){
            $out[$id][$year]['budget']=array_map(static fn($v)=>$v['value'],$r['months']);$out[$id][$year]['budget_known']=array_map(static fn($v)=>$v['known'],$r['months']);$out[$id][$year]['source']='Presupuesto guardado · cuenta '.$r['code'];$out[$id][$year]['issue']='';
        }
        $billing=(new BillingForecastRepository($this->db))->latestAdopted($area,$base);
        if($billing){$out['billing'][$year]['budget']=$billing['calculation']['selected']['budget_months']??$billing['calculation']['selected']['months'];$out['billing'][$year]['source']='1380 · presupuesto aprobado, versión '.$billing['id'];$out['billing'][$year]['updated_at']=$billing['created_at'];}
        $movement=(new BusinessMovementBudgetRepository($this->db))->adopted($area,$base);
        if($movement)foreach(['entries','exits']as$flow)foreach(['count','canon']as$field){$id=$flow.'_'.$field;$out[$id][$year]['budget']=$movement['calculation']['flows'][$flow]['selected']['months_'.$field]??array_fill(1,12,null);$out[$id][$year]['source']='Escenario aprobado de negocios · versión '.$movement['id'];$out[$id][$year]['updated_at']=$movement['created_at'];}
        $sales=(new BillingForecastRepository($this->db,'41559503'))->latestAdopted($area,$base);$advisors=$sales['plan']['sales_commission_budget']['advisors']??[];
        if($advisors){$values=array_fill(1,12,0.);foreach($advisors as$a)for($m=1;$m<=12;$m++){$v=$a['months'][$m]['sales']??null;$values[$m]=$values[$m]!==null&&is_numeric($v)?$values[$m]+(float)$v:null;}$out['sales_value'][$year]['budget']=$values;$out['sales_value'][$year]['source']='Metas de venta aprobadas · versión '.$sales['id'];$out['sales_value'][$year]['updated_at']=$sales['created_at'];}
        // Collection proposals are not approved just by being displayed in this summary.
        foreach(['collections','first_cut','portfolio']as$id){$out[$id][$year]['budget']=array_fill(1,12,null);$out[$id][$year]['source']='Presupuesto de cartera y recaudo · base por confirmar';$out[$id][$year]['issue']='Presupuesto de recaudo/cartera provisional: revisar y confirmar la base en su módulo de origen.';}
        foreach([$base,$year]as$y){$out['net_contracts'][$y]['source']='Derivado: nuevos arriendos − desocupaciones';foreach(['budget','actual']as$kind)for($m=1;$m<=12;$m++){$a=$out['entries_count'][$y][$kind][$m];$b=$out['exits_count'][$y][$kind][$m];$out['net_contracts'][$y][$kind][$m]=$a!==null&&$b!==null?$a-$b:null;}}
        foreach($catalog as$id=>$meta){$manual=$snapshot['data'][$id]??[];if($meta['source']==='manual')foreach([$base,$year]as$y){$out[$id][$y]=array_replace(Objectives::blank(),$manual[$y]??[]);$out[$id][$y]['source']='Seguimiento estratégico · registro manual';$out[$id][$y]['updated_at']=$snapshot['created_at']??null;}foreach([$base,$year]as$y)for($m=Objectives::closedMonth($y)+1;$m<=12;$m++)$out[$id][$y]['actual'][$m]=null;}
        // Financial database TIMESTAMP values are stored/read in UTC; display Colombia explicitly.
        foreach($out as&$years)foreach($years as&$cell)if($cell['updated_at'])$cell['updated_at']=(new \DateTimeImmutable($cell['updated_at'],new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('America/Bogota'))->format('Y-m-d H:i:s');unset($years,$cell);
        return $out;
    }
}
