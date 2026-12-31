<?php
declare(strict_types=1);
namespace App\Services;

final class Programs16
{
    // Grupo, programa, unidad, responsable sugerido, alcance, acción sugerida.
    public const LIST=[
        'sign'=>[1,'Avisos de fachada','%','Auxiliar inmobiliario','Avisos instalados sobre los solicitados por el propietario para la línea. El corte de rutas de toda la empresa es solo contexto.','Verificar autorización y programar las instalaciones pendientes.'],
        'alerts'=>[1,'Promoción y propietarios','%','Mercadeo','Alertas atendidas dentro del plazo sobre las abiertas en el mes. Cada mixta se cuenta una vez por línea.','Reasignar alertas vencidas y documentar el resultado.'],
        'club'=>[2,'Club PPH','n','Mercadeo','Aliados que aportaron un referido válido en el mes. Contar una vez por aliado y operación. El acumulado suma participaciones mensuales.','Contactar aliados autorizados inactivos y comprobar sus referidos.'],
        'social'=>[2,'Redes sociales','n','Mercadeo digital','Contactos nuevos del mes por primera red comprobada. Cuente una vez por persona, año y operación. Excluya repetidos de meses anteriores.','Revisar enlaces de campaña, mensajes y conversión por red.'],
        'ready'=>[3,'Disponibilidad del inventario','%','Mercadeo','Fichas cotizables sobre públicas al último corte mensual de 3.1.3. El acumulado pondera los cortes por número de fichas.','Confirmar vigencia con propietarios y corregir bloqueos.'],
        'reports'=>[3,'Comunicación con propietarios','%','Mercadeo','Propietarios con todos los informes enviados sobre autorizados con informe previsto en el mes, según 3.1.5.','Validar permisos y completar los informes pendientes.'],
        'rotation'=>[3,'Valor y rotación','%','Coordinación comercial','Inmuebles prioritarios con intervención documentada sobre los que requieren revisión de precio o promoción en el mes.','Revisar comparables y acordar con el propietario el ajuste.'],
        'quality'=>[4,'Calidad de la demanda','%','Supervisión comercial','Búsquedas con ficha completa sobre búsquedas únicas según 2.1. El acumulado pondera las bases mensuales.','Completar presupuesto, ubicación y características faltantes.'],
        'pilot'=>[4,'Demanda invisible','n','Mercadeo','Captaciones únicas obtenidas en el mes por campañas del 2.4. Se excluyen las que no tienen origen comprobado.','Reorientar las campañas a los perfiles sin oferta.'],
        'income'=>[5,'Negocios recuperados','COP','Contabilidad','Ingreso neto de ajustes efectivamente recaudado por SuCasa, con intervención de Mercadeo conciliada en 2.3.3.','Conciliar búsqueda, intervención, contrato, recaudo y devoluciones.'],
        'close'=>[5,'Cierres y postergaciones','%','Supervisión comercial','Cierres con motivo y postergaciones con fecha sobre ambos tipos de eventos conciliados. Se cuentan eventos, no clientes.','Exigir motivo sustentado y fecha de retoma. Revisar las excepciones.']
    ];

