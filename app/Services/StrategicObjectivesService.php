<?php
declare(strict_types=1);
namespace App\Services;

/** A metric is calculated once, even when several objectives refer to it. */
final class StrategicObjectivesService
{
    public static function catalog(): array
    {
        $budget='/finanzas/presupuesto-gestion/variables';
        $business=$budget.'/ingresos/negocios';
        $remote='https://reportes-gerenciales-skc.netlify.app';
        $rows=[];
        $add=static function($id,$label,$unit,$source,$link,$extra=[])use(&$rows){$rows[$id]=['id'=>$id,'label'=>$label,'unit'=>$unit,'source'=>$source,'link'=>$link,'aggregation'=>'sum','inverse'=>false]+$extra;foreach($extra as$k=>$v)$rows[$id][$k]=$v;};
        foreach(['entries_count'=>['Nuevos arriendos','negocios'],'entries_canon'=>['Cánones de nuevos arriendos','COP'],'exits_count'=>['Desocupaciones','contratos'],'exits_canon'=>['Cánones de desocupaciones','COP']]as$id=>[$label,$unit])$add($id,$label,$unit,'movement',$business.'/proyeccion',['inverse'=>str_starts_with($id,'exits')]);
        $add('net_contracts','Crecimiento neto de contratos','contratos','derived',$business.'/proyeccion');
        $add('effective_growth','Crecimiento efectivo de contratos','%','mapping',$business,['issue'=>'Falta confirmar el saldo inicial de contratos activos para calcular (ocupaciones − desocupaciones) ÷ saldo inicial.']);
        $add('sales_count','Negocios de venta','negocios','remote',$remote.'/presupuestos',['remote_type'=>'Número de Negocios','category'=>'Venta']);
        $add('sales_value','Valor de las ventas','COP','sales',$budget.'/ingresos/comisiones-ventas');
        foreach(['collaboration'=>'Contratos de colaboración empresarial','short_stays'=>'Estancias cortas','home_changes'=>'Cambios de hogar','market_studies'=>'Estudios de mercado','financial_advice'=>'Alianza de asesorías financieras','legal_advice'=>'Alianza de asesorías legales','senior_centres'=>'Centros de vida para adultos mayores','own_office'=>'Compra o construcción de oficina','training'=>'Cursos de formación realizados']as$id=>$label)$add($id,$label,$id==='training'?'cursos':($id==='collaboration'?'contratos':'hitos'),'manual','');
        foreach(['liquidity'=>['Liquidez','veces'],'equity'=>['Patrimonio / solidez','COP'],'ebitda'=>['EBITDA','COP']]as$id=>[$label,$unit])$add($id,$label,$unit,'mapping','/finanzas/estados-financieros?modulo=indicadores',['aggregation'=>$id==='ebitda'?'sum':'last','issue'=>'Pendiente vincular la fórmula y meta estratégica aprobadas; no se infieren de cuentas aisladas.']);
        foreach(['loan_count'=>['Préstamos a propietarios','créditos','Prestamos a Propietarios En Numero'],'loan_value'=>['Créditos colocados','COP','Prestamos a Propietarios En Valores'],'billing'=>['Facturación 1380','COP','Facturacion Arrendatarios'],'collections'=>['Recaudo total','COP','Recaudos Totales'],'first_cut'=>['Recaudo del primer corte','COP','Recaudos Primera Fecha'],'portfolio'=>['Cartera al cierre','COP','Saldos de Cartera']]as$id=>[$label,$unit,$indicator])$add($id,$label,$unit,'indicator',$id==='loan_count'||$id==='loan_value'?'/finanzas/recaudos/prestamos-propietarios':'/finanzas/presupuesto-gestion/variables/recaudo-kpi',['indicator'=>$indicator,'indicator_area'=>str_starts_with($id,'loan')?3:1,'aggregation'=>$id==='portfolio'?'last':'sum','inverse'=>$id==='portfolio']);
        $accounts=['loan_interest'=>['Intereses remuneratorios','42100502'],'own_rents'=>['Arrendamientos de inmuebles propios','41550505'],'administration'=>['Administración de inmuebles de terceros','41559501'],'sale_commission'=>['Ingresos por comisiones de ventas','41559503'],'titles'=>['Estudio de títulos y documentos','41559504'],'valuations'=>['Avalúos','41559506'],'breach'=>['Ingresos por incumplimiento de contratos','42100501'],'cleaning'=>['Ingresos por aseo','41559511'],'assemblies'=>['Asistencia a asambleas','42359505'],'investment'=>['Rendimientos financieros causados','42100503'],'training_cost'=>['Presupuesto de capacitación','51056305'],'publicity'=>['Gastos de publicidad','51357005'],'technology'=>['Gastos de tecnología','51951505']];
        foreach($accounts as$id=>[$label,$code])$add($id,$label,'COP','account',$budget.(str_starts_with($code,'4')?'/ingresos':'/costos-gastos'),['code'=>$code]);
        $rows['publicity']['code']='51951505';$rows['technology']['code']='51357005';
        foreach($accounts as$id=>$_)$rows[$id]['link'].='?cuenta='.$rows[$id]['code'];
        $rows['investment']['link']=$budget.'/ingresos/inversiones';
        $add('payroll','Costo de nómina · 5105','COP','account',$budget.'/costos-gastos/nomina',['code'=>'5105']);
        foreach(['precapture'=>['Precaptaciones','Precaptaciones',''],'capture_rent'=>['Captaciones de arriendo','Captaciones','Arriendo'],'capture_sale'=>['Captaciones de venta','Captaciones','Venta'],'offer_rent'=>['Inventario disponible de arriendo','Oferta Inmobiliaria','Arriendo'],'offer_sale'=>['Inventario disponible de venta','Oferta Inmobiliaria','Venta']]as$id=>[$label,$type,$category])$add($id,$label,'inmuebles','remote',$remote.'/presupuestos',['remote_type'=>$type,'category'=>$category,'aggregation'=>str_starts_with($id,'offer')?'last':'sum']);
        foreach(['updates_rent'=>'Actualizaciones de avisos de arriendo','updates_sale'=>'Actualizaciones de avisos de venta','notices_rent'=>'Avisos nuevos de arriendo','notices_sale'=>'Avisos nuevos de venta','repair_income'=>'Ingresos por reparaciones','rotation'=>'Rotación de cartera']as$id=>$label)$add($id,$label,$id==='rotation'?'días':($id==='repair_income'?'COP':'avisos'),'mapping',$remote.'/presupuestos',['issue'=>$id==='rotation'?'Pendiente confirmar fórmula, base y unidad de rotación.':($id==='repair_income'?'Pendiente identificar el auxiliar exclusivo de reparaciones; servicios adicionales no se asigna en su totalidad.':'Pendiente conciliar la identidad del indicador con el dashboard de origen.')]);
        return $rows;
    }
    public static function groups():array
    {
        return [
            ['section'=>'A · Objetivos estratégicos','title'=>'1. Crecimiento de la empresa','metrics'=>['entries_count','sales_count','collaboration']],
            ['section'=>'A · Objetivos estratégicos','title'=>'2. Desarrollo de nuevos productos','metrics'=>['short_stays','home_changes','market_studies','financial_advice','legal_advice','senior_centres']],
            ['section'=>'A · Objetivos estratégicos','title'=>'3. Fortalecimiento financiero','metrics'=>['liquidity','equity','ebitda','own_office','investment']],
            ['section'=>'A · Objetivos estratégicos','title'=>'4. Formación del equipo','metrics'=>['training','training_cost']],
            ['section'=>'B · Objetivos por áreas','title'=>'Servicios al propietario · préstamos y contratos','metrics'=>['loan_count','loan_value','loan_interest','entries_count','exits_count','net_contracts','effective_growth','entries_canon','exits_canon']],
            ['section'=>'B · Objetivos por áreas','title'=>'Servicios al propietario · ingresos propios','metrics'=>['own_rents','administration','sale_commission','titles','valuations']],
            ['section'=>'B · Objetivos por áreas','title'=>'Comercial · captación, oferta y ventas','metrics'=>['precapture','capture_rent','capture_sale','updates_rent','updates_sale','notices_rent','notices_sale','offer_rent','offer_sale','sales_count','sales_value']],
            ['section'=>'B · Objetivos por áreas','title'=>'Servicios al arrendatario · facturación, recaudo y cartera','metrics'=>['billing','collections','first_cut','portfolio','rotation','breach']],
            ['section'=>'B · Objetivos por áreas','title'=>'Servicios adicionales','metrics'=>['cleaning','assemblies','repair_income']],
            ['section'=>'B · Objetivos por áreas','title'=>'Administración, tecnología y mercadeo','metrics'=>['payroll','technology','publicity']],
        ];
    }
    public static function closedMonth(int $year,?\DateTimeImmutable $now=null):int
    {
        $now=($now??new \DateTimeImmutable('now',new \DateTimeZone('America/Bogota')))->setTimezone(new \DateTimeZone('America/Bogota'));
        return $year<(int)$now->format('Y')?12:($year>(int)$now->format('Y')?0:(int)$now->format('n')-1);
    }
    public static function blank():array{return ['budget'=>array_fill(1,12,null),'actual'=>array_fill(1,12,null),'source'=>'Pendiente','updated_at'=>null,'issue'=>''];}
    public static function summarize(array $series,int $cut,string $aggregation='sum'):array
    {
        if($cut===0)return ['value'=>null,'known'=>null,'count'=>0,'expected'=>0];
        $values=[];for($m=1;$m<=$cut;$m++)$values[$m]=isset($series[$m])&&is_numeric($series[$m])?(float)$series[$m]:null;
        if($aggregation==='last')return ['value'=>$values[$cut],'known'=>$values[$cut],'count'=>$values[$cut]===null?0:1,'expected'=>1];
        $known=array_filter($values,static fn($v)=>$v!==null);return ['value'=>count($known)===$cut?round(array_sum($known),2):null,'known'=>$known?round(array_sum($known),2):null,'count'=>count($known),'expected'=>$cut];
    }
    public static function validateManual(array $raw,int $year):array
    {
        $out=[];$catalog=self::catalog();
        foreach($raw as$id=>$row){
            if(!isset($catalog[$id])||!is_array($row))throw new \InvalidArgumentException('Objetivo desconocido.');
            $out[$id]=['notes'=>trim((string)($row['notes']??''))];if(mb_strlen($out[$id]['notes'])>3000)throw new \InvalidArgumentException('Observación demasiado larga.');
            if($catalog[$id]['source']!=='manual')continue;
            foreach([$year-1,$year]as$y)foreach(['budget','actual']as$kind)for($m=1;$m<=12;$m++){
                $v=trim((string)($row[$y][$kind][$m]??''));if($v===''){$out[$id][$y][$kind][$m]=null;continue;}
                if($kind==='actual'&&$m>self::closedMonth($y))throw new \InvalidArgumentException('Los resultados de meses abiertos o futuros se mantienen pendientes.');
                $v=str_replace(',','.',$v);if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>1e15)throw new \InvalidArgumentException('Usa valores positivos o cero; vacío significa pendiente.');
                $out[$id][$y][$kind][$m]=(float)$v;
            }
        }
        return $out;
    }
}
