<?php
declare(strict_types=1);
namespace App\Services;

final class SupervisionGoals17
{
    public const RULES=[
        'visitAudit'=>[100,'Visitas descartadas auditadas','Visitas descartadas con verificación independiente sobre visitas descartadas.'],
        'proofAudit'=>[100,'Descartes sin soporte auditados','Descartes sin causa o soporte con verificación independiente sobre todos los que carecen de causa o soporte. Puede incluir visitas.'],
        'sampleAudit'=>[20,'Muestra aleatoria de descartes justificados','Auditar la selección del mes entre descartes justificados con soporte que no sean visitas. Redondear hacia arriba.'],
        'conflictAudit'=>[100,'Contradicciones investigadas','Casos con investigación documentada posterior a la contradicción sobre casos con contradicción.'],
        'recoverAudit'=>[100,'Oportunidades recuperables reasignadas','Casos recuperables con número de tarea posterior sobre casos marcados para recuperar.'],
        'hoursAudit'=>[24,'Plazo de primera revisión','Máximo de horas hábiles entre descarte y primera verificación. Incluye pendientes vencidos.']
    ];

    public static function sample(array $list,string $period,string $line,int $goal):array
    {
        if(!$list['complete'])return [];
        $rank=[];
        foreach($list['rows'] as $r){
            if($r['priority']===3&&($r['eligible']??false))
                $rank[$r['id']]=hash('sha256',$period.'|'.$line.'|'.$r['id']);
        }
        asort($rank);
        return array_slice($rank,0,(int)ceil(count($rank)*$goal/100),true);
    }

    public static function outcome(array $case,array $history,int $cut):array
    {
        $tz=new \DateTimeZone('America/Bogota');
        $stamp=static function($s)use($tz){
            if(!is_string($s)||!preg_match('/^20\d\d-\d\d-\d\d[ T]\d\d:\d\d/',$s))return null;
            try{$d=new \DateTimeImmutable($s,$tz);return $d::getLastErrors()===false?$d->getTimestamp():null;}
            catch(\Throwable){return null;}
        };
        $first=null;$tasks=[];$results=[];
        foreach($history as $h){
            $at=$stamp($h['fecha']);
            if(!$at||$at>$cut)continue;
            $first??=$at;
            $results[$h['resultado']]=true;
            if($h['resultado']==='assigned'&&!empty($h['soporte']))$tasks[$h['soporte']]=$at;
        }
        $reviewed=!!array_intersect(array_keys($results),['confirmed','resolved','recover','conflict']);
        $overturned=isset($results['overturned']);
        $missing=isset($results['assigned'])&&(!$tasks||!isset($case['deals']));
        $deals=[];
        foreach($case['deals']??[] as $d){
            if(!$tasks)break;
            $task=$d['id_tarea']??null;
            $id=$d['id_negocio']??null;
            $at=$stamp($d['fecha_cierre']??null);
            if(!is_scalar($task)||!isset($tasks[$task])||!is_scalar($id)||!$id||!$at||$at<$tasks[$task]||($d['confirmado']??null)!==true){
                $missing=true;continue;
            }
            if($at<=$cut)$deals[(string)$id]=true;
        }
        $hours=CommercialHours::elapsed($stamp($case['discardedAt']??null),$first??$cut);
        return compact('reviewed','overturned','missing','deals','hours');
    }

    public static function impact(array $months):array
    {
        $n=$d=0;$ids=[];$partial=$missing=false;
        foreach($months as $m){
            $partial=$partial||!$m['complete'];
            foreach($m['outcomes'] as $o){
                $n+=(int)$o['overturned'];$d+=(int)$o['reviewed'];
                $ids+=$o['deals'];$missing=$missing||$o['missing'];
            }
        }
        return compact('n','d','partial','missing')+['count'=>count($ids)];
    }

    public static function measure(array $list,array $history,string $month,string $line,array $goals,\DateTimeImmutable $now,?string $asOf=null):array
    {
        $tz=new \DateTimeZone('America/Bogota');
        $cut=min($now->getTimestamp(),(new \DateTimeImmutable(($asOf??$month).'-01',$tz))->modify('+1 month')->getTimestamp()-1);
        $sample=self::sample($list,$month,$line,$goals['sampleAudit']);
        $outcomes=[];$stats=array_fill_keys(array_keys(self::RULES),['n'=>0,'d'=>0,'missing'=>0,'max'=>null,'due'=>0]);
        foreach($list['rows'] as $case){
            $id=$case['id'];
            $first=null;$flags=[];
            foreach($history[$id]??[] as $h){
                $at=(new \DateTimeImmutable($h['fecha'],$tz))->getTimestamp();
                if($at>$cut)continue;
                $result=$h['resultado'];
                $first??=$at;
                if($result==='conflict')unset($flags['investigated']);
                if($result==='recover')unset($flags['assigned']);
                if($result==='overturned')$flags['investigated']=true;
                $flags[$result]=true;
            }
            $outcomes[$id]=self::outcome($case,$history[$id]??[],$cut);
            $reviewed=$outcomes[$id]['reviewed'];
            $sets=[
                'visitAudit'=>[$case['priority']===1,$reviewed],
                'proofAudit'=>[$case['unsupported']??true,$reviewed],
                'sampleAudit'=>[$case['eligible']??false,$reviewed&&isset($sample[$id])],
                'conflictAudit'=>[isset($flags['conflict']),isset($flags['investigated'])],
                'recoverAudit'=>[isset($flags['recover']),isset($flags['assigned'])]
            ];
            foreach($sets as $key=>[$eligible,$done]){
                if(!$eligible)continue;
                $stats[$key]['d']++;
                if($done)$stats[$key]['n']++;
            }
            if($case['priority']===3&&!isset($sample[$id]))continue;
            $hours=$outcomes[$id]['hours'];
            if($hours===null){$stats['hoursAudit']['missing']++;continue;}
            if(!$first&&$hours<=$goals['hoursAudit']){$stats['hoursAudit']['due']++;continue;}
            $stats['hoursAudit']['d']++;
            if($hours<=$goals['hoursAudit'])$stats['hoursAudit']['n']++;
            $stats['hoursAudit']['max']=max($stats['hoursAudit']['max']??0,$hours);
        }
        $complete=$list['complete'];
        foreach($list['rows'] as $r)if(empty($r['classified']))$complete=false;
        return ['outcomes'=>$outcomes,'stats'=>$stats,'complete'=>$complete,'period'=>$month];
    }

    public static function combine(array $months,array $goals):array
    {
        $out=[];
        foreach(self::RULES as $key=>[$default,$label]){
            $n=$d=$missing=$due=$need=0;$worst=null;$partial=false;
            foreach($months as $month){
                $s=$month['stats'][$key];
                $partial=$partial||!$month['complete'];
                $n+=$s['n'];$d+=$s['d'];$missing+=$s['missing'];$due+=$s['due'];
                if($s['max']!==null)$worst=max($worst??0,$s['max']);
                if($key==='sampleAudit')$need+=(int)ceil($s['d']*$goals[$key]/100);
            }
            $hours=$key==='hoursAudit';
            if(!$hours&&$key!=='sampleAudit')$need=(int)ceil($d*$goals[$key]/100);
            $gap=$hours?max(0,($worst??0)-$goals[$key]):max(0,$need-$n);
            $out[$key]=compact('label','n','d','missing','due','worst','partial','gap','hours')+['goal'=>$goals[$key]];
        }
        return $out;
    }
}
