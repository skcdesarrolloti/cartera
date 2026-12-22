<?php
declare(strict_types=1);
namespace App\Services;

final class OwnerReportPdf
{
    public static function render(array $a):string
    {
        $navy='0.045 0.17 0.28';$green='0 0.42 0.38';$gray='0.25 0.36 0.44';$white='1 1 1';$mint='0.53 0.95 0.82';
        $page='';
        $box=static function($x,$top,$width,$height,$color)use(&$page){
            $page.="$color rg $x ".(842-$top-$height)." $width $height re f\n";
        };
        $text=static function($x,$top,$s,$size=15,$bold=false,$color=null,$width=531)use(&$page,$navy){
            $s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',(string)$s);
            $length=0;
            foreach(str_split($s) as $char)$length+=str_contains(" .,:iljt'|",$char)?.31:(str_contains('MWmw@%',$char)?.93:(str_contains('fr()/-',$char)?.39:(ctype_upper($char)?.73:.57)));
            $size=min($size,floor($width/max(1,$length)*10)/10);
            $s=strtr($s,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']);
            $page.=($color??$navy).' rg BT /'.($bold?'F2':'F1')." $size Tf $x ".(842-$top)." Td ($s) Tj ET\n";
        };
        $date=static fn($d)=>implode('/',array_reverse(explode('-',$d)));
        $money=static fn($v)=>'$'.number_format($v,0,',','.');
        $today=$a['today'];
        $box(0,0,595,163,$navy);
        $text(30,32,'SKC    /    SUCASA INMOBILIARIA',14,true,$mint);
        $text(440,32,'Corte '.$date($today),13,true,$white,130);
        $text(30,65,'INFORME DE PROMOCIÓN     /     '.strtoupper($a['mode']).'     /     #'.$a['code'],13,true,$white);
        $text(29,102,$a['tipo'].' en '.$a['barrio'],30,true,$white);
        $attributes=[];
        foreach(['area'=>'m²','habitaciones'=>'hab.','banos'=>'baños'] as $k=>$unit)if(isset($a[$k]))$attributes[]=str_replace('.',',',(string)$a[$k]).' '.$unit;
        $text(30,130,implode('    ·    ',$attributes),15,false,$white);
        $box(28,145,539,44,'0.86 0.96 0.93');
        $prices=[];
        if($a['mode']!=='venta')$prices[]='Canon mensual   '.$money($a['canon']);
        if($a['mode']!=='arriendo')$prices[]='Venta   '.$money($a['venta']);
        $text(42,173,implode('    /    ',$prices).' COP',19,true,$green,510);
        $text(30,222,'¿Cómo va la promoción?',22,true);
        $text(30,244,'Actividad registrada del '.$date($a['desde']).' al '.$date($today),14,false,$gray);
        $extra=[];
        foreach(OwnerReport::METRICS as $k=>$label){
            if($k==='llamadas')continue;
            if(in_array($k,['casos','cotizaciones','contratos'],true)){
                $x=30+181*array_search($k,['casos','cotizaciones','contratos'],true);
                $box($x,260,172,74,'0.93 0.96 0.98');
                $text($x+12,293,$a[$k]??'Sin dato',isset($a[$k])?26:16,true,$green);
                $text($x+12,318,$label,15,true,$navy,150);
            }elseif(isset($a[$k]))$extra[]=$label.' '.$a[$k];
        }
        if($a['web']==='si')array_unshift($extra,'Publicado en la web de SKC');
        if(!isset($a['portales']))$extra[]='Portales por verificar';
        foreach(array_chunk($extra,3) as $j=>$row)$text(30,355+17*$j,implode('    ·    ',$row),13,false,$gray);
        if(isset($a['llamadas']))$text(30,406,'Llamadas o interesados al '.$date($a['historyDay']).' · '.$a['llamadas'].($a['llamadas']===1?' registro.':' registros.').' Una persona puede figurar varias veces.',12,true,$green);
        $due=$a['due'];$last=$a['last'];
        $late=InventoryStrategy::elapsed($due,$today);
        $left=InventoryStrategy::elapsed($today,$due);
        $days=$late??$left;
        $status=$days===0?'La revisión vence hoy':$days.($days===1?' día':' días').($late!==null?' de retraso en la revisión':' para la revisión');
        $text(30,427,$status,19,true);
        if($last){
            $age=InventoryStrategy::elapsed($last,$today);
            $term=InventoryStrategy::elapsed($last,$due);
            $box(30,441,535,10,$late?'0.93 0.66 0.25':'0.84 0.9 0.92');
            $box(30,441,(int)round(535*min($age,$term)/max($term,$age)),10,$green);
            $text(30,472,(($a['base']??'')==='publicacion'?'Publicación ':'Actualización ').$date($last).'   ·   '.$age.' días transcurridos',13,true,$green,310);
        }
        $text(359,472,'Revisión '.$date($due),13,true,$gray,199);
        $text(30,510,'Nuestra lectura',20,true,$green);
        $reading=match(true){
            $a['contratos']>0=>['Hay contratos vinculados en este período. Antes de continuar,','revisemos juntos la disponibilidad y las condiciones vigentes.'],
            $a['postergados']>0&&$a['cotizaciones']===0=>[$a['postergados']===1?'Hay un caso postergado y no se registran cotizaciones.':'Hay casos postergados y no se registran cotizaciones.','Conviene retomar el contacto y verificar qué frenó el proceso.'],
            $a['cotizaciones']>0=>['La propiedad ya generó cotizaciones. Revisemos con los interesados','qué condiciones facilitarían una visita o una decisión.'],
            $a['casos']===0=>['No hay casos registrados en el período. Verifiquemos la visibilidad','del anuncio y que todas las consultas se estén registrando.'],
            $a['casos']>0=>['El inmueble despertó interés. Proponemos revisar las consultas','y confirmar qué condiciones ayudarían a concretar una visita.'],
            default=>['Aún faltan datos para valorar el alcance de la promoción.','Verifiquemos la difusión y las condiciones antes de ajustar el precio.']
        };
        foreach($reading as $j=>$line)$text(30,536+$j*20,$line,16);
        $text(30,598,'Qué proponemos para los próximos 15 días',20,true);
        $plan=$a['contratos']>0?['Confirmar si el contrato corresponde a la promoción actual.','Acordar si mantenemos el anuncio o solicitamos su retiro.']:
          ['Verificar la publicación en portales y comparar el precio en la zona.',
           $a['visitas']>0?'Recoger comentarios de las visitas y revisar juntos los resultados.':'Revisar las fotos y medir las nuevas consultas y visitas en 15 días.'];
        foreach($plan as $j=>$line){
            $y=616+$j*36;
            $box(30,$y,25,25,$green);
            $text(38,$y+18,$j+1,14,true,$white);
            $text(67,$y+18,$line,15,false,$navy,496);
        }
        $box(29,704,538,90,$navy);
        $text(45,733,'¿Sigue disponible su inmueble?',19,true,$mint);
        $text(45,758,'Cuéntenos por WhatsApp si mantiene las condiciones, desea hacer',15,false,$white,504);
        $text(45,778,'algún cambio o prefiere una llamada. ¿Qué mejoraría de la promoción?',15,false,$white,504);
        $text(30,822,'SKC   /   Equipo de Mercadeo',12,true,$green);
        $text(270,822,'Fuente · Ficha e historial comercial #'.$a['code'],12,false,$gray,294);
        return AdvisorMonthlyPdf::encode([$page]);
    }
}
