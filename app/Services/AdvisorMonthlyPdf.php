<?php
declare(strict_types=1);
namespace App\Services;
final class AdvisorMonthlyPdf
{
    public static function render(array $data):string
    {
        $pages=[];$page='';$y=0;
        $put=function(int $x,int $y,string $s,int $size=10,bool $bold=false,string $color='0.08 0.21 0.31')use(&$page){
            $str=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',preg_replace('/[\x00-\x1F]/u',' ',$s));
            $page.="$color rg BT /".($bold?'F2':'F1')." $size Tf $x $y Td (".strtr($str,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj ET\n";
        };
        $start=function()use(&$page,&$pages,&$y,$data,$put){
            if($page!=='')$pages[]=$page;
            $page="0.07 0.21 0.33 rg 0 760 595 82 re f\n";
            $put(35,810,'SKC    /    EVALUACIÓN COMERCIAL     ·     '.$data['period'],11,true,'1 1 1');
            $put(35,781,$data['name'],17,true,'1 1 1');
            $put(35,25,'Gestión Financiera   |   '.$data['date'].'   |   Uso individual   |   Página '.(count($pages)+1),9);
            $y=733;
        };
        $start();
        $line=function(string $s,bool $b=false)use(&$y,$put,$start){
            if($y<56)$start();
            $put(35,$y,$s,$b?12:10,$b,$b?'0 0.39 0.38':'0.08 0.21 0.31');
            $y-=$b?22:15;
        };
        $line('Resultados del mes',true);
        foreach($data['metrics'] as [$label,$goal,$real,$rate]){
            $line($label.'     |     Meta '.$goal.'     |     Resultado '.$real.'     |     Cumplimiento '.$rate);
        }
        $y-=10;$line('Indicadores y conversiones',true);
        foreach($data['kpi'] as [$name,$formula,$rate]){
            $line("$name    ·    $formula    ·    $rate");
        }
        $line('Conversión requerida del mes en negocios por estudio    ·    '.$data['targetRate']);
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
        $pages[]=$page;
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];$kids=[];$next=5;
        foreach($pages as$content){$page=$next++;$stream=$next++;$kids[]=$page.' 0 R';$objects[$page]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$stream.' 0 R >>';$objects[$stream]='<< /Length '.strlen($content).">>\nstream\n".$content."endstream";}$objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$pdf="%PDF-1.4\n";$offsets=[];foreach($objects as$id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 $next\n0000000000 65535 f \n";for($id=1;$id<$next;$id++)$pdf.=sprintf('%010d 00000 n ', $offsets[$id])."\n";$pdf.="trailer\n<< /Size $next /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";return $pdf;
    }
}
