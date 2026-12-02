<?php
declare(strict_types=1);
namespace App\Services;

/** Construye el informe comparativo desde las mismas fuentes reales, sin guardar cambios. */
final class AccountMatrixAuditService
{
  private const HEADERS=['Cuenta','Descripción','NIIF COP','Gerencial COP','Diferencia COP','Categoría NIIF','Categoría Gerencial','Lectura y soporte'];

  private function start(string $name,string $title,array $data,string $note=''): array
  {
    return ['name'=>$name,'widths'=>[17,58,24,24,22,22,24,68],'rows'=>[
      ['cells'=>[$title],'style'=>'title','height'=>26],
      ['cells'=>['Gestión Financiera. Corte '.sprintf('%04d-%02d',$data['year'],$data['month']).'. Consulta: '.$data['consulted_at']],'style'=>'note'],
      ['cells'=>[$note],'style'=>'note'],['cells'=>[]],['cells'=>self::HEADERS,'style'=>'header','height'=>36]]];
  }

  private function add(array &$sheet,array $cells,string $style='',int $height=36): int
  {
    if(count($cells)===4&&$cells[0]===''){
      $n=$this->value($cells[2]);$g=$this->value($cells[3]);$row=count($sheet['rows'])+1;
      $cells[]=$this->formula('=ROUND(C'.$row.'-D'.$row.',2)',$n!==null&&$g!==null?$n-$g:null);
    }
    $sheet['rows'][]=['cells'=>$cells,'style'=>$style,'height'=>$height];return count($sheet['rows']);
  }

  private function formula(string $formula,?float $value): mixed
  {
    return $value===null?null:['formula'=>$formula,'value'=>round($value,2)];
  }

  private function value(mixed $cell): ?float
  {
    $value=is_array($cell)?($cell['value']??null):$cell;
    return is_numeric($value)?(float)$value:null;
  }

  private function subtotal(array &$sheet,string $label,array $references,array $available,string $style='subtotal'): array
  {
    $values=[];$cells=['',$label];
    foreach (['niif','gerencial'] as $i=>$profile) {
      $sum=0.0;foreach($references as $ref)$sum+=$this->value($sheet['rows'][$ref-1]['cells'][$i+2]??null)??0;
      $values[$profile]=$available[$profile]?round($sum,2):null;
      $column=$i===0?'C':'D';$cells[]=$this->formula($references===[]?'=0':'=SUM('.implode(',',array_map(fn($r)=>$column.$r,$references)).')',$values[$profile]);
    }
    $row=count($sheet['rows'])+1;
    $cells[]=$this->formula('=ROUND(C'.$row.'-D'.$row.',2)',$values['niif']!==null&&$values['gerencial']!==null?$values['niif']-$values['gerencial']:null);
    return ['row'=>$this->add($sheet,$cells,$style),'values'=>$values];
  }

  private function reference(array &$sheet,string $label,string $source,array $result): array
  {
    $cells=['',$label];foreach(['niif','gerencial']as$i=>$p)$cells[]=$this->formula("='".$source."'!".($i===0?'C':'D').$result['row'],$result['values'][$p]);
    $row=count($sheet['rows'])+1;$n=$result['values']['niif'];$g=$result['values']['gerencial'];
    $cells[]=$this->formula('=ROUND(C'.$row.'-D'.$row.',2)',$n!==null&&$g!==null?$n-$g:null);
    return ['row'=>$this->add($sheet,$cells),'values'=>$result['values']];
  }

  private function accounts(array $data): array
  {
    $rows=[];$codes=array_map('strval',array_keys($data['rules']));
    foreach($data['catalog']as$c){$rows[(string)$c['cuenta_aux']]=$c;$codes[]=(string)$c['cuenta_aux'];}
    foreach(['niif','gerencial']as$p){foreach($data['balance'][$p]['values']??[]as$code=>$v)$rows[(string)$code]??=['cuenta_aux'=>(string)$code,'nombre'=>'Cuenta '.$code];foreach($data['profiles'][$p]??[]as$m=>$accounts)if((int)$m<=$data['month'])foreach($accounts as$code=>$a)$rows[(string)$code]??=['cuenta_aux'=>(string)$code,'nombre'=>$a['name']];}
    ksort($rows,SORT_STRING);$reader=new BalanceMatrixService();$classifier=new ResultadoClassificationService();
    foreach($rows as$code=>&$row){$code=(string)$code;$rule=$data['rules'][$code]??[];$row['kind']=$reader->accountKind($code,$codes,$data['rules']);
      $row['raw']=$data['raw'][$data['month']][$code]['value']??null;
      foreach(['niif','gerencial']as$p){$effective=$rule;if(trim((string)($rule['categoria_'.$p]??''))!=='')$effective['clasificacion_indicador']=$rule['categoria_'.$p];
        $row[$p]['flag']=(int)($rule['aplica_'.$p]??2);$row[$p]['category']=(string)($effective['clasificacion_indicador']??'');
        $row[$p]['bucket']=$data['balance'][$p]['classes'][$code]??$reader->bucket($code,$effective);
        $row[$p]['balance']=$data['balance'][$p]['values'][$code]??null;
        $row[$p]['group']=substr($classifier->effectiveCode($code,$row[$p]['category']),0,2);
        $months=[];foreach($data['profiles'][$p]??[]as$m=>$accounts)if((int)$m<=$data['month']&&isset($accounts[$code]))$months[(int)$m]=(float)$accounts[$code]['value'];
        ksort($months);$row[$p]['months']=array_keys($months);$row[$p]['ytd']=$months!==[]&&in_array(substr($code,0,1),['4','5','6','7'],true)?array_sum($months):null;
      }
    }unset($row);return $rows;
  }

