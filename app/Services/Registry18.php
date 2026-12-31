<?php
declare(strict_types=1);
namespace App\Services;

final class Registry18
{
    public const AREAS=['Parque Heredia'=>[26,21],'Manga'=>[196,176],'Castillogrande'=>[24,24]];
    public const DAYS=20;
    public const LOCATION=['Demanda'=>50,'Cierres propios'=>30,'Brecha'=>20];
    public const SOCIAL=[
        'Instagram'=>[[1,'reel','por semana'],[2,'historias','por semana']],
        'Facebook'=>[[2,'publicaciones','por semana']],
        'YouTube'=>[[1,'recorrido','semanal'],[1,'guía','mensual']],
        'TikTok'=>[[1,'video','semanal']],
        'LinkedIn'=>[[2,'publicaciones','al mes']]
    ];
    public static function frequency(string $name):string
    {
        return implode(' y ',array_map(static fn($r)=>implode(' ',$r),self::SOCIAL[$name]));
    }
    public static function section(array $row):string
    {
        [$group,$name,$sign,,,$dest]=$row;
        if($sign==='Peso'||$dest==='weekly'||str_starts_with($group,'1.4.3'))return 'weights';
        if(in_array($dest,['lights','alerts','kpi-descartes','limits','consultores','control23'],true))return 'limits';
        if(in_array($dest,['todos16','kpi454','pilot24','program'],true))return 'program';
        return 'commercial';
    }
    public static function approve(array $data,int $year,string $line,int $month,int $actor,string $hash):array
    {
        if($actor<1||$year<2027||$month<1||$month>12||!in_array($line,['arriendo','venta'],true)
            ||!hash_equals(self::stamp(Goals18::catalog($data,$year,$line,$month)),$hash))throw new \InvalidArgumentException();
        $prior=$data['approval18'][$year][$line][$month]??[];
        if(($prior['hash']??'')===$hash)return $data;
        $data['approval18'][$year][$line][$month]=compact('hash','actor')+['updated'=>date('c'),'version'=>1+($prior['version']??0)];
        return $data;
    }
    public static function stamp(array $rows):string{return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));}
    public const SOURCES=[
        'lights18'=>'Semáforos','priority47'=>'4.7 Prioridades','rules'=>'Alertas compartidas',
        'goals313'=>'Disponibilidad','mix31'=>'Composición','rotation317'=>'Rotación','value314'=>'Valor',
        'lead243'=>'Liderazgo rentable 2.4.3.5','priorityGoals'=>'Perfiles','pilot24'=>'Campañas','recovery234'=>'Recuperación 2.3.4.4','social454'=>'Redes','advisorQuality'=>'Calidad',
        'territory42'=>'Penetración','discardGoal'=>'Descartes','programs16'=>'Programas','approval18'=>'Revisión aprobada'
    ];
    public static function audit(array $before,array $after):array
    {
        foreach(self::SOURCES as $key=>$label){
            if(($before[$key]??[])===($after[$key]??[]))continue;
            $scope=static fn($d)=>match($key){
                'rules'=>[0=>['ambas'=>$d[$key]??[]]],'priority47'=>[0=>$d[$key]??[]],default=>$d[$key]??[]
            };
            $old=$scope($before);
            foreach($scope($after) as $year=>$operations)foreach($operations as $line=>$item){
                self::record($after,$key,$year,$line,$old[$year][$line]??[],$item,'');
            }
        }
        return $after;
    }
    private static function record(&$after,$key,$year,$line,$prev,$next,$path):void
    {
        if($prev===$next)return;
        if($key!=='rules'&&!isset($next['version'])){
            foreach($next as $id=>$v)if(is_array($v))self::record($after,$key,$year,$line,$prev[$id]??[],$v,trim($path.' '.$id));
            return;
        }
        $fields=['values','weights','controls','rate','capacity','business','amber','goal','hash'];
        $clean=static fn($r)=>$key==='rules'?$r:array_intersect_key($r,array_flip($fields));
        $from=$clean($prev);$to=$clean($next);
        if($from===$to)return;
        $after['history18'][]=['at'=>date('c'),'actor'=>$next['actor']??$after['configuredBy']??0,
            'version'=>$next['version']??null]+compact('key','year','line','path','from','to');
    }
    public static function extend(callable $add,int $y,string $op):void
    {
        if($y===2027){
            if($op==='arriendo'){
                $plan=PromotionScore::demandPilot($y);
                foreach(['qualified'=>'Propietarios calificados','captures'=>'Captaciones'] as $key=>$title)
                    $add('1.1 Propietarios',$title,'≥',$plan['annual'][$key],'al año','annual','Propuesta');
                foreach(['monthly'=>'Calificados','captures'=>'Captaciones','quality'=>'Calidad'] as $key=>$title)
                    $add('1.1 Piloto incluido en la meta anual',$title,'≥',$plan[$key],$key==='quality'?'%':'al mes','annual','Propuesta');
            }
            foreach(PortalReview::MEDIA as $i=>$portal)
                $add('1.7 Seguimiento',$portal.' · Hito T1 sin cambiar el límite anual','≤',DiscardGoals::FIRST[$op][$i],'%','limits','Propuesta');
            foreach(self::SOCIAL as $name=>$items)if($name!=='LinkedIn')foreach($items as [$n,$kind,$unit])
                $add('4.5.4 Frecuencia',$name.' · '.$kind,'≥',$n,$unit,'program','Propuesta');
            $base=array_sum(array_column(self::AREAS,1));
            foreach([['Base a revisar',$base,'fichas'],['Cobertura mínima',95,'%'],['Ritmo diario',ceil($base/self::DAYS),'fichas'],['Efectividad',85,'%']] as [$title,$n,$unit])
                $add('1.6 Club PPH · conjunto',$title,'≥',$n,$unit,'program','Propuesta');
            $add('1.6 Fachadas','Retoques solicitados · recuperación','≥',85,'%','program','Propuesta');
            $add('1.6 Fachadas','Retoques solicitados · cierre','≥',90,'%','program','Propuesta');
            foreach([85,90,95] as $i=>$n)$add('2.1 Calidad tras validar la API','Completitud · etapa '.($i+1),'≥',$n,'%','limits','Propuesta');
        }
        $add('1.3 Portales','Uso de cupos simultáneos con fichas vigentes','≥',100,'%','annual','Propuesta');
        foreach(self::LOCATION as $title=>$n)
            $add('1.4.3 Selección mensual',$title,'Peso',$n,'%','method','Regla');
        $add('1.4.3 Selección mensual','Barrios prioritarios','Cupo',5,'al mes','method','Regla');
        foreach([2=>'Verde',5=>'Amarillo'] as $n=>$level)$add('3.1 Mezcla',$level.' · desviación absoluta','≤',$n,'puntos','limits','Regla');
        foreach([['Comparables','≥',3,'fichas'],['Área mínima','≥',80,'%'],['Área máxima','≤',120,'%'],['Alerta de precio · desviación','>',15,'%']] as [$title,$s,$n,$unit])
            $add('3.4 Valoración',$title,$s,$n,$unit,'limits','Regla');
        $add('4.2 Presencia','Liderazgo observado','≥',50,'%','limits','Regla');
        $add('4.2 Presencia','Muestra mínima','≥',5,'fichas','limits','Regla');
        foreach([30,60,90,180] as $n)$add('5.2.3 Retiros','Seguimiento autorizado · día '.$n,'Plazo',$n,'días','program','Referencia');
        $add('Plan y seguimiento','Procesos con evidencia · equipo','≥',100,'%','program','Referencia');
    }
}
