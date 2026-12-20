<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorVisual
{
    public static function footer(string &$page,callable $put,bool $alliance=false):void
    {
        $page.="0.98 0.94 0.88 rg 0 0 595 29 re f\n";
        $put(34,17,'ESTE INFORME ES PERSONAL Y DE ALTA CONFIDENCIALIDAD. NO PUEDE SER DISTRIBUIDO.',9,true,'0.44 0.20 0.05');
        $put(34,6,$alliance?'Toda divulgación no autorizada se revisará conforme a los compromisos de confidencialidad de la alianza.':
            'En caso de divulgación no autorizada, se aplicarán las normas de confidencialidad del Reglamento Interno de Trabajo.',8);
    }

    public static function value($text):?float
    {
        $n=str_replace(['.',' %',' *',','],['','','','.'],(string)$text);
        return is_numeric($n)?(float)$n:null;
    }

    public static function bar(string &$page,int $x,int $y,int $width,?float $ratio,float $scale=1.0,bool $mark=false):void
    {
        if($ratio===null||$scale<=0)return;
        $page.="0.86 0.91 0.94 rg $x $y $width 6 re f\n";
        $w=(int)round(min(1,abs($ratio)/$scale)*$width);
        $ink=$ratio<0?'0.77 0.33 0.12':($mark&&$ratio<1?'0.11 0.39 0.64':'0 0.48 0.43');
        if($w)$page.="$ink rg $x $y $w 6 re f\n";
        if($mark)$page.='0.06 0.17 0.28 rg '.($x+round($width/$scale)).' '.($y-3)." 2 12 re f\n";
    }

    public static function scorecard(string &$page,callable $put,array $report):void
    {
        $annual=!empty($report['annual']);
        $put(35,700,$annual?'01    Tu avance al corte':'01    Tu mes frente al plan',13,true,'0 0.39 0.37');
        $put(267,700,'La marca vertical indica el 100 % de la meta.',9);
        $rows=$report['activity'];
        if($annual){
            $rows=[];
            foreach($report['progress']['rows'] as [$label,$done,$goal,$rate]){
                $gap=$goal!=='—'&&$done!=='—'?number_format(max(0,self::value($goal)-self::value($done)),0,',','.'):'—';
                $rows[]=[$label,null,$done,$goal,$rate,$gap];
            }
        }
        $scale=max(1.15,max(array_map(static fn($r)=>(self::value($r[4])??0)/100,$rows)?:[0]));
        foreach([35=>'Actividad',171=>'Real',243=>'Meta',323=>'Cumplimiento',486=>'Falta al corte'] as $x=>$s)$put($x,677,$s,9,true);
        foreach($rows as $i=>[$label,$prev,$real,$goal,$rate,$gap]){
            $y=654-33*$i;
            $put(35,$y,$label,10,true);
            if($prev!==null)$put(35,$y-12,'Anterior  '.$prev,8);
            $put(171,$y,$real,9,true);$put(243,$y,$goal,9);
            $v=self::value($rate);
            self::bar($page,323,$y,98,$v===null?null:$v/100,$scale,true);
            $put(430,$y,$rate,9,true);$put(486,$y,$gap,9);
        }
        $put(35,456,'02    Cuatro indicadores para orientar tu gestión',13,true,'0 0.39 0.37');
        foreach($report['rates'] as $i=>[$label,$formula,$real,$goal]){
            $x=35+267*($i%2);$y=421-63*intdiv($i,2);
            $page.="0.94 0.97 0.98 rg $x ".($y-30)." 257 56 re f\n";
            $put($x+8,$y+9,$label,10,true);
            $put($x+95,$y+9,$real.'   /   '.$goal,10,true);
            $put($x+8,$y-6,$formula,8);
            $g=self::value($goal);$v=self::value($real);
            $factor=$g>0&&isset($v)?$v/$g:null;
            self::bar($page,$x+8,$y-21,230,$factor,max(1.15,$factor??0),true);
        }
        $put(35,310,'Resultado / referencia. * Eficiencia piloto. Efectividad según el plan de entregas por estudio. Importes en COP.',9);
        $put(35,298,'Atención excluye captados, recaptados, vendidos y duplicados. Un guion indica que falta información.',9);
    }

    public static function portfolio(string &$page,callable $put,array $mix):void
    {
        foreach(['tipo'=>'Tipo de inmueble','barrio'=>'Zona del anuncio'] as $key=>$title){
            $x=$key==='tipo'?35:304;
            $put($x,691,$title,13,true,'0 0.39 0.37');
            $items=$mix[$key]??[];
            arsort($items);
            $top=max([1,...array_values($items)]);
            $y=656;
            foreach(array_slice($items,0,5,true) as $label=>$n){
                $put($x,$y,mb_strimwidth((string)$label,0,21,'…'),9,true);
                self::bar($page,$x+112,$y,93,$n/$top);
                $put($x+215,$y,(string)$n,10,true);
                $y-=26;
            }
        }
        $put(35,521,'Publicaciones propias al consultar. Cada columna usa su mayor cantidad como referencia.',9);
        $page.="0.89 0.96 0.94 rg 35 450 525 52 re f\n";
        $put(46,484,'Antes de ofrecer una visita',11,true,'0 0.37 0.32');
        $put(46,464,'Confirma el precio y la disponibilidad. Prepara otra opción en una zona que el cliente haya aceptado.',10);
    }

    public static function demand(string &$page,callable $put,array $stats):void
    {
        $put(35,699,'Qué sabemos de cada búsqueda',14,true,'0 0.39 0.37');
        $total=$stats['total'];
        $put(35,676,"Base de atención · $total búsquedas. Cada barra indica qué parte tiene ese dato registrado.",10);
        foreach(['zones'=>'Barrio pedido','limit'=>'Presupuesto máximo'] as $key=>$title){
            $y=$key==='zones'?648:623;
            $n=$stats[$key]??null;
            $put(35,$y,$title,10,true);
            self::bar($page,178,$y,212,isset($n)&&$total>0?$n/$total:null);
            $put(404,$y,($n??'—').' / '.$total.'     '.AdvisorReview::pct($n,$total),10,true);
        }
        $page.="0.89 0.96 0.94 rg 35 560 525 43 re f\n";
        $put(45,586,'Tu próxima llamada',10,true,'0 0.39 0.37');
        $put(45,571,'Pregunta qué otras zonas aceptaría y cuánto pagaría en total. Así podrás ofrecer una alternativa útil.',10);
    }
}
