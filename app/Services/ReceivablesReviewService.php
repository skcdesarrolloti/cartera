<?php
declare(strict_types=1);
namespace App\Services;

/** Read-only tenant collection analysis. Never alters balances, account rules or goals. */
final class ReceivablesReviewService
{
    public const OWN_CODES=['DIAS_CARTERA','ROTACION_CARTERA','ROTACION_CARTERA_DIAS'];
    public const REASON='Base por conciliar: comprobar que Facturación Arrendatarios incluya los mismos contratos y conceptos de la 13802001. No usar ingresos propios, facturación total ni nuevos negocios como sustituto. Los seguros se analizan en caja y no excluyen cartera de este indicador. Se conserva la meta, sin calificar cumplimiento hasta validar la base.';
    private const GROUPS=[
        'clientes'=>['Clientes · otras cuentas','No entra en el indicador de arrendatarios. Revisar por separado.'],
        'arrendatarios'=>['13802001 · Cartera de arrendatarios','Única cuenta del indicador. Incluye contratos con y sin seguro.'],
        'impuestos'=>['Impuestos, retenciones y autorretenciones','No entran en días de cartera de arrendatarios. Permanecen en el balance.'],
        'anticipos'=>['Anticipos a proveedores, contratistas, terceros y nómina','No entran en días de cartera de arrendatarios.'],
        'prestamos'=>['Préstamos personales, a propietarios, terceros y socios','No entran en días de cartera de arrendatarios.'],
        'otros'=>['Otras cuentas por cobrar por revisar','No entran en días de cartera de arrendatarios.'],
    ];
    public static function enabled(array $components,array $sources=[]): bool
    {
        if(isset($components['C_CARTERA_CLIENTES']))return true;
        foreach($sources as$months)foreach($months as$accounts)if(isset($accounts['13802001']))return true;
        return false;
    }
    public static function name(string $code,string $name): string
    {
        return $code==='13802001'?'Cartera de arrendatarios':$name;
    }
    private static function group(string $code): string
    {
        if($code==='13802001')return 'arrendatarios';
        if(str_starts_with($code,'1305'))return 'clientes';
        if(str_starts_with($code,'1355'))return 'impuestos';
        if(str_starts_with($code,'1330')||str_starts_with($code,'1365'))return 'anticipos';
        if(str_starts_with($code,'1370'))return 'prestamos';
        return 'otros';
    }
    public static function summarize(array $sources,int $year,int $cut): array
    {
        $cut=max(1,min(12,$cut));$groups=[];$accounts=[];$months=[];$complete=true;
        foreach(self::GROUPS as$k=>$v)$groups[$k]=['name'=>$v[0],'reading'=>$v[1],'sum'=>0.,'closing'=>null,'average'=>null,'accounts'=>[]];
        for($m=1;$m<=$cut;$m++){
            $rows=[];foreach($sources[$year][$m]??[]as$a){$code=(string)($a['code']??'');if(str_starts_with($code,'13'))$rows[$code]=$a;}
            // Defensive leaf selection; imported parents are never additional subtotals.
            $leaves=(new BalanceChartService())->leafValues(array_map(static fn($a)=>(float)$a['value'],$rows));
            $present=$rows!==[];$complete=$complete&&$present;$totals=array_fill_keys(array_keys($groups),0.);
            foreach($leaves as$code=>$v){$code=(string)$code;$g=self::group($code);$totals[$g]+=$v;
                $accounts[$code]??=['code'=>$code,'name'=>self::name($code,(string)($rows[$code]['name']??('Cuenta '.$code))),'group'=>$g,'sum'=>0.,'closing'=>null,'average_contribution'=>null];
                $accounts[$code]['sum']+=$v;if($m===$cut)$accounts[$code]['closing']=$v;
            }
            $months[$m]=$present?array_sum($totals):null;
            foreach($totals as$g=>$v){$groups[$g]['sum']+=$v;if($m===$cut)$groups[$g]['closing']=$present?$v:null;}
        }
        ksort($accounts);foreach($accounts as$code=>&$a){$a['average_contribution']=$complete?$a['sum']/$cut:null;$groups[$a['group']]['accounts'][]=$a;}unset($a);
        foreach($groups as&$g)$g['average']=$complete?$g['sum']/$cut:null;unset($g);
        return ['year'=>$year,'month'=>$cut,'complete'=>$complete,'groups'=>$groups,'months'=>$months,'average'=>$complete?array_sum(array_column($groups,'sum'))/$cut:null,'closing'=>$months[$cut],'own_validated'=>null];
    }
    public static function calendarDays(int $year,int $month): int
    {
        $end=new \DateTimeImmutable(sprintf('%04d-%02d-01',$year,max(1,min(12,$month))));
        return (int)(new \DateTimeImmutable(sprintf('%04d-01-01',$year)))->diff($end->modify('last day of this month'))->days+1;
    }
    public static function tenantCut(array $sources,array $billing,int $year,int $cut,bool $days=true): array
    {
        $sum=0.;$billed=0.;$missing=[];$months=[];$billMonths=[];$area=null;
        foreach($billing as$b)if(isset($b['mes']))$billMonths[(int)$b['mes']]=$b;
        $billingTrace=[];
        for($m=1;$m<=$cut;$m++){
            $a=$sources[$year][$m]['13802001']??null;$v=is_array($a)&&is_numeric($a['value']??null)?(float)$a['value']:null;
            if($v===null)$missing[]='13802001 mes '.$m;else $sum+=$v;
            $months[]=['month'=>$m,'value'=>$v,'accounts'=>$v===null?[]:[['code'=>'13802001','name'=>'Cartera de arrendatarios','value'=>$v,'sign'=>1,'contribution'=>$v]]];
            $b=$billMonths[$m]??[];$bv=!empty($b['facturacion_arrendatarios_present'])&&is_numeric($b['facturacion_arrendatarios_resultado']??null)?(float)$b['facturacion_arrendatarios_resultado']:null;
            if($bv===null)$missing[]='Facturación Arrendatarios mes '.$m;else $billed+=$bv;
            $sourceArea=$b['facturacion_arrendatarios_area_id']??null;
            if($area!==null&&$sourceArea!==null&&$area!==$sourceArea)$missing[]='fuentes operativas distintas';
            $area??=$sourceArea;
            $billingTrace[]=['month'=>$m,'value'=>$bv,'accounts'=>[]];
        }
        $portfolioMissing=count(array_filter($missing,static fn($s)=>str_starts_with($s,'13802001')))>0;
        $billingMissing=count($missing)>($portfolioMissing?count(array_filter($missing,static fn($s)=>str_starts_with($s,'13802001'))):0);
        $average=$portfolioMissing?null:$sum/$cut;$total=$billingMissing?null:$billed;$dayCount=self::calendarDays($year,$cut);
        $value=$missing===[]&&$billed>0&&$average!==null&&($days?$average>=0:$average>0)?($days?$average/$billed*$dayCount:$billed/$average):null;
        $variables=[['codigo'=>'PROMEDIO_CARTERA_ARRENDATARIOS','nombre'=>'Cartera de arrendatarios · cuenta 13802001','valor'=>$average,'unidad'=>'COP','origen'=>'Suma de cierres de la 13802001 enero–mes / '.$cut],
          ['codigo'=>'ACUM_FACTURACION_ARRENDATARIOS','nombre'=>'Facturación Arrendatarios','valor'=>$total,'unidad'=>'COP','origen'=>'Gestión Financiera · área '.($area??'sin identificar').' · acumulado enero–mes; no son comisiones propias']];
        if($days)$variables[]=['codigo'=>'DIAS_CALENDARIO_PERIODO','nombre'=>'Días calendario transcurridos','valor'=>$dayCount,'unidad'=>'dias','origen'=>'1 de enero al último día del mes; 365 al cierre de 2026, 366 en año bisiesto'];
        return ['month'=>$cut,'value'=>$value,'formula'=>$days?'(PROMEDIO_CARTERA_ARRENDATARIOS / ACUM_FACTURACION_ARRENDATARIOS) * DIAS_CALENDARIO_PERIODO':'ACUM_FACTURACION_ARRENDATARIOS / PROMEDIO_CARTERA_ARRENDATARIOS',
          'variables'=>$variables,'validation_pending'=>true,'reason'=>($missing?'Faltan fuentes: '.implode(', ',array_unique($missing)).'. ':($value===null?'Base cero o negativa: indicador no interpretable. ':'Resultado de referencia. ')).self::REASON,
          'trace'=>[['code'=>'PROMEDIO_CARTERA_ARRENDATARIOS','value'=>$average,'sum'=>$portfolioMissing?null:$sum,'divisor'=>$cut,'mode'=>'Promedio de cierres mensuales de la cuenta exacta 13802001; sin excluir contratos por seguro.','months'=>$months],
            ['code'=>'ACUM_FACTURACION_ARRENDATARIOS','value'=>$total,'mode'=>'Facturación Arrendatarios · área '.($area??'sin identificar').' · fuente operativa, pendiente de conciliar con contratos de la 13802001.','months'=>$billingTrace]]];
    }
    public static function applyPeriods(array $periods,array $sources,int $year,int $cut,array $components,array $billing=[]): array
    {
        if(!self::enabled($components,$sources))return $periods;
        $blocked=array_fill_keys(self::OWN_CODES,true);
        do{$changed=false;foreach($periods as$code=>$p)if(!isset($blocked[$code]))foreach(\fi_extract_formula_identifiers((string)($p['cut']['formula']??''))as$t)if(isset($blocked[$t])){$blocked[$code]=true;$changed=true;break;}}while($changed);
        $attached=false;
        foreach($periods as$code=>&$p){if(!isset($blocked[$code]))continue;
            $p['validation_pending']=true;$p['series']=array_fill(1,12,null);
            $isTenant=in_array($code,self::OWN_CODES,true);
            $isDays=$code==='DIAS_CARTERA'||in_array(strtolower((string)($p['unit']??'')),['dias','días'],true);
            if($isTenant)$p['name']=$isDays?'Días de cartera de arrendatarios':'Rotación de cartera de arrendatarios';
            foreach($p['cuts']as$m=>&$c){
                if($isTenant){$c=self::tenantCut($sources,$billing,$year,(int)$m,$isDays);$p['series'][$m]=$c['value'];}
                else {$c['value']=null;$c['reason']='Indicador dependiente de una base por conciliar. '.self::REASON;$c['variables']=[];$c['trace']=[];$c['validation_pending']=true;}
            }unset($c);
            $p['cut']=$p['cuts'][$cut];
            if(!$attached&&in_array($code,self::OWN_CODES,true)){$p['receivables_review']=self::summarize($sources,$year,$cut);$attached=true;}
        }unset($p);
        return $periods;
    }
    public static function holdRows(array $rows,array &$monthly): array
    {
        foreach($rows as&$r){$code=strtoupper((string)($r['codigo']??''));if(!in_array($code,self::OWN_CODES,true))continue;
            $r['anual']=null;$r['error']=self::REASON;$r['cumplimiento_meta_pct']=null;$r['validation_pending']=true;
            if($code==='DIAS_CARTERA')$r['nombre']='Días de cartera de arrendatarios';
            $r['variables_actual']=[];
            $monthly[$code]=array_fill(1,12,null);
        }unset($r);return $rows;
    }
}
