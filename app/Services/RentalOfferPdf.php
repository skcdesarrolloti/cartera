<?php
declare(strict_types=1);
namespace App\Services;

final class RentalOfferPdf
{
    public static function render(array $report,string $name,int $year,int $month,int $cut,\DateTimeImmutable $now,int $id):string
    {
        $p=$report['portfolio'];$goals=$report['goals'];$c=$report['coverage'];
        $end=$month?:$cut;
        $period=($month?AdvisorReview::MONTHS[$month]:($cut?'Enero a '.AdvisorReview::MONTHS[$cut]:'Sin meses cerrados')).' '.$year;
        $pages=[];$page='';
        $num=static fn($n)=>isset($n)?number_format($n,0,',','.'):'—';
        $put=static function(int $x,int $y,string $text,int $size=10,bool $bold=false,string $ink='0.07 0.20 0.32')use(&$page){
            $s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/\s+/u',' ',$text));
            $page.="$ink rg BT /".($bold?'F2':'F1')." $size Tf $x $y Td (".strtr($s,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj ET\n";
        };
        $start=static function($title)use(&$page,&$pages,$put,$name,$period,$now){
            if($page!=='')$pages[]=$page;
            $page="0.05 0.17 0.28 rg 0 742 595 100 re f\n0 0.55 0.47 rg 34 742 91 5 re f\n";
            $put(34,809,'SKC    /    OFERTA INMOBILIARIA      ·      '.$period,11,true,'0.6 0.91 0.86');
            $put(34,781,$title,18,true,'1 1 1');$put(34,759,$name,11,false,'1 1 1');
            $put(34,25,'Reportes Gerenciales    /    Consulta en Bogotá · '.$now->format('d/m/Y H:i').'    /    Uso interno',9);
            $put(510,25,'Página '.(count($pages)+1),9);
        };
        $row=static function($y,$cells,$xs,$head=false)use(&$page,$put){
            $page.=($head?'0.84 0.91 0.95':'0.95 0.97 0.98').' rg 34 '.($y-7)." 527 21 re f\n";
            foreach($cells as $i=>$cell)$put($xs[$i],$y,(string)$cell,9,$head||!$i);
        };
        $start($id?'Tu oferta y tus metas':'Cobertura y prioridades de captación');
        $put(34,706,'Inventario publicado al '.$now->format('d/m/Y').'   ·   Arriendo y oferta mixta',13,true,'0 0.4 0.37');
        $xs=[42,161,281,407];
        $row(678,['Inmuebles','Con canon','Canon medio','Suma de cánones'],$xs,true);
        $row(655,[$p['count'],$p['known'],$p['known']?'$ '.$num($p['sum']/$p['known']):'—','$ '.$num($p['sum'])],$xs);
        $put(35,622,'Faltan '.($p['count']-$p['known']).' cánones. Verifica vigencia y disponibilidad antes de ofrecer cada inmueble.');
        $target=$goals[$end][13]??null;
        $live=$month&&$now->format('Y-n')==="$year-$month"&&$target>0;
        $put(35,601,$live?'Meta al cierre · '.$target.'. Faltan '.max(0,$target-$p['count']).' publicaciones netas. Comparación provisional.':'El inventario actual no acredita el saldo histórico del período. La meta de oferta es un saldo al cierre.',9);
        $put(34,563,'Plan de oferta y gestión mensual',13,true,'0 0.4 0.37');
        $xs=[42,143,214,280,413];
        $row(535,['Mes','Meta oferta','Cambio','Precaptadas / meta','Captadas / meta'],$xs,true);
        foreach(AdvisorReview::MONTHS as $i=>$label){
            $r=$report['results'][$i]??[];$g=$goals[$i]??[];
            $row(535-23*$i,[$label,$num($g[13]??null),isset($g[13],$goals[$i-1][13])?$g[13]-$goals[$i-1][13]:'—',
                $num($r[3]??null).' / '.$num($g[3]??null),$num($r[5]??null).' / '.$num($g[5]??null)],$xs);
        }
        $put(35,230,'Resultados hasta el corte seleccionado. Guion · sin dato verificable o fuera del corte. Las metas no se suman.',9);
        $put(35,213,'Para medir la conversión de precaptaciones se requiere vincular cada inmueble con su captación.',9);
        $put(34,174,'Demanda del período   /   '.$period,13,true,'0 0.4 0.37');
        if($c&&$c['n']){
            $put(35,147,"{$c['n']} búsquedas únicas. Fichas completas · {$c['full']}. Con rango · {$c['ranges']}. Solo con tope · {$c['limits']}.");
            $put(35,126,"Medibles por barrio y tipo · {$c['measured']}. Sin publicación · ".($c['measured']?$c['gap'].' ('.AdvisorReview::pct($c['gap'],$c['measured']).')':'pendiente').'.');
            $put(35,105,'Sin base de cobertura · '.($c['n']-$c['measured']).'. Confirmar tipo, barrios y rango antes de solicitar captación.');
        }else $put(35,147,'Búsquedas pendientes de cierre o conciliación. No se asigna una tasa.');
        $put(35,74,$id?'Próximo contacto · confirma canon, administración, barrio y requisitos antes de cotizar.':'Objetivo propuesto · 100 % de fichas completas y 0 % de búsquedas sin oferta por zona y tipo.',10,true);
        foreach(['barrio'=>'Barrios','tipo'=>'Tipos de inmueble','valor_arriendo'=>'Rangos de canon mensual'] as $field=>$title){
            $list=$p['mix'][$field]??[];
            if($field==='barrio'||$y<180||($field==='valor_arriendo'&&$y<280)){
                $start('Inventario actual · '.$now->format('d/m/Y'));$y=705;
            }
            $put(35,$y,$title,13,true,'0 0.4 0.37');$y-=27;
            if(!$list){$put(35,$y,'Desglose pendiente de conciliación.');$y-=38;continue;}
            $xs=[42,355,458];
            $row($y,['Grupo','Inmuebles','% del total'],$xs,true);$y-=23;
            foreach($list as $label=>$n){
                if($y<62){$start($title.' · continuación');$y=700;$row($y,['Grupo','Inmuebles','% del total'],$xs,true);$y-=23;}
                $row($y,[mb_strimwidth((string)$label,0,50,'…'),$n,AdvisorReview::pct($n,$p['count'])],$xs);$y-=23;
            }
            $y-=26;
        }
        $start($id?'Tus búsquedas y próximos pasos':'Seguimiento de Supervisión y Mercadeo');
        $put(35,705,'Búsquedas por mes de creación · '.$period,13,true,'0 0.4 0.37');
        $xs=[42,151,231,334,421];
        $row(673,['Mes','Búsquedas','Ficha completa','Medibles','Sin publicación'],$xs,true);
        $y=650;
        foreach($c['monthly']??[] as $i=>$r){
            $row($y,[AdvisorReview::MONTHS[$i]??'Sin fecha',$r['all'],$r['full'],$r['measured'],$r['measured']?$r['gap']:'—'],$xs);$y-=23;
        }
        $put(35,$y-10,'La cobertura considera el día de búsqueda y todos los barrios solicitados. No verifica precio ni características.',9);
        $put(35,$y-31,'Sin ficha completa, la prioridad es confirmar la necesidad. Una búsqueda cuenta una vez, aunque tenga varias zonas.',9);
        $y-=72;$put(35,$y,'Qué validar primero',13,true,'0 0.4 0.37');$y-=24;
        foreach($c['unknown']??[] as $field=>$n){$put(35,$y,$field." · $n pendientes de confirmar");$y-=18;}
        if(empty($c['priority'])){$put(35,$y,'Sin brechas verificadas. Una base incompleta impide concluir que se cubrió toda la demanda.');$y-=24;}
        foreach($c['priority']??[] as $key=>$n){
            if($y<75){$start('Prioridades de captación');$y=700;}
            $put(35,$y,mb_strimwidth($key,0,78,'…')." · $n búsquedas");$y-=18;
        }
        if($y<170){$start('Próximos pasos');$y=700;}
        $steps=$id?['Confirma con cada propietario la vigencia, el precio total y la fecha de disponibilidad.',
            'Por cada búsqueda sin oferta, registra las zonas alternativas aceptadas y solicita captación dirigida.',
            'Revisa las precaptaciones pendientes y documenta qué falta para publicar cada inmueble.']:
            ['Supervisión · revisar cada semana búsquedas incompletas, motivos de pérdida y seguimiento.',
             'Mercadeo · priorizar los grupos con demanda verificada y medir cuántos reciben una oferta compatible.',
             'Captación · confirmar el canon y las condiciones antes de publicar. Validar que la opción llegó al cliente.'];
        foreach($steps as $s){$y-=22;$put(35,$y,$s,9,true);}
        $pages[]=$page;
        return AdvisorMonthlyPdf::encode($pages);
    }
}