  public function build(array $data): array
  {
    $accounts=$this->accounts($data);
    $balance=$this->start('Balance detallado','Balance por rubro y cuenta',$data,'Saldo real al cierre. Las cuentas totalizadoras no se suman nuevamente. Vacío no equivale a cero.');
    $pyg=$this->start('PYG detallado','PYG acumulado por rubro y cuenta',$data,'Suma de registros reales de enero al corte. No estima meses faltantes. Signos originales conservados.');
    $summary=$this->start('Resumen','Verificación de NIIF y Gerencial',$data,'Configuración guardada al consultar. No incluye ediciones sin guardar. No ajusta saldos ni patrimonio.');
    $config=$this->start('Configuracion cuentas','Configuración y lectura de cada cuenta',$data,'Incluye también padres y cuentas sin aporte. Tipo por confirmar no equivale a inclusión pendiente. La matriz es vigente, no una versión histórica.');
    $config['rows'][4]['cells']=['Cuenta','Descripción','Incluye NIIF','Incluye Gerencial','Categoría NIIF','Categoría Gerencial','Dato del mes COP','Tipo de catálogo y lectura del corte'];
    $config['widths']=[17,58,20,20,24,24,26,78];
    $available=[];$pygAvailable=[];$coverage=[];
    foreach(['niif','gerencial']as$p){$available[$p]=!empty($data['balance'][$p]['values']);$coverage[$p]=[];
      foreach($data['profiles'][$p]??[]as$m=>$entries)if((int)$m<=$data['month'])foreach($entries as$code=>$entry)if(in_array(substr((string)$code,0,1),['4','5','6','7'],true)){$coverage[$p][(int)$m]=true;break;}
      ksort($coverage[$p]);$pygAvailable[$p]=$coverage[$p]!==[];
    }
    $totals=[];$balanceRows=[];
    foreach(['AC'=>'ACTIVO CORRIENTE','ANC'=>'ACTIVO NO CORRIENTE','PC'=>'PASIVO CORRIENTE','PNC'=>'PASIVO NO CORRIENTE','PAT'=>'PATRIMONIO']as$bucket=>$label){
      $this->add($balance,[$label],'band');$refs=[];$majorRefs=[];$currentMajor=null;
      foreach($accounts as$code=>$a){$code=(string)$code;if(!in_array(substr($code,0,1),['1','2','3'],true))continue;
        $n=$a['niif']['bucket']===$bucket?$a['niif']['balance']:null;$g=$a['gerencial']['bucket']===$bucket?$a['gerencial']['balance']:null;if($n===null&&$g===null)continue;
        $major=substr($code,0,4);if($currentMajor!==null&&$currentMajor!==$major){$majorRefs[]=$this->subtotal($balance,'Subtotal '.$currentMajor,$refs,$available)['row'];$refs=[];}$currentMajor=$major;
        $row=count($balance['rows'])+1;$note='Cuenta incorporada al corte.';
        if($a['kind']==='HEREDADO')$note.=' Tipo por confirmar.';
        if($a['niif']['category']!==$a['gerencial']['category'])$note.=' Categorías distintas: cada importe aporta solo a su rubro.';
        $refs[]=$this->add($balance,[$code,$a['nombre'],$n,$g,$this->formula('=ROUND(C'.$row.'-D'.$row.',2)',$n!==null&&$g!==null?$n-$g:null),$a['niif']['category'],$a['gerencial']['category'],$note]);
        $balanceRows[$code]=['row'=>$row,'values'=>['niif'=>$n,'gerencial'=>$g]];
      }
      if($currentMajor!==null)$majorRefs[]=$this->subtotal($balance,'Subtotal '.$currentMajor,$refs,$available)['row'];
      $totals[$bucket]=$this->subtotal($balance,'TOTAL '.$label,$majorRefs,$available,'total');$this->add($balance,[]);
    }
    $groups=[];foreach($accounts as$code=>$a)if(in_array(substr((string)$code,0,1),['4','5','6','7'],true))foreach(['niif','gerencial']as$p)if($a[$p]['ytd']!==null)$groups[$a[$p]['group']]=true;ksort($groups,SORT_STRING);
    $labels=['41'=>'INGRESOS OPERACIONALES','42'=>'INGRESOS NO OPERACIONALES','51'=>'GASTOS OPERACIONALES','52'=>'GASTOS DE VENTAS','53'=>'GASTOS NO OPERACIONALES','54'=>'IMPUESTOS','59'=>'GRUPO 59'];$pygTotals=[];
    foreach($groups as$group=>$_){$group=(string)$group;$label=$labels[$group]??'GRUPO '.$group;$this->add($pyg,[$label],'band');$currentMajor=null;$refs=[];$majorRefs=[];
      foreach($accounts as$code=>$a){$code=(string)$code;if(!in_array(substr($code,0,1),['4','5','6','7'],true))continue;$n=$a['niif']['group']===$group?$a['niif']['ytd']:null;$g=$a['gerencial']['group']===$group?$a['gerencial']['ytd']:null;if($n===null&&$g===null)continue;
        $major=substr($code,0,4);if($currentMajor!==null&&$currentMajor!==$major){$majorRefs[]=$this->subtotal($pyg,'Subtotal '.$currentMajor,$refs,$pygAvailable)['row'];$refs=[];}$currentMajor=$major;$row=count($pyg['rows'])+1;
        $refs[]=$this->add($pyg,[$code,$a['nombre'],$n,$g,$this->formula('=ROUND(C'.$row.'-D'.$row.',2)',$n!==null&&$g!==null?$n-$g:null),$a['niif']['category'],$a['gerencial']['category'],'Meses NIIF: '.implode(', ',$a['niif']['months']).'. Gerencial: '.implode(', ',$a['gerencial']['months']).'.']);
      }
      if($currentMajor!==null)$majorRefs[]=$this->subtotal($pyg,'Subtotal '.$currentMajor,$refs,$pygAvailable)['row'];
      $pygTotals[$group]=$this->subtotal($pyg,'TOTAL '.$label,$majorRefs,$pygAvailable,'total');$this->add($pyg,[]);
    }
    $this->add($summary,['BALANCE AL CIERRE'],'band');
    $ar=[];foreach(['AC'=>'Activo corriente','ANC'=>'Activo no corriente']as$b=>$label)$ar[]=$this->reference($summary,$label,'Balance detallado',$totals[$b])['row'];$assets=$this->subtotal($summary,'ACTIVO TOTAL',$ar,$available,'total');
    $lr=[];foreach(['PC'=>'Pasivo corriente','PNC'=>'Pasivo no corriente']as$b=>$label)$lr[]=$this->reference($summary,$label,'Balance detallado',$totals[$b])['row'];$liabilities=$this->subtotal($summary,'PASIVO TOTAL',$lr,$available,'total');$equity=$this->reference($summary,'PATRIMONIO','Balance detallado',$totals['PAT']);
    $cells=['','Activo menos Pasivo menos Patrimonio'];foreach(['niif','gerencial']as$i=>$p){$column=$i===0?'C':'D';$cells[]=$this->formula('=ROUND('.$column.$assets['row'].'-'.$column.$liabilities['row'].'-'.$column.$equity['row'].',2)',$available[$p]?$assets['values'][$p]-$liabilities['values'][$p]-$equity['values'][$p]:null);}$this->add($summary,$cells,'total');
    $this->add($summary,[]);$this->add($summary,['PYG ACUMULADO ENERO AL CORTE'],'band');$profitReferences=[];
    foreach($pygTotals as$group=>$result)$profitReferences[$group]=$this->reference($summary,$labels[$group]??'GRUPO '.$group,'PYG detallado',$result);
    $cells=['','Resultado aritmético de los grupos PYG'];$profitValues=[];
    foreach(['niif','gerencial']as$i=>$p){$sum=0.0;$terms=[];$col=$i===0?'C':'D';foreach($profitReferences as$group=>$ref){$sign=str_starts_with((string)$group,'4')?1:-1;$sum+=$sign*($ref['values'][$p]??0);$terms[]=($sign===1?'+':'-').$col.$ref['row'];}$profitValues[$p]=$pygAvailable[$p]?$sum:null;$cells[]=$this->formula('='.ltrim(implode('',$terms),'+'),$profitValues[$p]);}
    $profitRow=$this->add($summary,$cells,'total');
    $this->add($summary,[]);$this->add($summary,['RESULTADO Y RESERVA VOLUNTARIA REGISTRADA'],'band');
    $resultRefs=[];foreach($balanceRows as$code=>$ref)if(str_starts_with((string)$code,'36'))$resultRefs[]=$ref['row'];$values=[];foreach(['niif','gerencial']as$p){$values[$p]=null;foreach($balanceRows as$code=>$ref)if(str_starts_with((string)$code,'36')&&$ref['values'][$p]!==null)$values[$p]=($values[$p]??0)+$ref['values'][$p];}
    $cells=['','Resultado del ejercicio grupo 36'];foreach(['niif','gerencial']as$i=>$p)$cells[]=$this->formula("=SUM(".implode(',',array_map(fn($r)=>"'Balance detallado'!".($i===0?'C':'D').$r,$resultRefs)).")",$values[$p]);$resultRow=$this->add($summary,$cells);
    $reserve=$balanceRows['33100505']??null;
    if($reserve!==null)$reserveRow=$this->reference($summary,'33100505 Reservas voluntarias','Balance detallado',$reserve)['row'];else $reserveRow=$this->add($summary,['33100505','Reserva voluntaria: sin dato incorporado al corte']);
    $cells=['','Resultado del ejercicio más reserva registrada'];$combined=[];
    foreach(['niif','gerencial']as$i=>$p){$col=$i===0?'C':'D';$v=$reserve['values'][$p]??null;$combined[$p]=$v!==null&&$values[$p]!==null?$values[$p]+$v:null;$cells[]=$this->formula('='.$col.$resultRow.'+'.$col.$reserveRow,$combined[$p]);}$combinedRow=$this->add($summary,$cells,'subtotal');
    $cells=['','PYG menos resultado y reserva registrada'];foreach(['niif','gerencial']as$i=>$p){$col=$i===0?'C':'D';$cells[]=$this->formula('=ROUND('.$col.$profitRow.'-'.$col.$combinedRow.',2)',$profitValues[$p]!==null&&$combined[$p]!==null?$profitValues[$p]-$combined[$p]:null);}$this->add($summary,$cells,'total');
    $notes=['La reserva ya pertenece al patrimonio; esta referencia no la suma de nuevo a su total.','La coincidencia aritmética no acredita por sí sola el origen del traslado. Conservar acta y comprobante; una reserva puede proceder de otro ejercicio.','Meses con registros PYG NIIF: '.implode(', ',array_keys($coverage['niif'])).'. Gerencial: '.implode(', ',array_keys($coverage['gerencial'])).'. La presencia de un registro no certifica que el mes esté completo.','Fuente Balance NIIF: '.($data['balance']['niif']['source']??'sin_datos').'; Gerencial: '.($data['balance']['gerencial']['source']??'sin_datos').'. En diciembre el lector puede usar el cierre anual si no hay fuente mensual.','Datos guardados en el instante de consulta. La configuración por área no tiene vigencia mensual ni se reconstruyen versiones antiguas.','Sin dato y cero se distinguen. El cuadre no certifica naturaleza, vencimiento ni cumplimiento NIIF. Se conservan los signos originales y no se añaden partidas para cuadrar.'];
    foreach($notes as$note)$this->add($summary,['',$note],'note',60);
    foreach($accounts as$code=>$a){$flag=static fn($n)=>$n===1?'Sí':($n===0?'No':'Pendiente');$kind=match($a['kind']){'PADRE'=>'Padre según catálogo','HEREDADO'=>'Tipo por confirmar',default=>'Detalle'};$reading=$a['niif']['balance']!==null||$a['gerencial']['balance']!==null?'Incorporada al Balance del corte':($a['niif']['ytd']!==null||$a['gerencial']['ytd']!==null?'Incorporada al PYG acumulado':'Sin aporte a este detalle');$this->add($config,[(string)$code,$a['nombre'],$flag($a['niif']['flag']),$flag($a['gerencial']['flag']),$a['niif']['category'],$a['gerencial']['category'],$a['raw'],$kind.'. '.$reading.'. Revisada: '.(!empty($a['revisada'])?'Sí':'No')], '',42);}
    $config['filter']='A5:H'.count($config['rows']);
    return [$summary,$balance,$pyg,$config];
  }
}
