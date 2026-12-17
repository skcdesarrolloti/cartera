<?php
declare(strict_types=1);
namespace App\Services;

/** Review document only: projected values never become actual accounting entries. */
final class InvestmentCommissionVoucher
{
    public static function data(array $snapshot,int $month):array
    {
        if($month<1||$month>12||!($snapshot['adopted']??false))throw new \InvalidArgumentException('Selecciona un mes y una versión aprobada.');
        $config=$snapshot['plan']['investment_budget'];$result=$snapshot['calculation'];$rows=[];$net=0.;$fee=0.;$gross=0.;
        foreach($config['instruments']as$r){if(!($r['separate_fund_fee']??false)||$r['state']==='cancelled'||$config['status']==='none')continue;
            $c=$result['instruments'][$r['id']];$f=$c['fund_commissions'][$month]??null;$g=$c['gross'][$month]??null;
            if($f===null||$g===null)throw new \InvalidArgumentException('La comisión del mes está pendiente.');
            $a=$c['accumulation']['months'][$month];$rows[]=['entity'=>$r['entity'],'reference'=>$r['reference'],'fee_ea'=>$r['fund_fee_ea'],'net_ea'=>$r['method']==='rate'?$r['rate_pct']:$r['variable_rates'][$month],'opening'=>$a['opening'],'closing'=>$a['closing'],'net'=>$a['gross'],'fee'=>$f,'gross'=>$g];$net+=$a['gross'];$fee+=$f;$gross+=$g;
        }
        if(!$rows)throw new \InvalidArgumentException('Esta versión no separa comisiones de fiducias.');
        return ['year'=>$config['year'],'month'=>$month,'version'=>(int)$snapshot['id'],'saved'=>$snapshot['created_at'],'rows'=>$rows,'gross'=>round($gross,2),'fee'=>round($fee,2),'net'=>round($net,2),'debits'=>round($gross+$fee,2),'credits'=>round($gross+$fee,2)];
    }
    private static function escape(string $s):string
    {
        $s=preg_replace('/[\x00-\x1F]/u',' ',$s);$s=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s)?:'';
        return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$s);
    }
    public static function pdf(array $d):string
    {
        $canvas='';$put=static function(int $y,string $text,int $size=10,bool $bold=false)use(&$canvas){$canvas.='BT /'.($bold?'F2':'F1').' '.$size.' Tf 0.08 0.20 0.32 rg 1 0 0 1 36 '.$y.' Tm ('.self::escape($text).") Tj ET\n";};
        $money=static fn($v)=>'$ '.number_format((float)$v,2,',','.');
        $put(800,'SKC | Documento de inversiones para revisión en SIMI',16,true);
        $put(776,'PRESUPUESTO ESTIMADO - NO ES UN COMPROBANTE REAL CONTABILIZADO',10,true);
        $put(755,sprintf('Período: %04d-%02d | Portafolio aprobado v%d | Guardado: %s',$d['year'],$d['month'],$d['version'],$d['saved']),9);
        $put(734,'Al registrar un período real, sustituir la estimación por el extracto y la comisión certificada.',9);
        $put(720,'Auxiliar de inversión pendiente de confirmar en SIMI (1245 es agrupadora, no auxiliar).',9);
        $y=696;
        foreach($d['rows']as$r){
            $put($y,mb_substr($r['entity'].' | '.$r['reference'],0,85),11,true);$y-=18;
            $put($y,'Saldo inicial: '.$money($r['opening']).' | Saldo final: '.$money($r['closing']),9);$y-=16;
            $put($y,'Rentabilidad neta EA: '.number_format($r['net_ea'],4,',','.').'% | Comisión EA: '.number_format($r['fee_ea'],2,',','.').'%',9);$y-=16;
            $put($y,'Ingreso bruto: '.$money($r['gross']).' - comisión: '.$money($r['fee']).' = neto: '.$money($r['net']),9,true);$y-=21;
            $put($y,'PROPUESTA DE ASIENTO | Cuenta / concepto                         Débito                  Crédito',9,true);$y-=17;
            $entries=[['Auxiliar inversión (confirmar): causación',$r['gross'],0.],['42100503 Rendimientos: ingreso bruto',0.,$r['gross']],['53051505 Comisión interna del fondo',$r['fee'],0.],['Auxiliar inversión (confirmar): comisión',0.,$r['fee']]];
            foreach($entries as[$label,$debit,$credit]){$put($y,$label.' | D: '.$money($debit).' | C: '.$money($credit),9);$y-=16;}$y-=18;
        }
        $put($y,'TOTAL FIDUCIAS: bruto '.$money($d['gross']).' - gasto '.$money($d['fee']).' = neto '.$money($d['net']),10,true);$y-=20;
        $put($y,'Débitos: '.$money($d['debits']).' | Créditos: '.$money($d['credits']).' | Diferencia: $ 0,00',10,true);$y-=26;
        foreach(['Cálculo: saldo anterior de cada día x [(1 + comisión EA/100)^(1/365) - 1].','El ingreso se aumenta por la misma comisión: no se vuelve a reducir el saldo neto del fondo.','Sin retiros previstos: no se propone un movimiento de caja ni otro aporte de capital.','Ban100, sus intereses y su retención se controlan por separado; no integran este asiento.','Las otras comisiones bancarias presupuestadas en 53051505 tampoco integran este documento.','Control de duplicados: un comprobante por entidad, contrato y período; sustituir, no sumar versiones.','Antes del registro real: confirmar soporte, tercero y auxiliar con el responsable contable.']as$line){$put($y,$line,9);$y-=16;}
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'<< /Type /Pages /Count 1 /Kids [5 0 R] >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',5=>'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents 6 0 R >>',6=>'<< /Length '.strlen($canvas).">>\nstream\n".$canvas.'endstream'];
        $pdf="%PDF-1.4\n";$offsets=[];foreach($objects as$id=>$obj){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$obj\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 7\n0000000000 65535 f \n";foreach($offsets as$offset)$pdf.=sprintf('%010d 00000 n ', $offset)."\n";
        return $pdf."trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}
