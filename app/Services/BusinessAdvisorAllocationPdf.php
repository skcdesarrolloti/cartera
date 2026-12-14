<?php
declare(strict_types=1);
namespace App\Services;

/** PDF de tablas guardadas; fuentes Type1 y texto seleccionable para carga manual. */
final class BusinessAdvisorAllocationPdf
{
    private static function text(string $s):string{$s=preg_replace('/[\x00-\x1F]/u',' ',$s);$s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s)?:'';return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$s);}
    public static function render(array $snapshot,string $only=''):string
    {
        $r=$snapshot['result'];$t=$snapshot['plan']['target']??$r['target'];$pages=[];$months=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];$money=static fn($v)=>number_format((float)$v,2,',','.');
        $canvas='';$put=static function(float $x,float $y,string $text,int $size=10,bool $bold=false)use(&$canvas){$canvas.='BT /'.($bold?'F2':'F1').' '.$size.' Tf 0.10 0.20 0.31 rg 1 0 0 1 '.$x.' '.$y.' Tm ('.self::text($text).") Tj ET\n";};
        $line=static function(float $y)use(&$canvas){$canvas.="0.82 0.87 0.91 RG 32 $y m 810 $y l S\n";};
        $header=static function(string $title)use(&$canvas,$put,$line,$snapshot,$t){$canvas='';$put(32,555,'SuCasa Inmobiliaria | Gestión Financiera',13,true);$put(32,528,$title,19,true);$put(32,506,'Presupuesto '.$t['year'].' | Arrendamientos | Versión de reparto '.$snapshot['id'],10);$put(32,488,'Plan global: versión '.$t['movement_version'].' | '.($t['adopted']?'Plan guardado':'Propuesta global').' | Guardado '.$snapshot['created_at'],9);$line(475);};
        $footer=static function()use($put){$put(32,43,'Cantidad: ocupaciones nuevas. Valor COP: suma de cánones mensuales incorporados por nuevos contratos.',9);$put(32,28,'No es facturación anual, comisión propia ni recaudo. Documento para digitación manual; no publica por API.',8);};
        if($only===''){$header('Reparto comercial del equipo');$put(32,448,'Meta: '.$t['count'].' negocios | Cánones incorporados: $ '.$money($t['canon']),12,true);$put(32,423,'Asesor / consultor',10,true);$put(320,423,'Meses con meta',10,true);$put(470,423,'Negocios',10,true);$put(580,423,'Valor COP',10,true);$y=394;
            foreach($r['advisors']as$a){$name=$a['name'];$parts=mb_str_split($name,35);foreach(array_slice($parts,0,2)as$i=>$part)$put(32,$y-13*$i,$part,10,true);$put(320,$y,($months[$a['start']-1]??'?').' - '.($months[$a['end']-1]??'?'));$put(470,$y,(string)$a['count']);$put(580,$y,$money($a['canon']));$line($y-22);$y-=44;if($y<130){$footer();$pages[]=$canvas;$header('Reparto comercial del equipo (continuación)');$y=435;}}
            $put(32,$y-4,'Total asignado: '.$r['count'].' negocios | $ '.$money($r['canon']),12,true);$put(32,$y-24,'Diferencia con meta global: '.$r['count_gap'].' negocios | $ '.$money($r['canon_gap']),10);$footer();$pages[]=$canvas;}
        foreach($r['advisors']as$id=>$a){if($only!==''&&$only!==$id)continue;$header('Asignación mensual individual');$put(32,448,$a['name'],16,true);$put(32,425,'Total anual: '.$a['count'].' negocios | Valor: $ '.$money($a['canon']),13,true);$put(32,404,'Meses de asignación: '.($months[$a['start']-1]??'?').' a '.($months[$a['end']-1]??'?').'.',10);
            foreach([0,6]as$part){$y=$part===0?365:255;$put(32,$y,'Indicador',10,true);for($i=0;$i<6;$i++)$put(170+105*$i,$y,$months[$part+$i],10,true);$line($y-10);$put(32,$y-35,'Cantidad',10,true);$put(32,$y-65,'Valor COP',10,true);for($i=0;$i<6;$i++){$cell=$a['months'][$part+$i+1];$put(170+105*$i,$y-35,(string)$cell['count'],12,true);$put(170+105*$i,$y-65,$money($cell['canon']),9);}$line($y-80);}
            $put(32,132,'Control: sustituir la versión anterior del mismo asesor y año; no sumar versiones.',10,true);$put(32,112,'Verificar cantidades y valores de los doce meses y el total anual después de digitarlos.',10);$footer();$pages[]=$canvas;
        }
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];$kids=[];$next=5;
        foreach($pages as$content){$page=$next++;$stream=$next++;$kids[]=$page.' 0 R';$objects[$page]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$stream.' 0 R >>';$objects[$stream]='<< /Length '.strlen($content).">>\nstream\n".$content."endstream";}$objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n";$offsets=[];foreach($objects as$id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 $next\n0000000000 65535 f \n";for($id=1;$id<$next;$id++)$pdf.=sprintf('%010d 00000 n ', $offsets[$id])."\n";$pdf.="trailer\n<< /Size $next /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";return $pdf;
    }
}