    public static function save(array $data,int $year,string $line,array $input,int $actor,string $today):array
    {
        $id=$input['id']??'';
        $month=(int)($input['month']??0);
        if(!isset(self::LIST[$id])||$month<1||$month>12||!in_array($line,['arriendo','venta'],true)||$actor<1)throw new \InvalidArgumentException('Programa o período inválido.');
        $old=$data['programs16'][$year][$line][$id][$month]??[];
        if(($old['version']??0)!==(int)($input['version']??-1))throw new \DomainException();
        $pct=self::LIST[$id][2]==='%';
        $row=[];
        foreach(['owner'=>100,'proof'=>220,'action'=>350,'due'=>10] as $key=>$max){
            $v=trim($input[$key]??'');
            if(!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$max)throw new \InvalidArgumentException('Revise la longitud y los caracteres.');
            $row[$key]=$v;
        }
        if(!$row['owner'])throw new \InvalidArgumentException('Indique el responsable.');
        if($row['due']!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$row['due'])||!checkdate((int)substr($row['due'],5,2),(int)substr($row['due'],8,2),(int)$row['due'])||$row['due']<sprintf('%04d-%02d-01',$year,$month)))throw new \InvalidArgumentException('Revise el plazo de la acción.');
        if(($row['action']==='')!==($row['due']===''))throw new \InvalidArgumentException('Indique juntos la acción y el plazo.');
        foreach(['goal','actual','base'] as $k){
            $v=trim($input[$k]??'');
            if($v===''){$row[$k]=null;continue;}
            $pattern=$k==='goal'&&$pct?'/^\d{1,3}(\.\d{1,2})?$/D':($id==='income'&&$k==='actual'?'/^-?\d{1,13}$/D':'/^\d{1,13}$/D');
            if(!preg_match($pattern,$v)||($k==='goal'&&((float)$v<=0||($pct&&$v>100))))throw new \InvalidArgumentException('Revise cantidades, valores y meta positiva.');
            $row[$k]=(float)$v;
        }
        if(($pct&&(($row['actual']===null)!==($row['base']===null)||$row['actual']>$row['base']))||(!$pct&&$row['base']!==null))throw new \InvalidArgumentException('Verifique los casos cumplidos y la base.');
        if($row['actual']!==null&&(!$row['proof']||sprintf('%04d-%02d',$year,$month)>substr($today,0,7)))throw new \InvalidArgumentException('La ejecución requiere soporte y un mes iniciado.');
        $row+=['actor'=>$actor,'updated'=>$today,'version'=>($old['version']??0)+1];
        $data['programs16'][$year][$line][$id][$month]=$row;
        return $data;
    }

    public static function report(array $data,int $year,string $line):array
    {
        $goals=($data['goals313'][$year][$line]['values']??[])+InventoryAvailability::goals($line);
        $defaults=['quality'=>MarketQuality21::LEVELS['Objetivo'],'sign'=>$year===2027?98:90,'close'=>100,'alerts'=>100];
        if($year>=2027){
            foreach(['reports','ready'] as $key)$defaults[$key]=$goals[$key];
            $net=$data['social454'][$year][$line]['values']??SocialGoals454::values($year,$line);
            $annual=array_sum(array_column($net,'contacts'));
        }
        $rows=$data['programs16'][$year][$line]??[];
        foreach($rows as &$series)foreach($series as &$item)unset($item['actor']);
        unset($series,$item);
        $auto=[];$monthly=[];
        if($year===2027&&!isset($data['goals313'][$year][$line]['values']['ready']))
            for($i=1;$i<=12;$i++)$monthly[$i]['ready']=InventoryAvailability::period($line,$year,$i)['ready'];
        $cases=array_filter($data['cases']??[],static fn($c)=>in_array($c['item']['mode']??'',[$line,'mixta'],true));
        for($m=1;$m<=12;$m++){
            $key=sprintf('%04d-%02d',$year,$m);
            $cut=$data['ledger313'][$key][$line]['ready']??null;
            if($cut)$auto['ready'][$m]=[$cut[0],$cut[1],'3.1.3 · '.$cut[2]];
            [$ok,$n]=\App\Repositories\PromotionBoard::kpi($cases,$year,$m)['En plazo'];
            if($n)$auto['alerts'][$m]=[$ok,$n,'Alertas de Comercial'];
            if(!empty($annual))$social[$m]=(int)round($annual*$m/12)-(int)round($annual*($m-1)/12);
        }
        return ['monthly'=>$monthly,'amber'=>Goals18::lights($data,$year,$line)['amber'],'rows'=>$rows,'auto'=>$auto,'defaults'=>$defaults,'social'=>$social??[]];
    }
}
