<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\PromotionBoard;

final class Goals18
{
    public const LEAD243=['demand'=>30,'profit'=>25,'speed'=>20,'gap'=>15,'leader'=>10];
    public const LABEL243=['demand'=>'Demanda registrada','profit'=>'Rentabilidad estimada','speed'=>'Velocidad de colocación','gap'=>'Insuficiencia de inventario','leader'=>'Proximidad al líder externo'];
    public const WEIGHTS=['demand'=>'Demanda registrada','gap'=>'Insuficiencia de oferta','loss'=>'Pérdidas por falta de oferta','competition'=>'Competencia','value'=>'Valor por m²','speed'=>'Velocidad de colocación','strategy'=>'Interés estratégico'];
    public const SIGNS=['quick'=>'<','many'=>'≥','high'=>'≥','review'=>'≥','agree'=>'≥','quiet'=>'≥','quoteLimit'=>'≥','notice'=>'≤','sla'=>'≤'];
    public static function stamp(array $rules):string{return hash('sha256',json_encode(PromotionWatch::rules($rules)));}
    public static function recoveryRules(string $line):array
    {
        return [
            'review'=>['Casos revisados',100,'%','Búsquedas revisadas con evidencia sobre las seleccionadas para el ciclo.'],
            'need'=>['Necesidad reconfirmada',$line==='venta'?40:30,'%','Necesidades vigentes confirmadas por el cliente sobre búsquedas revisadas.'],
            'visit'=>['Visitas realizadas sobre necesidades vigentes',60,'%','Búsquedas con visita realizada tras la reactivación sobre necesidades reconfirmadas. Excluya citas canceladas y programadas.'],
            'wins'=>['Negocios recuperados',$line==='venta'?1:7,'unid.','Cierres propios únicos vinculados a la recuperación del primer ciclo. No multiplique por doce. El ingreso recaudado se mide aparte en 1.6.']
        ];
    }

