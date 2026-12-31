<?php
declare(strict_types=1);
namespace App\Services;
final class AdvisorMonthlyPdf
{
    public static function render(array $data,bool $guide=false):string
    {
        $pages=self::pages($data,$guide);
        if(!empty($data['preventive']))$pages[]=self::supportPage($data['preventive'],'Arriendos · '.$data['period'],$data['name']);
        if(!empty($data['pairLines']))$pages[]=self::supportPage($data['pairLines'],'Arriendos · '.$data['period'],$data['name'],'Compromisos y seguimiento');
        return self::encode($pages);
    }

    public static function supportPage(array $lines,string $period,string $name,string $title='Diagnóstico y apoyo comercial'):string
    {
        $page="0.05 0.19 0.3 rg 0 730 595 112 re f\n";
        $y=800;
        $write=static function(string $value,int $size,bool $bold,string $color)use(&$page,&$y){
            $safe=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/[\x00-\x1F]/u',' ',$value));
            $page.="$color rg BT /".($bold?'F2':'F1')." $size Tf 36 $y Td (".strtr($safe,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj ET\n";
            $y-=18;
        };
        $write('SKC SuCasa  /  '.mb_strimwidth($period,0,56),11,true,'1 1 1');
        $y-=13;
        $write($title,20,true,'1 1 1');
        $write(mb_strimwidth($name,0,65),10,false,'1 1 1');
        $y=695;
        foreach($lines as $heading=>$value){
            $write($heading,12,true,'0 0.41 0.39');
            $row='';
            foreach(preg_split('/\s+/u',$value) as $word){
                if(mb_strlen($word)>65){
                    if($row!=='')$write($row,10,false,'0.08 0.21 0.31');
                    $row='';
                    while(mb_strlen($word)>65){$write(mb_substr($word,0,65),10,false,'0.08 0.21 0.31');$word=mb_substr($word,65);}
                }
                if(mb_strlen($row.' '.$word)>83){$write($row,10,false,'0.08 0.21 0.31');$row='';}
                $row=trim($row.' '.$word);
            }
            $write($row,10,false,'0.08 0.21 0.31');
            $y-=20;
        }
        return $page;
    }

    private static function pages(array $data,bool $guide=false,int $offset=0):array
    {
        $pages=[];$page='';$y=0;
        $put=function(int $x,int $y,string $s,int $size=10,bool $bold=false,string $color='0.08 0.21 0.31')use(&$page){
            $str=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/[\x00-\x1F]/u',' ',$s));
            $page.="$color rg BT /".($bold?'F2':'F1')." $size Tf $x $y Td (".strtr($str,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj ET\n";
        };
        $funnel=function(array $steps,int $top)use(&$page,$put){
            $shades=['0.07 0.27 0.45','0.05 0.38 0.54','0 0.43 0.43','0 0.37 0.32'];
            $previous=null;
            foreach($steps as $i=>[$label,$value]){
                $y=$top-35*$i;
                $left=34+21*$i;$right=296-21*$i;
                $page.=$shades[$i]." rg $left $y m $right $y l ".($right-18).' '.($y-31).' l '.($left+18).' '.($y-31)." l h f\n";
                $put(150,$y-21,is_numeric($value)?number_format($value,0,',','.'):'—',14,true,'1 1 1');
                $put(305,$y-20,$label,10,true);
                if($previous>0&&is_numeric($value))$put(500,$y-20,AdvisorReview::pct($value,$previous),10,true,'0 0.37 0.32');
                $previous=$value;
            }
        };
        $scorePage=function()use(&$page,&$pages,$data,$put){
            $s=$data['score'];
            if(!empty($s['company'])){
                $put(34,698,'Precaptaciones del equipo   /   enero a '.mb_strtolower(AdvisorReview::MONTHS[$s['end']]),14,true,'0 0.39 0.37');
                $y=654;
                $display=function($name,$values,$bold=false)use($put,&$y){
                    foreach(array_merge([$name],$values) as $j=>$value)$put([34,193,270,334,410,491][$j],$y,(string)($value??'—'),9,$bold);
                    $y-=23;
                };
                $display('Origen',['Registros','Tarea','Publicadas','A tarea','A publicación'],true);
                foreach(array_merge($s['comparison'],[['Equipo',$s['totals']]]) as [$name,$counts]){
                    $display(mb_strimwidth($name,0,31,'…'),[$counts['total'],$counts['convertidas'],$counts['publicadas'],...PrecaptureFlow::rates($counts)],$name==='Equipo');
                }
                $y-=12;
                $display('Mes de registro',['Registros','Tarea','Publicadas','A tarea','A publicación'],true);
                foreach($s['months'] as $n=>$counts)$display(AdvisorReview::MONTHS[$n],[$counts['total'],$counts['convertidas'],$counts['publicadas'],...PrecaptureFlow::rates($counts)],$n===$data['month']);
                $put(34,$y,'A tarea = con tarea / registradas. A publicación = publicadas / con tarea. Sin base queda pendiente.',9);
                $put(34,$y-16,'Se incluyen todas las modalidades por consultor de origen. Publicada indica un inmueble vinculado.',9);
                $goal=$s['series'][$s['end']][1];
                if($goal!==null)$put(34,$y-32,'Meta a tarea del equipo al corte · '.number_format($goal,2,',','.').' %',9,true);
                $pages[]=$page;
                return;
            }
            $put(34,697,'Compensación   /   9 KPI del cargo',14,true,'0 0.39 0.37');
            $put(338,697,'La marca indica el 100 % de la meta.',9);
            $x=[35,174,232,321,411];
            foreach(['Indicador','Peso','Referencia','Resultado','Cumplimiento'] as $i=>$label)$put($x[$i],670,$label,9,true);
            foreach($s['rows'] as $i=>$row){
                $top=644-21*$i;
                if($i>=9||$i%2===0)$page.=($i>=9?'0.86 0.95 0.93':'0.94 0.97 0.99').' rg 32 '.($top-7)." 530 20 re f\n";
                foreach($x as $j=>$left)$put($left,$top,$row[$j],9,$j===0||$j===4);
                AdvisorVisual::bar($page,474,$top+1,77,$row[5],1.4,true);
            }
            $put(34,406,'Precaptación acumulada   /   enero a '.mb_strtolower(AdvisorReview::MONTHS[$s['end']]),12,true,'0 0.39 0.37');
            $total=$s['totals']['total'];$left=34;
            foreach(['total'=>'Registradas','contactadas'=>'Contactadas','convertidas'=>'Con tarea','publicadas'=>'Publicadas'] as $key=>$label){
                $n=$s['totals'][$key];
                $put($left,384,$label,9);
                $put($left,365,(string)($n??'—'),13,true);
                AdvisorVisual::bar($page,$left,351,104,$total&&isset($n)?$n/$total:null);
                $left+=133;
            }
            if(isset($s['months'])){
                $put(34,335,'Con tarea / registradas y publicadas / con tarea. Todas las modalidades por origen. Sin peso en el pago.',9);
                $line='Publicada indica vínculo con un inmueble. Solo la primera tasa tiene referencia presupuestal.';
                if($data['month']){
                    $counts=$s['months'][$data['month']];
                    [$a,$b]=PrecaptureFlow::rates($counts);
                    $line='Solo el mes · Con tarea '.($counts['convertidas']??'—').' de '.($counts['total']??'—').' ('.$a.') · Con inmueble '.($counts['publicadas']??'—').' de '.($counts['convertidas']??'—').' ('.$b.')';
                }
                $put(34,322,$line,9);
            }else $put(34,330,'Versión histórica · Publicadas / registradas. El indicador 56 mide el paso a tarea.',9);
            $put(34,305,'Conciliación con Arriendos',12,true,'0 0.39 0.37');
            $top=286;
            foreach(array_merge($s['hints'],$s['breakdown']) as $note){
                $put(34,$top,$note,9);$top-=14;
            }
            foreach($s['notes'] as $note){$top-=14;$put(34,$top,$note,9,false,'0.23 0.34 0.43');}
            $pages[]=$page;
        };
        if(isset($data['development'])){
            $report=$data['development'];
            $stamp=$data['reviewed']??'BORRADOR   /   Pendiente de revisión del supervisor';
            $header=function(int $index,string $title)use(&$page,$data,$stamp,$put){
                $page="0.045 0.16 0.26 rg 0 730 595 112 re f\n0 0.58 0.49 rg 34 730 90 5 re f\n";
                $put(34,811,'SKC    /    ARRENDAMIENTOS                                      '.$data['period'],11,true,'0.54 0.89 0.84');
                $put(34,778,$title,20,true,'1 1 1');
                $put(34,750,$data['name'],13,false,'1 1 1');
                $put(34,37,mb_strimwidth($stamp,0,68,'…'),9,true,'0.55 0.29 0.03');
                $put(388,37,$data['date'].'    /    Bogotá',8);
                AdvisorVisual::footer($page,$put);
                $put(529,37,"$index / 2",9,true);
            };
            $table=function($title,$columns,$xs,$rows,$top)use(&$page,$put){
                $put(34,$top,$title,13,true,'0 0.39 0.37');
                foreach(array_merge([$columns],$rows) as $i=>$row){
                    $y=$top-30-24*$i;
                    $bg=$i===0?'0.85 0.91 0.95':($i%2?'0.96 0.98 0.99':'0.92 0.96 0.97');
                    $page.="$bg rg 34 ".($y-8)." 527 23 re f\n";
                    foreach($row as $j=>$s)$put($xs[$j],$y,mb_strimwidth((string)$s,0,$j===0?24:36,'…'),9,!$i||!$j);
                }
            };
            $paragraph=function(string $body,int $size=10,bool $bold=false)use(&$y,&$pages,&$page,$put,$header,$guide){
                foreach(explode("\n",wordwrap(preg_replace('/\s+/u',' ',$body),$bold?74:87,"\n",true)) as $s){
                    if($y<64){$pages[]=$page;$header(count($pages)+1,$guide?'Guía privada de supervisión':'Seguimiento de compromisos');$y=695;}
                    $put(36,$y,$s,$size,$bold);$y-=15;
                }
                $y-=4;
            };
            if($guide){
                $meeting=$data['meeting']??[];
                $header(1,'Guía privada de supervisión');
                $y=699;
                $paragraph('Conversación individual   /   '.$data['period'],12,true);
                $paragraph('Reconoce primero los avances. Pide evidencia cuando falten registros y elige de una a tres acciones medibles. Marca en el aplicativo los temas revisados.');
                foreach($report['progress']['rows'] as [$label,$real,$goal,$pct,$annual,$rate,$gap])
                    $paragraph("$label · $real de $goal al corte ($pct). Meta anual $annual. Faltan $gap.");
                $paragraph('Prioridades del mes',11,true);
                foreach($report['progress']['letter'] as $text)if(str_contains($text,'promedio de')||str_contains($text,'necesitas'))$paragraph($text);
                foreach($report['findings'] as $finding)$paragraph($finding);
                foreach($report['zones'] as [$district,$asked,$notes,$lost,$next])$paragraph("$district · $asked pedidos, $notes menciones, $lost sin negocio. $next.");
                foreach($report['carry'] as $g)$paragraph('Revisar · '.AdvisorMeeting::describe($g));
                foreach($report['questions'] as $topic=>$prompt){
                    if($y<126){$pages[]=$page;$header(count($pages)+1,'Guía privada de supervisión');$y=695;}
                    $paragraph((in_array($topic,$meeting['checked']??[],true)?'[X]  ':'[   ]  ').$topic,11,true);
                    $paragraph($prompt);
                }
                $pages[]=$page;$header(count($pages)+1,'Acta de seguimiento individual');$y=698;
                foreach(['Conversación privada'=>$meeting['discussion']??'','Observaciones compartidas'=>$data['notes']['Observaciones']??'','Acuerdos para el mes siguiente'=>$data['notes']['Recomendaciones']??''] as $label=>$body){
                    $paragraph($label,12,true);
                    if($body!=='')$paragraph($body);
                    else for($i=0;$i<3;$i++)$paragraph(str_repeat('_',85));
                }
                if(!empty($data['notes']['Compromiso, responsable y próxima revisión']))$paragraph($data['notes']['Compromiso, responsable y próxima revisión']);
                $paragraph('Acción, responsable, fecha, base, meta y medio de verificación',11,true);
                foreach($meeting['goals']??[] as $g)$paragraph(AdvisorMeeting::describe($g));
                if(!$meeting)for($i=0;$i<3;$i++){$paragraph('Compromiso '.($i+1),10,true);$paragraph(str_repeat('_',85));$paragraph(str_repeat('_',85));}
                $pages[]=$page;
                if(isset($data['score'])){
                    $header(count($pages)+1,'Evaluación integral');
                    $scorePage();
                }
                foreach($pages as &$content)$content=str_replace(' / 2) Tj',' / '.count($pages).') Tj',$content);
                unset($content);
                return $pages;
            }
            if(isset($report['progress'])){
                $progress=$report['progress'];
                $header(1,'Tu avance hacia la meta anual');
                $del=$progress['rows'][3]??array_fill(0,7,'—');
                $canon=$progress['rows'][5]??array_fill(0,7,'—');
                foreach([['Entregas al corte',$del[1].' de '.$del[2]],['Faltan para el año',$del[6]],['Brecha de cánones · COP',$canon[6]]] as $i=>[$title,$amount]){
                    $x=34+178*$i;
                    $page.="0.91 0.96 0.95 rg $x 654 171 55 re f\n";
                    $put($x+9,691,$title,10,true);
                    $put($x+9,666,$amount,16,true,'0 0.34 0.31');
                }
                foreach([35=>'Actividad',145=>'Real',221=>'Plan anual',303=>'Avance anual',481=>'Falta anual'] as $x=>$label)$put($x,629,$label,9,true);
                foreach($progress['rows'] as $i=>[$label,$real,,$rate,$goal,$share,$gap]){
                    $y=604-23*$i;
                    $v=AdvisorVisual::value($share);
                    $put(35,$y,$label,9,true);$put(145,$y,$real,9);$put(221,$y,$goal,9);
                    AdvisorVisual::bar($page,303,$y,108,$v===null?null:$v/100);
                    $put(422,$y,$share,9,true);$put(481,$y,$gap,9);
                }
                $put(35,464,'Barras hasta el 100 %. Importes en COP. Los meses abiertos quedan pendientes.',9);
                if(!empty($data['verifiedAdvisor']))$put(35,449,'Precaptaciones y captaciones propias de arriendo, incluidas las mixtas. Se excluyen las de solo venta.',9);
                $put(35,420,'Mensaje de Dirección Comercial',14,true,'0 0.33 0.31');
                $y=397;
                foreach($progress['letter'] as $message){
                    foreach(explode("\n",wordwrap($message,94,"\n")) as $s){
                        if($y<79){$pages[]=$page;$header(count($pages)+1,'Mensaje de Dirección Comercial');$y=685;}
                        $put(40,$y,$s,10);$y-=14;
                    }
                    $y-=7;
                }
                if($y>=75){
                    $put(40,$y,'Cuentas con nosotros. Elige hoy tu siguiente paso y cuéntanos en qué podemos ayudarte.',10,true,'0 0.37 0.32');
                }
                $pages[]=$page;
            }
            $header(count($pages)+1,'Desempeño y desarrollo comercial');
            AdvisorVisual::scorecard($page,$put,$report);
            $table('03    Atención en horas hábiles  /  metas piloto',['Plazo','En plazo','Resultado','Objetivo','Faltan casos'],[42,201,299,393,478],$report['service'],274);
            $put(35,151,'Gestión y cotización desde la creación del ticket. Se mide lo registrado y se incluyen los casos sin hora.',9);
            $put(35,135,'Retoma desde la cotización. Se excluyen los avances previos o en plazo y los casos sin base.',9);
            $put(35,119,'Lunes a viernes de 8 a 12 y 14 a 18, sábados de 8 a 12. Se excluyen domingos y festivos de Colombia.',9);
            $put(35,91,'Las metas piloto orientan la próxima revisión. No modifican la compensación ni el presupuesto.',10,true);
            $pages[]=$page;
            if(isset($data['score'])){
                $header(count($pages)+1,'Evaluación integral');
                $scorePage();
            }
            if(!empty($report['review'])){
                $header(count($pages)+1,'Resultados, demanda y atención');
                $y=698;
                $review=$report['review'];
                $a=$data['actual']??[];
                if(isset($a['tasks'])){
                    unset($review['Evolución y embudo']);
                    $put(35,698,'Embudo comercial    /    paso entre etapas',13,true,'0 0.39 0.37');
                    $funnel([['Tareas',$a['tasks']],['Estudios',$a['total']??null],['Aprobados',$a['aprobados']??null],['Entregas de aprobados',$a['entregados']??null]],682);
                    $put(35,524,($a['linked']??'—').' tareas con estudio. Una tarea puede generar varios estudios. La primera tasa compara volúmenes.',9);
                    $put(35,508,'Entregas por fecha de contrato · '.($a[9]??'—').'. Pueden proceder de estudios de otros períodos.',9);
                    $put(35,477,'Atención    /    resultado y meta piloto',13,true,'0 0.39 0.37');
                    foreach($report['service'] as $i=>[$label,$cases,$pct,$target]){
                        $lineY=449-$i*25;
                        $put(35,$lineY,$label,10);
                        $page.="0.88 0.93 0.95 rg 194 $lineY 210 9 re f\n";
                        if(is_numeric(substr($pct,0,1))){
                            $width=(int)round(2.1*(float)str_replace(',','.',$pct));
                            $page.="0 0.5 0.46 rg 194 $lineY $width 9 re f\n";
                        }
                        $tick=194+(int)round(2.1*(float)$target);
                        $page.="0.08 0.22 0.34 rg $tick ".($lineY-3)." 2 15 re f\n";
                        $put(421,$lineY,$pct.'   /   '.$target,10,true);
                    }
                    $page.="0.89 0.96 0.94 rg 35 330 525 47 re f\n";
                    $put(45,359,'Un paso para tu próxima cotización',11,true,'0 0.37 0.32');
                    $put(45,341,'Acuerda la hora de la próxima llamada y déjala en la agenda. Cada respuesta te ayuda a afinar la búsqueda.',9);
                    $y=306;
                }
                if(isset($report['extra'])){
                    $review=array_slice($review,0,3,true)+array_intersect_key($report['extra'],array_flip(['Club PPH','Captaciones / precaptaciones','Canon medio de entrada','Desocupaciones','Saldo neto']))+$review;
                }
                if(!empty($report['ownMix'])){
                    unset($review['Composición de tu oferta']);
                    $inventory=array_intersect_key($review,array_flip(['Oferta inmobiliaria propia · hoy','Club PPH','Captaciones / precaptaciones','Canon medio de entrada','Desocupaciones','Saldo neto','Tipos solicitados','Presupuesto del cliente']));
                    $review=array_diff_key($review,$inventory);
                    $review=array_slice($review,0,2,true)+$inventory+$review;
                }
                foreach($review as $label=>$body){
                    if($label==='Oferta inmobiliaria propia · hoy'&&!empty($report['ownMix'])){
                        $pages[]=$page;$header(count($pages)+1,'Tu oferta y las búsquedas de tus clientes');
                        AdvisorVisual::portfolio($page,$put,$report['ownMix']);
                        $y=426;
                    }
                    if($label==='Inmuebles, barrios y presupuestos'&&!empty($report['profileStats']['total'])){
                        $pages[]=$page;$header(count($pages)+1,'Demanda y oportunidades');
                        AdvisorVisual::demand($page,$put,$report['profileStats']);
                        $y=536;
                        continue;
                    }
                    if($y<87+15*substr_count(wordwrap($body,87,"\n",true),"\n")){$pages[]=$page;$header(count($pages)+1,'Recomendaciones para tu gestión');$y=698;}
                    $page.='0 0.48 0.43 rg 35 '.($y-2)." 4 11 re f\n";
                    $paragraph('   '.$label,11,true);
                    $paragraph($body);
                    $y-=6;
                }
                if(!empty($data['support'])){
                    $paragraph('Tus solicitudes de apoyo',11,true);
                    foreach($data['support'] as $request){
                        $paragraph('#'.$request['id'].' · '.$request['estado'].' · '.$request['plazo'].' · '.$request['solicitud']);
                        if(!empty($request['evidencia']))$paragraph('Avance compartido · '.$request['evidencia']);
                    }
                }
                foreach($data['agreed']??[] as $month=>$goals){
                    if(!$goals)continue;
                    $paragraph('Revisión de '.AdvisorReview::MONTHS[$month],11,true);
                    foreach($goals as $goal)$paragraph($goal);
                }
                foreach(['Compromisos de la revisión anterior'=>$report['carry']??[],'Acuerdos para el próximo corte'=>$data['meeting']['goals']??[]] as $label=>$goals){
                    if(!$goals)continue;
                    $paragraph($label,11,true);
                    foreach($goals as $g)$paragraph(AdvisorMeeting::describe($g));
                }
                $pages[]=$page;
            }elseif(isset($report['extra'])){
                $header(count($pages)+1,'Resultados, demanda y atención');
                $table('Resultados   /   Embudo y gestión inmobiliaria',['Indicador','Resultado'],[41,243],[],698);
                $y=640;
                foreach($report['extra'] as $key=>$v){$put(41,$y,$key,10,true);$put(243,$y,$v,9);$y-=21;}
                $paragraph('La relación entre captaciones y precaptaciones compara volúmenes. Para saber qué inmuebles avanzaron hay que vincular cada registro de origen con su captación.');
                $paragraph('Demanda   /   Qué buscan tus clientes',12,true);
                foreach($report['demand'] as $label=>$s)$paragraph($label.' · '.$s);
                $paragraph('Atención   /   Próximos pasos',12,true);
                $paragraph('Revisa tus casos sin respuesta y alertas de recuperación. Registra el próximo contacto y contrasta los comentarios del cliente con la encuesta cuando esté disponible.');
                foreach(['Compromisos del mes anterior'=>$report['carry'],'Acuerdos para el próximo corte'=>$data['meeting']['goals']??[]] as $label=>$goals){
                    if(!$goals)continue;
                    $paragraph($label,11,true);
                    foreach($goals as $g)$paragraph(AdvisorMeeting::describe($g));
                }
                $pages[]=$page;
            }
            $header(count($pages)+1,'Plan de mejora y seguimiento');
            $put(34,699,'04    Hallazgos para revisar',13,true,'0 0.39 0.37');
            foreach($report['findings'] as $i=>$s)$put(35,673-19*$i,$s,9);
            if(!$report['tickets'])$put(35,614,'Historial de atención sin base verificable.',9);
            $table('05    Barrios para validar',['Barrio','Pedidos','Notas','Sin negocio','Acción'],[42,180,242,311,395],$report['zones'],579);
            $zoneMax=max([1,...array_column($report['zones'],2),...array_column($report['zones'],3)]);
            foreach($report['zones'] as $i=>$zone)foreach([2=>263,3=>333] as $k=>$x)
                AdvisorVisual::bar($page,$x,525-24*$i,47,$zone[$k]/$zoneMax);
            if(!$report['zones'])$put(35,515,'Sin información suficiente para priorizar barrios.',10);
            $put(35,434,'Una nota puede referirse al anuncio. Confirmar barrio, tipo y presupuesto con el cliente antes de captar.',9);
            $put(35,418,'Un ticket puede mencionar varios barrios. No sumar estas filas como clientes.',9);
            $put(34,380,!empty($data['notes'])?'06    Compromisos y revisión':'06    Plan sugerido para el próximo mes',13,true,'0 0.39 0.37');
            $y=350;
            $notes=$data['notes']??[];
            if(!$notes)$notes=array_filter($report['plan'],static fn($label)=>str_starts_with($label,'Consultor'),ARRAY_FILTER_USE_KEY)?:['Tu próxima acción'=>'Agendar la retoma al enviar cada cotización. Revisar semanalmente los casos sin seguimiento y confirmar las preferencias de barrio. Acordar responsable y próxima revisión.'];
            foreach($notes as $label=>$body){
                if($y<112){$pages[]=$page;$header(count($pages)+1,'Continuación del plan');$y=690;}
                $page.='0.03 0.39 0.37 RG 36 '.($y-1)." 9 9 re S\n";
                $put(53,$y,$label,10,true);$y-=18;
                foreach(explode("\n",wordwrap(str_replace(["\r","\n"],' ',$body),79,"\n",true)) as $s){
                    if($y<65){$pages[]=$page;$header(count($pages)+1,'Continuación del plan');$y=690;}
                    $put(35,$y,$s,10);$y-=15;
                }
                $y-=13;
            }
            $pages[]=$page;
            if(isset($data['series'],$data['metrics'],$data['kpi'],$data['aggregate'],$data['annualGoals'])){
                unset($data['development'],$data['meeting']);
                $data['notes']=[];
                $pages=array_merge($pages,self::pages($data,false,count($pages)));
            }
            foreach($pages as $i=>$content){
                $prefix='529 37 Td ('.($i+1).' / ';
                $pages[$i]=str_replace($prefix.'2) Tj',$prefix.count($pages).') Tj',$content);
            }
            return $pages;
        }
        $start=function()use(&$page,&$pages,&$y,$data,$put,$offset){
            if($page!=='')$pages[]=$page;
            $page="0.07 0.21 0.33 rg 0 760 595 82 re f\n";
            $put(35,810,'SKC    /    EVALUACIÓN COMERCIAL     ·     '.$data['period'],11,true,'1 1 1');
            $put(35,781,$data['name'],17,true,'1 1 1');
            AdvisorVisual::footer($page,$put);
            $put(35,35,'Gestión Financiera   |   '.$data['date'].'   |   Uso interno   |   Página '.($offset+count($pages)+1),9);
            $y=733;
        };
        if(!$offset&&isset($data['score'])){
            $start();
            $scorePage();
            $page='';
        }
        if(!$offset)$start();
        $line=function(string $s,bool $b=false)use(&$y,$put,$start){
            if($y<56)$start();
            $put(35,$y,$s,$b?12:10,$b,$b?'0 0.39 0.38':'0.08 0.21 0.31');
            $y-=$b?22:15;
        };
        if(!$offset){
        $objectives=AdvisorGrowth::objectives($data);
        if($objectives){
            $plan=$objectives['plan'];
            $line('Ruta prevista   /   Arriendos 2027',true);
            $funnel([['Tareas previstas',$plan['tasks']],['Estudios',$plan['studies']],['Aprobaciones propuestas',$plan['approved']],['Entregas',$plan['deals']]],$y);
            $y-=152;
            foreach($objectives['metrics'] as $key=>$value)$line($key.'    /    '.$value);
            if($objectives['gap'])$line('Revisar el 20 % piloto. Requiere '.$objectives['required'].' tareas distintas con estudio. Faltan al menos '.$objectives['gap'].' estudios.');
            foreach(AdvisorDevelopment::SERVICE as [$name,$target])$line($name.'   /   '.$target.' % piloto');
            $y-=12;
        }
        $line('Resultados del período',true);
        foreach($data['metrics'] as [$label,$goal,$real,$rate]){
            $line($label.'     |     Meta '.$goal.'     |     Resultado '.$real.'     |     Cumplimiento '.$rate);
        }
        if(isset($data['month'])&&!$data['month']){
            $line('Comparativo al corte. Los meses pendientes no se cuentan como cero.');
            $p=$data['annualGoals'];
            $line('Plan anual de negocios: '.($p[9]??'pendiente').'     |     Estudios: '.($p[14]??'pendiente'));
        }
        if(isset($data['staff']))$line('Base de productividad: '.$data['staff'].' cupos de asesor con meta en el período.');
        $y-=10;$line('Indicadores y conversiones',true);
        foreach($data['kpi'] as [$name,$formula,$rate]){
            $line("$name    ·    $formula    ·    $rate");
        }
        $line('Conversión requerida del período en negocios por estudio    ·    '.$data['targetRate']);
        $line('Los estudios se agrupan por solicitud. Los negocios cuentan por entrega. Las fechas pueden diferir.');
        $line('Pendiente indica falta de datos o de una base válida. Consulte la fuente antes de evaluar.');
        foreach($data['notes'] as $title=>$value){
            $y-=9;$line($title,true);
            foreach(explode("\n",trim($value)?:'Por completar') as $paragraph){
                $row='';$weight=0;
                foreach(mb_str_split($paragraph) as $ch){
                    $len=str_contains("MW@%mw",$ch)?10:7.3;
                    if($weight+$len>516){$line($row);$row='';$weight=0;}
                    $row.=$ch;$weight+=$len;
                }
                $line($row);
            }
        }
        }
        if(isset($data['series'])){
            $start();
            $line('Evolución mensual y conversión',true);
            $line($data['month']?'El fondo azul señala el mes seleccionado. El guion indica un período sin base comparable.':'El guion indica un período sin base comparable.');
            $line('Los porcentajes al corte usan los totales de los meses disponibles. La reserva no forma parte de las metas.');
            $palette=['0.08 0.35 0.58','0 0.44 0.40','0.43 0.28 0.58','0.62 0.3 0.09'];
            foreach([0,1,2,3,5,6] as $row=>$i){
                $top=670-$row*102;
                $color=$palette[$row%4];
                $put(35,$top,AdvisorReview::PERFORMANCE[$i],11,true,$color);
                $put(140,$top,AdvisorReview::FORMULAS[$i],9);
                $put(451,$top,'Al corte   '.AdvisorReview::format($i,$data['aggregate'][$i]),9,true);
                $base=$top-70;
                $max=max($i===3?1:100,...array_column($data['series'],$i));
                $page.="0.87 0.91 0.93 rg 35 $base 521 1 re f\n";
                foreach(AdvisorReview::MONTHS as $j=>$month){
                    $v=$data['series'][$j][$i];$x=36+43*($j-1);
                    if($j===$data['month'])$page.='0.88 0.94 1 rg '.$x.' '.($base-15)." 42 79 re f\n";
                    if($v!==null){
                        $height=(int)round(47*$v/$max);
                        $page.="$color rg ".($x+11)." $base 20 $height re f\n";
                    }
                    $value=$v===null?'-':AdvisorReview::format($i,$v);
                    $put($x+2,$base+($v===null?0:$height)+4,$value,8,true);
                    $put($x+11,$base-11,mb_substr($month,0,3),8);
                }
            }
            $put(35,54,'Productividad del equipo = entregas del área / suma de asesores con meta positiva en los meses evaluados.',9);
        }
        if(isset($data['goals'],$data['results'])){
            $start();
            $line('Cuadro mensual    /    Resultado y meta',true);
            $line('Cada par presenta resultado / meta. El guion indica un dato pendiente. Los meses futuros no se suman.');
            $fields=[3=>'Precaptaciones',5=>'Captaciones',14=>'Estudios',9=>'Negocios'];
            $put(36,668,'Mes',10,true);
            $j=0;
            foreach($fields as $name)$put(129+105*$j++,668,$name,10,true);
            foreach(AdvisorReview::MONTHS as $m=>$name){
                $bottom=638-28*($m-1);
                if($m===$data['month']||$m%2===0){
                    $page.=($m===$data['month']?'0.86 0.93 1':'0.94 0.97 0.98').' rg 32 '.($bottom-7)." 530 25 re f\n";
                }
                $put(36,$bottom,$name,10,true);
                $j=0;
                foreach($fields as $key=>$label){
                    $value=$data['results'][$m][$key===14?'total':$key]??'-';
                    $goal=$data['goals'][$m][$key]??'-';
                    if(is_numeric($value)&&is_numeric($goal)&&$goal>0)
                        AdvisorVisual::bar($page,129+105*$j,$bottom-9,86,$value/$goal,1.5,true);
                    $put(129+105*$j++,$bottom,"$value / $goal");
                }
            }
            if(!empty($data['verifiedAdvisor']))$put(36,316,'Solo actividad propia de arriendo. Las precaptaciones incluyen las mixtas y excluyen las de solo venta.',9);
            $put(36,288,'Meta anual',10,true);
            $j=0;
            foreach($fields as $key=>$label)$put(129+105*$j++,288,(string)($data['annualGoals'][$key]??'-'),10,true);
            $y=230;
            $line('Cómo leer tu avance',true);
            $line('La marca vertical señala la meta. La barra se limita al 150 %. Las cifras muestran el resultado completo.');
            $best=[];
            foreach($data['results'] as $i=>$r)if(isset($r[9])&&($data['goals'][$i][9]??0)>0&&$r[9]>=$data['goals'][$i][9])$best[$i]=$r[9];
            if($best){
                $peak=max($best);
                $monthName=mb_strtolower(AdvisorReview::MONTHS[array_search($peak,$best,true)]);
                $line('En '.$monthName.' alcanzaste '.$peak.' entregas. ¿Qué puedes repetir esta semana?',true);
            }
            $line('Las tasas acumuladas se calculan sobre las sumas del período y no promediando los porcentajes.');
            $line('La productividad usa asesores con meta positiva, incluidos quienes no tuvieron cierres.');
            $line('Los estudios se agrupan por solicitud. Los contratos se agrupan por fecha de entrega.');
        }
        if(isset($data['amounts'])){
            $b=$data['amounts'];$m=$data['month'];
            $real=$m?$b['actual'][$m]:$b['sum'];$budget=$m?$b['plan'][$m]:$b['budget'];
            $start();
            $line('Cánones y desocupaciones    /    COP y cantidades',true);
            $line('Saldo = entradas menos salidas. Excluye las cuotas de administración. No se añade a la 1380.');
            if(!$b['company'])$line('Las salidas corresponden al asesor original. Solo la empresa tiene meta de desocupaciones.');
            $put(35,650,'Variable',10,true);$put(254,650,'Resultado',10,true);
            $put(363,650,'Plan período',10,true);$put(464,650,'Plan anual',10,true);
            $y=626;
            foreach(AdvisorAmounts::LABELS as $k=>$label){
                if($y%48===2)$page.='0.94 0.97 0.98 rg 32 '.($y-7)." 530 24 re f\n";
                if(($budget[$k]??0)>0&&isset($real[$k])&&$real[$k]>=0)
                    AdvisorVisual::bar($page,202,$y,42,$real[$k]/$budget[$k],1.5,true);
                $put(35,$y,$label,9,true);
                foreach([254=>$real,363=>$budget,464=>$b['annual']] as $x=>$r)
                    $put($x,$y,AdvisorAmounts::number($r[$k]??null,AdvisorAmounts::isMoney($k)),9);
                $y-=24;
            }
            $y-=14;
            $line('Barras frente al plan del período · marca al 100 % y escala hasta el 150 %.',true);
            $line('Los estudios y los cánones ofertados no son ingresos. Las cuotas corresponden a la copropiedad.');
            $line('Los promedios usan el valor total dividido entre contratos. Un guion indica una base incompleta');
            $line('o una variable sin meta. Más salidas que las previstas reducen el saldo.');
            if(!empty($b['actual'][1]['undated']))$line('Sin fecha confirmada: '.$b['actual'][1]['undated'].' registros de salida sin asignación mensual.');
            foreach($b['actual'] as $i=>$r){
                if(isset($r['reviewFee']))$line(AdvisorReview::MONTHS[$i].' · Revisar cuota superior al canon: '.AdvisorAmounts::number($r['reviewFee']));
                if(isset($r['partialCapture']))$line(AdvisorReview::MONTHS[$i].' · Captación parcial o sin conciliar: '.AdvisorAmounts::number($r['partialCapture']).' ('.$r['coverage'].').');
            }
            $start();
            $line('Evolución del año    /    COP y contratos',true);
            $line('Barras en millones de COP, excepto desocupaciones en número. La raya azul representa el plan.');
            $line('Si no hay resultado, el número sobre la raya indica el plan. Las salidas se muestran en naranja.');
            foreach(['entryCop','studyCop',50,49] as $idx=>$k){
                $top=660-148*$idx;$baseline=$top-108;
                $put(35,$top,AdvisorAmounts::LABELS[$k],11,true);
                $peak=max([1,...array_column($b['actual'],$k),...array_column($b['plan'],$k)]);
                $page.="0.87 0.91 0.93 rg 35 $baseline 521 1 re f\n";
                foreach(AdvisorReview::MONTHS as $i=>$label){
                    $x=36+43*($i-1);$v=$b['actual'][$i][$k]??null;$p=$b['plan'][$i][$k]??null;
                    $vh=(int)round(83*($v??0)/$peak);$ph=(int)round(83*($p??0)/$peak);
                    if(isset($v))$page.=($idx>=2?'0.74 0.32 0.1':'0 0.47 0.42').' rg '.($x+9)." $baseline 22 $vh re f\n";
                    if(isset($p))$page.='0.10 0.26 0.50 rg '.($x+4).' '.($baseline+$ph-1)." 32 3 re f\n";
                    $value=$v??$p;
                    $put($x+8,$baseline+max($ph,$vh)+5,$value===null?'-':($k===50?(string)$value:number_format($value/1e6,1,',','.')),8,true);
                    $put($x+10,$baseline-12,mb_substr($label,0,3),8);
                }
            }
            $start();
            $line('Detalle por mes   /   Cánones en COP',true);
            $line('Resultado y plan por mes. La barra compara el saldo con el mayor valor absoluto. Naranja indica pérdida.');
            foreach([36=>'Mes',99=>'Altas',143=>'Canon altas',245=>'Salidas',295=>'Canon salidas',400=>'Saldo #',455=>'Saldo COP']as$x=>$title)
                $put($x,679,$title,9,true);
            $maxNet=max(1,...array_map('abs',array_filter(array_column($b['actual'],'netCop'),'is_numeric')));
            foreach(AdvisorReview::MONTHS+[13=>'Al corte'] as $i=>$label){
                $y=654-45*($i-1);
                if($i%2||$i===$m)$page.='0.92 0.96 0.98 rg 32 '.($y-24)." 530 43 re f\n";
                $put(36,$y,$label,9,true);$put(36,$y-15,'Plan',8);
                if($i<=12&&isset($b['actual'][$i]['netCop']))AdvisorVisual::bar($page,455,$y-23,92,$b['actual'][$i]['netCop']/$maxNet);
                foreach([99=>9,143=>'entryCop',245=>50,295=>49,400=>'net',455=>'netCop'] as $x=>$k){
                    foreach([0,1] as $isPlan){
                        $r=$i===13?$b[$isPlan?'budget':'sum']:$b[$isPlan?'plan':'actual'][$i];
                        $put($x,$y-15*$isPlan,AdvisorAmounts::number($r[$k]??null,AdvisorAmounts::isMoney($k)),9,!$isPlan);
                    }
                }
            }
        }
        if(!empty($data['comparison'])){
            $closed=$data['cut']>0&&$data['month']<=$data['cut'];
            $items=[];$max=[];
            foreach($data['comparison'] as $person){
                $p=$person['plan'];$a=$person['actual'];
                if(!($p[9]??0)&&!($a[9]??0)&&!($a['total']??0))continue;
                $r=$closed?$a:$p;
                $vals=[$r[9]??null,$r['entryCop']??null,...array_slice($person['rates'],0,4)];
                foreach($vals as $i=>$value)$max[$i]=max($max[$i]??0,$value??0);
                $items[]=[$person['name'],$vals,$p];
            }
            foreach(array_chunk($items,8) as $group){
                $start();
                $line($closed?'Resultados por asesor':'Metas por asesor',true);
                $line('Cada barra se compara con el máximo de su columna. El guion indica que falta una base comparable.');
                $line('Productividad en negocios por mes con meta. Los resultados se calculan solo en meses cerrados.');
                $xs=[36,108,226,307,388,470];
                foreach(['Negocios','Cánones COP','Eficacia','Eficiencia','Efectividad','Productividad'] as $i=>$title)
                    $put($xs[$i],660,$title,9,true);
                foreach($group as $j=>[$name,$vals,$p]){
                    $y=634-72*$j;
                    $put(36,$y,mb_substr($name,0,42),10,true);
                    $put(280,$y,'Meta de negocios  '.($p[9]??'—').'    /    Meta en COP  '.AdvisorAmounts::number($p['entryCop']??null),9);
                    foreach($vals as $i=>$value){
                        $x=$xs[$i];
                        $put($x,$y-18,$value===null?'—':($i<2?AdvisorAmounts::number($value,$i===1):AdvisorReview::format($i-2,$value)),9);
                        if($value===null||!$max[$i])continue;
                        $w=(int)round(($i===1?100:60)*$value/$max[$i]);
                        $page.=($i<2?'0 0.47 0.42':'0.12 0.36 0.61')." rg $x ".($y-30)." $w 5 re f\n";
                    }
                }
            }
        }
        if(!empty($data['movement'])&&$data['month']<=$data['cut']){
            $end=$data['month']?:$data['cut'];
            $allRows=[];
            foreach($data['movement'] as $person){
                $running=$person['running'][$end];
                if(!array_sum($running)&&isset($running['net']))continue;
                $allRows[]=[$person['name'],$person['months'][$end],$running];
            }
            $allRows[]=['Empresa',$data['amounts']['actual'][$end],AdvisorAmounts::totals($data['results'],$end)];
            foreach(array_chunk($allRows,13) as $group){
                $start();
                $line('Aporte por asesor    /    '.AdvisorReview::MONTHS[$end].' y acumulado a ese mes',true);
                $line('En cada columna se muestran contratos y cánones en COP. Salidas según asesor original.');
                $put(162,679,AdvisorReview::MONTHS[$end],10,true);
                $put(366,679,'Acumulado',10,true);
                foreach(['Entradas','Salidas','Saldo','Entradas','Salidas','Saldo'] as $i=>$title)$put(151+69*$i,660,$title,9,true);
                foreach($group as $j=>[$name,$one,$sum]){
                    $y=639-44*$j;
                    if($j%2)$page.='0.93 0.97 0.98 rg 31 '.($y-23)." 535 41 re f\n";
                    $wrapped=explode("\n",wordwrap($name,22,"\n",true));
                    $put(34,$y,$wrapped[0],8,true);
                    $put(34,$y-12,$wrapped[1]??'',8,true);
                    foreach([$one,$sum] as $side=>$r)foreach([[9,'entryCop'],[50,49],['net','netCop']] as $i=>[$n,$v]){
                        $x=151+69*($i+3*$side);
                        $put($x,$y,AdvisorAmounts::number($r[$n]??null,false),9,true);
                        $put($x,$y-14,AdvisorAmounts::number($r[$v]??null),8,$i===2);
                    }
                }
            }
        }
        foreach(array_chunk($data['observations']??[],10) as $group){
            $start();
            $line('Conversión observada    /    '.$data['period'],true);
            $line('Estudios por fecha de solicitud. Las entregas de aprobados pueden diferir de las ocupaciones del período.');
            $line('El guion identifica una base no disponible. Los porcentajes se calculan sobre los totales de cada fila.');
            if(count($group)===1){
                $a=$group[0]['actual'];
                $put(35,575,'Por solicitud mensual    /    Aprobados en azul y entregados en verde',12,true,'0 0.39 0.37');
                $scale=max([1,...array_column($data['results']??[],'aprobados'),...array_column($data['results']??[],'entregados')]);
                foreach(AdvisorReview::MONTHS as $i=>$month){
                    $x=37+43*($i-1);
                    $put($x,424,mb_substr($month,0,3),9);
                    foreach(['aprobados','entregados'] as $j=>$k){
                        $n=$data['results'][$i][$k]??null;
                        if($n===null)continue;
                        $height=round($n*105/$scale);
                        $left=$x+15*$j;
                        $page.=($j?'0 0.48 0.43':'0.11 0.39 0.64')." rg $left 440 13 $height re f\n";
                        $put($left,445+(int)$height,(string)$n,8,true);
                    }
                }
                $put(35,390,'Cómo aprovechar mejor cada estudio',13,true,'0 0.39 0.37');
                $put(35,366,'Una tarea puede generar varias solicitudes. La primera tasa compara el volumen de estudios con las tareas.',9);
                if(isset($a['aprobados'],$a['entregados'])&&$a['aprobados']>$a['entregados']){
                    $gap=$a['aprobados']-$a['entregados'];
                    $put(35,330,$gap.' aprobaciones sin entrega registrada',14,true);
                    $put(35,310,'Distingue los casos aún abiertos de los desistimientos. Empieza por los que solo requieren acordar la firma.',9);
                }
                $put(35,266,'Para tu próxima revisión',12,true,'0 0.39 0.37');
                $put(35,246,'Elige una entrega lograda y una operación que se detuvo. ¿Qué ayudó a cerrar la primera?',10);
                $put(35,226,'Anota una acción que puedas repetir y el apoyo que necesitas para avanzar con la segunda.',10);
            }
            foreach($group as $j=>$item){
                $y=661-60*$j;
                $a=$item['actual'];
                $put(35,$y,mb_substr($item['name'],0,32),10,true);
                $put(214,$y,($a['tasks']??'—').' tareas   /   '.($a['total']??'—').' estudios   /   '.($a['aprobados']??'—').' aprobados   /   '.($a['entregados']??'—').' entregados',9);
                foreach(['Estudios / tareas','Aprob. / estudios','Entregas / aprob.','Entregas / estudios','Entregas / tareas'] as $i=>$label){
                    $x=35+106*$i;
                    $put($x,$y-16,$label,8);
                    $rate=$item['rates'][$i];
                    $put($x,$y-30,isset($rate)?AdvisorReview::format(0,$rate):'—',8,true);
                    if(isset($rate))$page.='0 0.47 0.42 rg '.($x+40).' '.($y-30).' '.round(min($rate,100)*0.55)." 6 re f\n";
                }
            }
        }
        if(!empty($data['funnel'])){
            $start();
            $line('Conversión por asesor    /    Plan 2027',true);
            $line('Verde: período consultado o referencia de enero a noviembre de 2026 para el plan anual futuro.');
            $line('Azul: plan operativo 2027 del mes o del año. Las tareas se cuentan una sola vez.');
            $line('Una tarea puede generar varios estudios. El guion indica que no hay referencia comparable.');
            foreach(array_values($data['funnel']) as $j=>$person){
                $y=642-114*$j;
                $a=$person['actual'];
                $put(35,$y,$person['name'],11,true);
                $put(35,$y-17,'Base    '.($a['tasks']??'—').' tareas   /   '.($a['total']??'—').' estudios   /   '.($a['entregados']??'—').' entregas de aprobados',9);
                $put(35,$y-31,'Plan     '.$person['tasks'].' tareas   /   '.$person['studies'].' estudios   /   '.$person['deals'].' negocios',9,true);
                if(($person['extra']??0)>0)$put(300,$y-31,'Con igual volumen de estudios: +'.$person['extra'].' entregas para lograr la tasa.',8,true);
                foreach($person['rates'] as $i=>$pair){
                    $x=35+265*$i;
                    $put($x,$y-50,$i?'Entregas por 100 estudios':'Estudios por 100 tareas',9,true);
                    foreach($pair as $index=>$value){
                        $top=$y-66-14*$index;
                        $put($x,$top,$value===null?'—':AdvisorReview::format(0,$value),9);
                        if($value===null)continue;
                        $width=(int)round(170*$value/max(100,...$pair));
                        $page.=($index?'0.12 0.36 0.61':'0 0.47 0.42').' rg '.($x+60)." $top $width 7 re f\n";
                    }
                }
            }
        }
        if(!empty($data['funnel'])&&isset(array_values($data['funnel'])[0]['stages'])){
            $start();
            $line('Metas de conversión por etapa    /    2027',true);
            $line('Aprobaciones propuestas. Se reparte la mejora relativa entre aprobación y cierre.');
            $line('Azul: meta. Verde: base disponible. Cada tasa se calcula sobre el volumen de la etapa anterior.');
            $steps=$data['funnel'];
            if(isset($data['funnelTotal']))$steps[]=$data['funnelTotal'];
            foreach(array_values($steps) as $j=>$item){
                $y=655-97*$j;
                $put(35,$y,$item['name'],10,true);
                $put(210,$y,$item['tasks'].' tareas   /   '.$item['studies'].' estudios   /   '.($item['approved']??'—').' aprobados   /   '.$item['deals'].' entregas',9);
                foreach(['Estudios / tareas','Aprob. / estudios','Entregas / aprob.','Entregas / estudios','Entregas / tareas'] as $i=>$label){
                    $x=35+106*$i;
                    $put($x,$y-19,$label,8,true);
                    foreach($item['stages'][$i] as $pos=>$rate){
                        $top=$y-52+17*$pos;
                        $put($x,$top,isset($rate)?AdvisorReview::format(0,$rate):'—',8);
                        if(isset($rate)){
                            $w=round(min($rate,100)*0.55);
                            $page.=($pos?'0.12 0.36 0.61':'0 0.47 0.42').' rg '.($x+40)." $top $w 6 re f\n";
                        }
                    }
                }
            }
        }
        $pages[]=$page;
        return $pages;
    }

    public static function encode(array $pages):string
    {
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];$kids=[];$next=5;
        foreach($pages as$content){$page=$next++;$stream=$next++;$kids[]=$page.' 0 R';$objects[$page]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$stream.' 0 R >>';$objects[$stream]='<< /Length '.strlen($content).">>\nstream\n".$content."endstream";}$objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n";$offsets=[];foreach($objects as$id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 $next\n0000000000 65535 f \n";for($id=1;$id<$next;$id++)$pdf.=sprintf('%010d 00000 n ', $offsets[$id])."\n";$pdf.="trailer\n<< /Size $next /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";return $pdf;
    }
}
