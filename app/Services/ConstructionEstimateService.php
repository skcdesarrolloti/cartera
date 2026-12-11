<?php
declare(strict_types=1);
namespace App\Services;

/** Early area-based estimate, not a quantity survey or a structural design. */
final class ConstructionEstimateService
{
    public const CATEGORIES=[
        'residential'=>['label'=>'Vivienda terminada · paquete por área','price'=>3450000,'scope'=>'Hipótesis: participación de cimentación ordinaria y estructura, cerramientos, instalaciones internas y acabados estándar. No incluye acabado adicional de cubierta expuesta, equipos especiales ni costos indirectos. Referencia nacional de vivienda Argos 2026: $3,1–3,8 millones/m²; no es cotización de este edificio.'],
        'commercial'=>['label'=>'Local comercial · paquete por área','price'=>2800000,'scope'=>'Hipótesis de prefactibilidad, no tarifa publicada: estructura y cimentación ordinaria asignadas al área, cerramiento, redes y acabado básico. Excluye adecuación especializada del negocio.'],
        'parking'=>['label'=>'Parqueadero · paquete básico por área','price'=>1300000,'scope'=>'Hipótesis: piso, estructura asignada, drenaje e instalaciones básicas; sin acabados de vivienda. No sumar otra vez como vivienda.'],
        'stairs'=>['label'=>'Escaleras · área asignada','price'=>2800000,'scope'=>'Hipótesis por área del cuadro; no multiplicar automáticamente por número de pisos. Los tramos dentro de halls presupuestados deben quedar incluidos allí o descontarse para no repetirlos.'],
        'common'=>['label'=>'Hall / circulación cubierta · paquete por área','price'=>2400000,'scope'=>'Hipótesis: participación de estructura y cimentación ordinaria, circulación, tramos de escalera incluidos en su área, barandas e instalaciones básicas. Confirmar alcance con el arquitecto.'],
        'terrace'=>['label'=>'Terraza exterior sobre terreno','price'=>450000,'scope'=>'Hipótesis: preparación ordinaria, piso exterior y drenaje básico; no es obra habitable ni una placa elevada. Una terraza elevada requiere otro alcance y precio.'],
        'balcony'=>['label'=>'Balcón · componente específico','price'=>1400000,'scope'=>'Hipótesis: componente de balcón con acabado exterior, drenaje y baranda básica. Confirmar si su estructura ya está incluida en otra partida y descontarla si aplica.'],
        'roof_finish'=>['label'=>'Cubierta · tratamiento y acabado adicional','price'=>250000,'scope'=>'Hipótesis: pendientes, impermeabilización y acabado de la cubierta expuesta. Excluye la placa estructural si ya está incluida en los paquetes de área de los niveles inferiores.'],
        'tank_slab'=>['label'=>'Placa adicional de apoyo de tanques','price'=>1000000,'scope'=>'Hipótesis: placa adicional específica. No incluye tanques ni equipos. Cantidad y costo se validan con diseño estructural; no autoriza cargas ni define espesores.'],
        'void'=>['label'=>'Vacío / buitrón · control de área','price'=>0,'scope'=>'Área de ventilación, no superficie de piso habitable. Se conserva como control, excluida de costo por m². Sus cerramientos y redes deben estar en los paquetes correspondientes o en partidas específicas.'],
        'additional'=>['label'=>'Otra partida / equipo / derecho','price'=>null,'scope'=>'Definir cantidad, unidad, precio y alcance mediante cotización o supuesto documentado. Vacío no equivale a cero.'],
    ];
    public static function defaults():array{return ['project'=>'','source'=>'','scope'=>'new','price_year'=>2026,'adjustment_pct'=>0.,'technical_pct'=>5.,'admin_pct'=>8.,'contingency_pct'=>10.,'use_as_investment'=>false,'observations'=>'','rows'=>[]];}
    public static function validate(array $raw):array
    {
        $r=self::defaults();foreach(['project'=>300,'source'=>1000,'observations'=>5000]as$key=>$max)$r[$key]=InterestBudgetService::text($raw[$key]??'',$max);
        $r['scope']=$raw['scope']??'new';if(!in_array($r['scope'],['new','remodel'],true))throw new \InvalidArgumentException('Alcance de obra inválido.');
        $y=InterestBudgetService::number($raw['price_year']??2026,2199);if($y===null||$y<2000||floor($y)!==$y)throw new \InvalidArgumentException('Año de precios inválido.');$r['price_year']=(int)$y;
        foreach(['adjustment_pct','technical_pct','admin_pct','contingency_pct']as$key)$r[$key]=InterestBudgetService::number($raw[$key]??$r[$key],1000);
        $r['use_as_investment']=($raw['use_as_investment']??false)===true;$rows=$raw['rows']??[];if(!is_array($rows)||count($rows)>150)throw new \InvalidArgumentException('Máximo 150 partidas de construcción.');$ids=[];
        foreach($rows as$row){if(!is_array($row))throw new \InvalidArgumentException('Partida de obra inválida.');$id=InterestBudgetService::text($row['id']??'',70);if($id===''||isset($ids[$id]))throw new \InvalidArgumentException('Identificador de partida repetido o vacío.');$ids[$id]=true;$category=$row['category']??'additional';if(!is_string($category)||!isset(self::CATEGORIES[$category]))throw new \InvalidArgumentException('Componente de obra inválido.');$unit=$row['unit']??'m2';if(!in_array($unit,['m2','unit','global'],true))throw new \InvalidArgumentException('Unidad de obra inválida.');
            $r['rows'][]=['id'=>$id,'location'=>InterestBudgetService::text($row['location']??'',150),'description'=>InterestBudgetService::text($row['description']??'',300),'category'=>$category,'unit'=>$unit,'quantity'=>InterestBudgetService::number($row['quantity']??null,1e7),'unit_price'=>InterestBudgetService::number($row['unit_price']??null),'included'=>$category!=='void'&&($row['included']??true)===true,'source'=>InterestBudgetService::text($row['source']??'',1500),'observations'=>InterestBudgetService::text($row['observations']??'',3000)];
            $last=end($r['rows']);if($last['quantity']!==null&&$last['unit_price']!==null&&$last['quantity']*$last['unit_price']>1e13)throw new \InvalidArgumentException('El importe de una partida de obra supera el límite permitido.');
            $r['rows'][array_key_last($r['rows'])]['apply_provisions']=($row['apply_provisions']??true)===true;
            $r['rows'][array_key_last($r['rows'])]['apply_admin']=($row['apply_admin']??true)===true;
            $key=array_key_last($r['rows']);
            foreach(['chapter'=>120,'quote_supplier'=>200,'quote_reference'=>200,'quote_date'=>10]as$field=>$limit)$r['rows'][$key][$field]=InterestBudgetService::text($row[$field]??'',$limit);
            $support=$row['support_document_id']??null;if($support!==null&&(!is_numeric($support)||(float)$support<1||floor((float)$support)!==(float)$support||(float)$support>PHP_INT_MAX))throw new \InvalidArgumentException('Identificador de soporte inválido.');$r['rows'][$key]['support_document_id']=$support===null?null:(int)$support;
            $basis=$row['price_basis']??(stripos($row['source']??'','SISPAC')!==false?($category==='residential'?'sispac_adjusted':($category==='parking'?'sispac':'provision')):'provision');if(!in_array($basis,['sispac','sispac_adjusted','reference','provision','quote'],true))throw new \InvalidArgumentException('Origen del precio de obra inválido.');$r['rows'][$key]['price_basis']=$basis;
            $date=$r['rows'][$key]['quote_date'];if($date!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!($parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date))||$parsed->format('Y-m-d')!==$date))throw new \InvalidArgumentException('Fecha de cotización de obra inválida.');
            if($basis==='quote'&&($r['rows'][$key]['quote_supplier']===''||$r['rows'][$key]['quote_reference']===''||$date===''||$last['quantity']===null||$last['unit_price']===null))throw new \InvalidArgumentException('Para identificar una partida como cotizada, completa proveedor, referencia, fecha, cantidad y precio.');

        }return $r;
    }
    public static function calculate(array $r):array
    {
        $known=0.;$missing=[];$lines=[];$area=0.;$count=0;$provisionBase=0.;$adminBase=0.;
        foreach($r['rows']as$row){$value=null;if($row['unit']==='m2'&&$row['quantity']!==null)$area+=$row['quantity'];if($row['included']){$count++;if($row['quantity']===null||$row['unit_price']===null)$missing[]=$row['description']?:'Partida sin nombre';else{$value=round($row['quantity']*$row['unit_price'],2);$known=round($known+$value,2);}}$lines[]=$row+['amount'=>$value];}
        foreach($lines as$row)if($row['included']&&($row['apply_provisions']??true)&&$row['amount']!==null)$provisionBase=round($provisionBase+$row['amount'],2);
        foreach($lines as$row)if($row['included']&&($row['apply_provisions']??true)&&($row['apply_admin']??true)&&$row['amount']!==null)$adminBase=round($adminBase+$row['amount'],2);
        foreach(['adjustment_pct','technical_pct','admin_pct','contingency_pct']as$key)if($r[$key]===null)$missing[]='Porcentaje de '.$key;
        $adjusted=$r['adjustment_pct']===null?null:round($known*(1+$r['adjustment_pct']/100),2);$adjustedBase=$r['adjustment_pct']===null?null:round($provisionBase*(1+$r['adjustment_pct']/100),2);$adjustedAdmin=$r['adjustment_pct']===null?null:round($adminBase*(1+$r['adjustment_pct']/100),2);$allowances=[];foreach(['technical_pct','admin_pct','contingency_pct']as$key){$base=$key==='admin_pct'?$adjustedAdmin:$adjustedBase;$allowances[$key]=$base===null||$r[$key]===null?null:round($base*$r[$key]/100,2);}
        $estimate=$adjusted===null||in_array(null,$allowances,true)?null:round($adjusted+array_sum($allowances),2);if(!$count)$missing[]='Agregar partidas de obra incluidas';
        return ['lines'=>$lines,'known_direct'=>$known,'adjusted_direct'=>$adjusted,'provision_base'=>$adjustedBase,'admin_base'=>$adjustedAdmin,'allowances'=>$allowances,'known_estimate'=>$count?$estimate:null,'total'=>!$missing?$estimate:null,'missing'=>$missing,'reported_area'=>round($area,2),'included_count'=>$count];
    }
}