    public static function lights(array $data,int $year,string $line):array
    {
        return ($data['lights18'][$year][$line]??['amber'=>80,'version'=>0])+['auditWeight'=>5,'follow21'=>100,'talk21'=>70,'budget21'=>90,'justified17'=>100,'unreviewed17'=>0]+array_map(static fn($rule)=>$rule[0],SupervisionGoals17::RULES);
    }
    public static function revise(array $data,int $year,string $line,array $fields,int $actor):array
    {
        if($actor<=0||$year<2027||!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        $record=self::lights($data,$year,$line);
        $amber=filter_var($fields['amber']??null,FILTER_VALIDATE_INT);
        $goal=filter_var($fields['follow21']??$record['follow21'],FILTER_VALIDATE_INT);
        $weight=filter_var($fields['auditWeight']??$record['auditWeight'],FILTER_VALIDATE_INT);
        if($weight===false||$weight<0||$weight>100)throw new \InvalidArgumentException();
        $stages=['auditWeight'=>$weight];
        foreach(SupervisionGoals17::RULES as $field=>$rule){
            $value=filter_var($fields[$field]??$record[$field],FILTER_VALIDATE_INT);
            if($value<1||$value>($field==='hoursAudit'?720:100))throw new \InvalidArgumentException();
            $stages[$field]=$value;
        }
        foreach(['talk21','budget21','justified17','unreviewed17'] as $field){
            $value=filter_var($fields[$field]??$record[$field],FILTER_VALIDATE_INT);
            if($value===false||$value<($field==='unreviewed17'?0:1)||$value>100)throw new \InvalidArgumentException();
            $stages[$field]=$value;
        }
        if($goal<1||$goal>100)throw new \InvalidArgumentException();
        if($amber<1||$amber>99||($fields['version']??null)!==(string)$record['version'])throw new \InvalidArgumentException();
        $data['lights18'][$year][$line]=$stages+['amber'=>$amber,'follow21'=>$goal,'actor'=>$actor,'version'=>$record['version']+1,'updated'=>date('c')];
        return $data;
    }
    public static function catalog(array $d,int $y,string $op,int $month,bool $editing=false):array
    {
        $out=[];
        $add=static function($group,$name,$sign,$value,$unit,$target,$status='Referencia',$set='',$field='',$help='')use(&$out,$editing){
            $out[]=[$group,$name,$sign,$value,$unit,$target,$value===null?'Pendiente':$status,...($editing?[$set,$field,$help]:[])];
        };
        $state=static fn($r)=>empty($r['version'])?'Propuesta':'Guardada';
        $l=self::lights($d,$y,$op);
        foreach(SupervisionGoals17::RULES as $field=>[$default,$label,$help]){
            $hours=$field==='hoursAudit';
            $add('Supervisión · Auditoría de descartes',$label,$hours?'≤':'≥',$l[$field],$hours?'h hábiles':'%','lights',isset($d['lights18'][$y][$op][$field])?'Guardada':'Propuesta','','',$help);
        }
        $add('Consultores · Auditorías','Peso simulado sobre el incentivo variable','=', $l['auditWeight'],'%','lights',isset($d['lights18'][$y][$op]['auditWeight'])?'Guardada':'Propuesta','','','Solo decisiones con explicación y evidencia. No liquida pagos.');
        $add('1.7 y 2.1.5 · Todos los medios','Descartes justificados','≥',$l['justified17'],'%','lights',$state($l),'','','Descartes con causa, soporte y aprobación exigible sobre descartes evaluables.');
        $add('1.7 y 2.1.5 · Todos los medios','Solicitudes de visita descartadas sin revisión de Supervisión','≤',$l['unreviewed17'],'%','lights',$state($l),'','','Visitas descartadas sin revisión documentada sobre solicitudes de visita descartadas.');
        $add('2.1.5 Calidad de la información','Gestión de solicitudes pendientes de confirmación','≥',$l['follow21'],'%','lights',$state($l),'','','Solicitudes por confirmar con intento humano documentado en el mes ÷ solicitudes por confirmar del mes × 100.');
        $add('2.1.5 Calidad de la información','Conversaciones efectivas sobre intentos','≥',$l['talk21'],'%','lights',$state($l),'','','Solicitudes con respuesta efectiva tras intentar contacto ÷ solicitudes con intento × 100.');
        $add('2.1.5 Calidad de la información','Presupuestos confirmados sobre conversaciones','≥',$l['budget21'],'%','lights',$state($l),'','','Conversaciones con presupuesto válido y conciliado ÷ conversaciones efectivas × 100.');
        $add('1.6 Programas','Inicio del amarillo · cumplimiento','≥',$l['amber'],'%','lights',$state($l));
        $add('1.6 Programas','Inicio del verde · cumplimiento','≥',100,'%','lights','Regla');
        $add('Plan y seguimiento','Compromisos vencidos de empresa','≤',0,'tareas','lights','Regla','','','Tareas abiertas después del plazo. Las que siguen dentro del plazo se muestran en seguimiento.');
        $p=Programs16::report($d,$y,$op);
        foreach(Programs16::LIST as $id=>[$g,$title,$unit]){
            $v=$p['rows'][$id][$month]['goal']??null;
            $add('1.6 Programas',$title.' · mes '.$month,'≥',$v??($id==='social'?($p['social'][$month]??null):($p['monthly'][$month][$id]??$p['defaults'][$id]??null)),$unit==='n'?'unid.':$unit,'todos16',$v===null?'Referencia':'Guardada','program.'.$id,'goal',Programs16::LIST[$id][4]);
        }
        $social=$d['social454'][$y][$op]??[];
        foreach($social['values']??SocialGoals454::values($y,$op) as $name=>$row)
            foreach(SocialGoals454::FIELDS as $k=>$label)$add('1.6.2 Redes',$name.' · '.$label,'≥',$row[$k]??null,in_array($k,['quality','conversion'])?'%':'al año','kpi454',$state($social),'social454',$name.'.'.$k);
        foreach($social['business']??SocialGoals454::business($y) as $k=>$v)
            $add('1.6.2 Redes','LinkedIn · '.SocialGoals454::BUSINESS[$k],'≥',$v,$k==='posts'?'al mes':'T1','kpi454',isset($social['business'])?$state($social):'Propuesta','social454','LinkedIn.'.$k);
        $g=$d['goals313'][$y][$op]??[];
        $values=($g['values']??[])+InventoryAvailability::period($op,$y,$month);
        foreach(InventoryAvailability::RULES+InventoryAvailability::OWNER_RULES+InventoryAvailability::QUALITY_RULES+PromotionWatch::PREVENTION as $key=>$rule)
            $add('1.6.3 Disponibilidad y prevención',$rule[0],'≥',$values[$key],'%','kpi313',isset($g['values'][$key])?$state($g):'Propuesta','goals313',$key,isset(PromotionWatch::PREVENTION[$key])?$rule[3].' '.$rule[2]:$rule[2].' '.$rule[1]);
        if($y===2027){
            $mix=$d['mix31'][$y][$op]??[];
            $mixValues=$mix['values']??InventoryMix::proposal($op,$month);
            foreach(InventoryMix::GROUPS as $k=>$labels)foreach($labels as $i=>$label)
                $add('1.6.3 Composición',($k==='stratum'?'Estrato de vivienda · ':'').$label,'Objetivo',$mixValues[$k][$i],'%','objetivos163',$state($mix),'mix31',$k.'.'.$i);
            $val=$d['value314'][$y][$op]??[];
            foreach($val['values']??InventoryValue::proposal($op) as $key=>$numbers)foreach($numbers as $i=>$n)
                $add('1.6.3 Valor',implode(' · ',InventoryValue::SEGMENTS[$key]).' · '.InventoryValue::METRICS[$i],$i===3?'≤':'Objetivo',$n,$i===3?'%':'COP','objetivos163',$state($val),'value314',$key.'.'.$i);
            $rot=$d['rotation317'][$y][$op]??[];
            foreach(['speed'=>'Reducir plazo medio de salida','reduce'=>'Reducir proporción envejecida'] as $k=>$name)
                $add('1.6.3 Rotación',$name,'≥',$rot['values'][$k]??($k==='speed'?10:20),'% relativo','objetivos163',$state($rot),'rotation317',$k);
            $pri=$d['priorityGoals'][$y][$op]??[];
            foreach($pri['values']??InventoryPriorities::goals($op) as $key=>$n){
                [$profile,$metric]=explode('_',$key);
                $name=match($profile){'office'=>'Oficinas','warehouse'=>'Bodegas',default=>InventoryPriorities::ACTIONS[$profile][1]};
                $add('1.6.3 Perfiles',$name,$metric==='days'?'≤':'≥',$n,['days'=>'días','count'=>'cotizables','rate'=>'COP/m²'][$metric],'kpi314',$state($pri),'priorityGoals',$key);
            }
            foreach(AdvisorQualityGoals::RULES as $k=>[$label,,$sense,$unit,$default]){
                $a=$d['advisorQuality'][2027][$op]??[];
                $add('Consultores · Calidad',$label,$sense==='Máximo'?'≤':'≥',$a['values'][$k]??$default,$unit,'consultores',$state($a),'advisorQuality',$k,AdvisorQualityGoals::RULES[$k][1]);
            }
        }
        $territory=PromotionBoard::territoryRates($d,$y,$op);
        foreach(['small'=>'Hasta 30 referencias','medium'=>'31 a 100 referencias','large'=>'Más de 100 referencias','close'=>'Cierres propios por 100 cotizables en 12 meses'] as $k=>$label)
            $add('1.4.3 Penetración',$label,'≥',$territory['values'][$k],$k==='close'?'%':'% sobre líder','objetivos163',$state($territory),'territory42',$k);
        $pilot=$d['pilot24'][$y][$op]??[];
        $v=($pilot['values']??[])+MarketPilot::goals($op);
        foreach(MarketPilot::FIELDS as $k=>[$label])if(array_key_exists($k,$v))
            $add('1.6.4 Campañas',$label,match($k){'cost'=>'≤','days'=>'Duración',default=>'≥'},$v[$k],'','pilot24',$state($pilot),'pilot24',$k);
        if($op==='arriendo')foreach(MarketPilot::LEASE_TARGETS as $k=>[$label])foreach([1=>'Mínimo',2=>'Objetivo',3=>'Superior'] as $j=>$level)
            $add('1.6.4 Campañas',$label.' · '.$level,str_starts_with($k,'days')?'≤':'≥',$v[$k.'_'.$j],'','pilot24',$state($pilot),'pilot24',$k.'_'.$j);
        foreach(MarketUnmet::CONTROLS as $i=>[$name,$goal])$add('1.6.5 Cierres',$name,$i===2?'≤':'≥',(float)filter_var($goal,FILTER_SANITIZE_NUMBER_INT),'%','control23','Regla');
        foreach(PortalReview::MEDIA as $i=>$name){
            $disc=DiscardGoals::get($d['discardGoal'][$y][$op][$i]??[],$op,$y,$i);
            foreach(DiscardGoals::RULES as $key=>[$label,$sense,$unit])
                $add('1.7 Descartes',$name.' · '.$label,$sense==='Máximo'?'≤':'≥',$disc['values'][$key],$unit,'kpi-descartes',$state($disc),'discard.'.$i,$key,DiscardGoals::RULES[$key][3]??'Meses que cumplen el límite de descarte ÷ meses evaluables × 100.');
            foreach(['green'=>'verde','amber'=>'amarillo'] as $key=>$color)$add('1.7 Descartes',$name.' · Constancia '.$color,'≥',$disc['values'][$key],'%','kpi-descartes',$state($disc),'discard.'.$i,$key,DiscardGoals::RULES[$key][3]??'Meses que cumplen el límite de descarte ÷ meses evaluables × 100.');
        }
        $cfg=CompetitionNeeds::settings($d,$op);
        $add('4.7 Prioridades','Perfiles por semana','Cupo',$cfg['capacity'],'perfiles','weekly',$state($cfg));
        foreach(self::WEIGHTS as $k=>$label)$add('4.7 Prioridades',$label,'Peso',$cfg['weights'][$k],'%','weekly',$state($cfg));
        foreach(PromotionWatch::RULES as $k=>[$label,$default])
            $add('Alertas compartidas',$label,self::SIGNS[$k]??'Plazo',$d['rules'][$k]??$default,in_array($k,['many','high','quoteLimit'])?'casos':'días','alerts','Vigente');
        if($y>=2027){
            $pilot=$d['recovery234'][$y][$op]??[];
            foreach(self::recoveryRules($op) as $key=>[$title,$default,$unit,$help]){
                $add('2.3.4.4 Recuperación · primer ciclo',$title,'≥',$pilot['values'][$key]??$default,$unit,'program',isset($pilot['values'][$key])?'Guardada':'Propuesta','recovery234',$key,$help);
            }
        }
        Registry18::extend($add,$y,$op);
        if($y>=2027){
            $record=$d['lead243'][$y][$op]??[];
            foreach(self::LABEL243 as $key=>$title)
                $add('2.4.3.5 Liderazgo rentable',$title,'Peso',$record['values'][$key]??self::LEAD243[$key],'%','weights',$state($record),'lead243',$key);
        }
        return $out;
    }
}
