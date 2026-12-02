<?php
declare(strict_types=1);
namespace App\Services;

/** Interpreta los totales ya presentados; no cambia fórmulas, clasificaciones ni saldos. */
final class BalanceDiagnosticService
{
    private function value(array $values, string $key): ?float
    {
        return isset($values[$key]) && is_numeric($values[$key]) ? (float)$values[$key] : null;
    }

    private function ratio(?float $value, ?float $base): ?float
    {
        return $value!==null && $base!==null && $base>0 ? $value/$base*100 : null;
    }

    private function money(?float $value): string
    {
        return $value===null ? 'Sin dato' : '$'.number_format($value,2,',','.');
    }

    private function pct(?float $value, string $unit='%'): string
    {
        return $value===null ? 'Sin base válida' : number_format($value,2,',','.').$unit;
    }

    private function finding(string $title, string $evidence, string $meaning, string $action): array
    {
        return compact('title','evidence','meaning','action');
    }

    public function build(array $actual, array $previous, array $accountRows): array
    {
        $keys=['activo_total','activo_corriente','activo_no_corriente','pasivo_total','pasivo_corriente','pasivo_no_corriente','patrimonio'];
        $a=$p=[];
        foreach($keys as$key){$a[$key]=$this->value($actual,$key);$p[$key]=$this->value($previous,$key);}
        $difference=static fn($left,$right)=>$left!==null&&$right!==null?$left-$right:null;
        $control=static fn($v)=>$v['activo_total']!==null&&$v['pasivo_total']!==null&&$v['patrimonio']!==null?round($v['activo_total']-$v['pasivo_total']-$v['patrimonio'],2):null;
        $ac=$a['activo_corriente'];$pc=$a['pasivo_corriente'];$assets=$a['activo_total'];$debt=$a['pasivo_total'];$equity=$a['patrimonio'];
        $wc=$difference($ac,$pc);$oldWc=$difference($p['activo_corriente'],$p['pasivo_corriente']);
        $delta=[];foreach($keys as$key)$delta[$key]=$difference($a[$key],$p[$key]);
        $vertical=$horizontal=[];
        if($assets!==null){
            $vertical[]=$this->finding('Composición del activo',
                'Corriente: '.$this->money($ac).' ('.$this->pct($this->ratio($ac,$assets)).' del activo). No corriente: '.$this->money($a['activo_no_corriente']).' ('.$this->pct($this->ratio($a['activo_no_corriente'],$assets)).').',
                'La participación corriente describe la estructura, no la disponibilidad inmediata de dinero. Un aumento del activo puede incluir importes inmovilizados o de difícil recuperación.',
                'Confirmar recuperabilidad, restricciones y separación de recursos propios y de terceros; los análisis específicos de cartera e inventarios se revisan aparte.');
            $vertical[]=$this->finding('Respaldo patrimonial y obligaciones',
                'Pasivo/Activo: '.$this->pct($this->ratio($debt,$assets)).'. Patrimonio/Activo: '.$this->pct($this->ratio($equity,$assets)).'. Patrimonio: '.$this->money($equity).'.',
                $equity!==null&&$equity<0?'El patrimonio registrado es negativo: requiere revisión prioritaria de pérdidas y de la continuidad financiera.':'Estos pesos muestran cuánto del activo corresponde a obligaciones y cuánto a patrimonio contable. El pasivo total no equivale exclusivamente a préstamos bancarios.',
                'Distinguir deuda financiera, obligaciones operativas y recursos de terceros antes de evaluar apalancamiento o comparar con otras empresas. No se aplica un límite sectorial inventado.');
            $vertical[]=$this->finding('Vencimientos y margen corriente',
                'Pasivo corriente/Pasivo total: '.$this->pct($this->ratio($pc,$debt)).'. Capital de trabajo = AC − PC = '.$this->money($wc).'.',
                $wc===null?'Faltan importes para evaluar el margen corriente.':($wc<0?'Los pasivos corrientes superan los activos corrientes al corte. Es una señal para examinar el calendario de cobros y pagos.':($wc>0?'Los activos corrientes superan los pasivos corrientes al corte. Ese margen contable no garantiza caja libre para pagos o dividendos.':'El margen corriente es cero: no hay excedente contable entre ambos grupos.')),
                'Validar la clasificación corriente/no corriente en la matriz con los vencimientos reales. Contrastar el margen con caja propia disponible y compromisos de pago.');
        }
        $result=0.0;$capital=0.0;$reserve=0.0;$hasResult=$hasCapital=$hasReserve=false;
        $drivers=[];$notComparable=0;
        foreach($accountRows as$row){$code=(string)($row['cuenta_aux']??'');if(!preg_match('/^[123]/',$code))continue;
            $current=($row['present_year']??true)?$this->value($row,'total_year'):null;
            $base=($row['present_compare_year']??true)?$this->value($row,'total_compare_year'):null;
            if($current!==null){if(str_starts_with($code,'36')||str_starts_with($code,'37')){$result+=$current;$hasResult=true;}if(str_starts_with($code,'31')){$capital+=$current;$hasCapital=true;}if(str_starts_with($code,'33')){$reserve+=$current;$hasReserve=true;}}
            if($current===null||$base===null){$notComparable++;continue;}
            $change=round($current-$base,2);if(abs($change)<.005)continue;
            $drivers[]=['code'=>$code,'name'=>(string)($row['nombre']??('Cuenta '.$code)),'previous'=>$base,'actual'=>$current,'change'=>$change];
        }
        if($equity!==null)$vertical[]=$this->finding('De qué está compuesto el patrimonio',
            'Capital (31): '.$this->money($hasCapital?$capital:null).'. Reservas (33): '.$this->money($hasReserve?$reserve:null).'. Resultados del ejercicio y anteriores (36 + 37): '.$this->money($hasResult?$result:null).'.',
            'El resultado registrado, los aportes y las reservas tienen orígenes diferentes. El desglose patrimonial muestra también los demás componentes y su control contra el Balance.',
            'Conciliar resultados con el PYG y revisar soportes de aportes y apropiaciones. Una reserva no crea caja y el patrimonio total no es una autorización de reparto.');
        if($delta['activo_total']!==null){
            $da=$delta['activo_total'];$dl=$delta['pasivo_total'];$de=$delta['patrimonio'];
            $horizontal[]=$this->finding('Cambio del tamaño del balance',
                'Δ Activo: '.$this->money($da).' ('.$this->pct($this->ratio($da,$p['activo_total'])).'). Δ Pasivo: '.$this->money($dl).'. Δ Patrimonio: '.$this->money($de).'.',
                'El cambio del activo se contrasta con los cambios del pasivo y del patrimonio. Es una relación contable entre saldos, no un flujo comprobado de financiación o de efectivo.',
                'Revisar las cuentas con mayores movimientos y sus soportes. No calificar automáticamente como favorable un aumento de activos o como desfavorable un aumento de pasivos.');
            $oldShare=$this->ratio($p['patrimonio'],$p['activo_total']);$newShare=$this->ratio($equity,$assets);
            $horizontal[]=$this->finding('Cambio en el respaldo patrimonial',
                'Patrimonio/Activo: '.$this->pct($oldShare).' → '.$this->pct($newShare).'. Cambio: '.$this->pct($difference($newShare,$oldShare),' puntos porcentuales').'.',
                'La variación de participación muestra cómo cambia el peso del patrimonio respecto del activo. No demuestra por sí sola rentabilidad ni calidad de los resultados.',
                'Separar aportes, utilidades, pérdidas, reservas y ajustes para explicar el movimiento; no confundir la variación patrimonial con utilidad nueva.');
            $horizontal[]=$this->finding('Evolución del margen corriente',
                'Capital de trabajo base: '.$this->money($oldWc).'; actual: '.$this->money($wc).'; cambio: '.$this->money($difference($wc,$oldWc)).'. Δ AC: '.$this->money($delta['activo_corriente']).'; Δ PC: '.$this->money($delta['pasivo_corriente']).'.',
                'El cambio del margen se explica por Δ AC − Δ PC. Puede reflejar movimientos de saldos y reclasificaciones, por lo que no equivale a generación de caja.',
                'Comprobar vencimientos y naturaleza de los saldos. Si cambia la clasificación de la matriz, revisar el efecto sobre ambos cortes antes de atribuirlo a gestión operativa.');
        }
        usort($drivers,static fn($x,$y)=>abs($y['change'])<=>abs($x['change']));
        $currentControl=$control($a);$previousControl=$control($p);
        return ['vertical'=>$vertical,'horizontal'=>$horizontal,'drivers'=>array_slice($drivers,0,5),'not_comparable'=>$notComparable,
            'actual_control'=>$currentControl,'previous_control'=>$previousControl,
            'bridge'=>$delta['activo_total']!==null&&$delta['pasivo_total']!==null&&$delta['patrimonio']!==null?round($delta['activo_total']-$delta['pasivo_total']-$delta['patrimonio'],2):null,
            'reconciled'=>$currentControl!==null&&$previousControl!==null&&abs($currentControl)<=.01&&abs($previousControl)<=.01];
    }
}
