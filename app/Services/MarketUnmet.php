<?php
declare(strict_types=1);
namespace App\Services;

final class MarketUnmet
{
    public const CONTROL_START=2027;
    public const CONTROLS=[
        ['Cierres con motivo registrado','100 %','Cierres con motivo válido registrado por el equipo ÷ cierres únicos del período','Revisar los cierres sin motivo y solicitar al consultor el registro con soporte. Separar las causas inferidas.'],
        ['Postergaciones con fecha de retoma','100 %','Postergaciones con fecha de retoma válida ÷ postergaciones únicas del período','Identificar postergaciones sin fecha y coordinar con Comercial la programación de la retoma acordada.'],
        ['Pérdidas sin causa determinada','Máximo 5 %','Búsquedas perdidas sin causa sustentada ÷ búsquedas únicas perdidas','Conciliar el cierre con la respuesta del cliente. Revisar diferencias y mantener los indicios sin verificar como pendientes.']
    ];
    public const STATES=['lost'=>'Pérdidas registradas','later'=>'Postergadas','pending'=>'Por confirmar','won'=>'Con negocio','other'=>'Otras o abiertas'];
    public const CAUSES=[
        'inventario'=>'Falta de inventario','precio'=>'Precio','ubicacion'=>'Ubicación',
        'caracteristicas'=>'Características insuficientes','desactualizado'=>'Inmueble desactualizado',
        'demora'=>'Demora en la atención','seguimiento'=>'Falta de seguimiento',
        'competencia'=>'Competencia','directa'=>'Contratación directa','requisitos'=>'Requisitos de contratación',
        'desistimiento'=>'Desistimiento del cliente','pendiente'=>'Causa sin confirmar',
    ];

    private static function reason(array $closure):array
    {
        $confirmed=$closure['causa_confirmada_cliente']??null;
        if(is_string($confirmed)&&isset(self::CAUSES[$confirmed])&&$confirmed!=='pendiente')return [$confirmed,'Cliente'];
        $who=$closure['causa_dicha_por']??'';
        $official=$closure['codigo_principal']??'';
        if(is_string($official)&&isset(self::CAUSES[$official])&&$official!=='pendiente'
            &&($closure['tipo_causa']??'')!=='inferida'){
            if($who==='cliente')return [$official,'Cliente'];
            if($who==='aseguradora'&&$official==='requisitos')return [$official,'Aseguradora'];
        }
        $type=$closure['tipo_causa']??'';
        $data=$type==='inferida'?($closure['causa_inferida']??[]):$closure;
        $text=DistrictCoverage::key(str_replace('_',' ',implode(' ',array_filter([
            $data['motivo']??null,$data['causa']??null
        ],'is_string'))));
        if($text===''&&$type==='inferida')$text=DistrictCoverage::key(str_replace('_',' ',(string)($closure['causa']??'')));
        $source=match($type){'declarada'=>'Registrada por el equipo','inferida'=>'Inferida',default=>'Origen sin verificar'};
        $code=$data['codigo_principal']??null;
        if(is_string($code)&&isset(self::CAUSES[$code]))return [$code,$source];
        $patterns=[
            'desactualizado'=>'desactualiz|ya (se )?(arrendo|vendio)|publicacion vencida',
            'directa'=>'contratacion directa|direct[oa](mente)? con (el )?(dueño|propietario)|arrendo directo|compro directo',
            'competencia'=>'competencia|otra inmobiliaria|otra agencia',
            'seguimiento'=>'sin seguimiento|falta de seguimiento|no (hubo|se hizo) seguimiento',
            'demora'=>'demora en (la )?atencion|respuesta tardia|atencion tardia|demora en (la )?cotizacion',
            'requisitos'=>'requisitos de (contratacion|arriendo)|fiador|codeudor|estudio rechazado',
            'caracteristicas'=>'caracteristicas insuficientes|no cumple.*requisit.*inmueble|faltan habitaciones|sin parqueadero',
            'ubicacion'=>'ubicacion|sector no deseado|barrio no deseado',
            'precio'=>'precio alto|fuera de presupuesto|canon alto|muy caro|sobreprecio|^precio( precio)?$|excede.*presupuesto',
            'inventario'=>'sin oferta|falta de (oferta|inventario)|sin inventario|sin disponibilidad|no hay inmuebles',
            'desistimiento'=>'desisti|ya no (busca|necesita)|cambio de planes',
        ];
        $matches=[];
        foreach($patterns as $key=>$regex){
            if(preg_match('/'.$regex.'/u',$text))$matches[]=$key;
        }
        if(count($matches)===1)return [$matches[0],$source];
        if(!$matches&&preg_match('/no respond|sin respuesta|no contesta|no se logr. contacto|dejo de responder/u',$text))return ['silent',$source];
        return ['pendiente','Sin confirmar'];
    }

    // MarketDemandProfile llama una sola vez por id_busqueda, después de reunir sus tareas.
    public static function record(array &$stats,array $row,string $outcome,array $cross,?float $price,array $chain=[]):void
    {
        [$state,$cause,$source]=self::classification($row,$outcome);
        if(!empty($row['resultado_busqueda']['estado']))$stats['resolved']=($stats['resolved']??0)+1;
        $stats['states'][$state]=($stats['states'][$state]??0)+1;
        if($state!=='lost')return;
        if($cause==='silent')[$cause,$source]=['pendiente','Sin confirmar'];
        $month=(int)substr($row['creada'],5,2);
        if($cause==='pendiente'&&$chain){
            $visits=$quotes=false;
            $knownVisits=$knownQuotes=true;
            foreach($chain as $task){
                $counts=$task['counts232']??[];
                $visits=$visits||($counts['visitas']??0)>0;
                $quotes=$quotes||($counts['cotizaciones']??0)>0||($counts['inmuebles_cotizados']??0)>0;
                $knownVisits=$knownVisits&&is_numeric($counts['visitas']??null)&&$counts['visitas']>=0;
                $knownQuotes=$knownQuotes&&is_numeric($counts['cotizaciones']??null)&&$counts['cotizaciones']>=0;
                foreach($task['demanda']['anuncios_relacionados']??[] as $ad){
                    if(($ad['relacion']??'')==='cotizado')$quotes=true;
                }
            }
            $group=match(true){
                $visits=>'visit',!$knownVisits=>'check',$quotes=>'quote',!$knownQuotes=>'check',default=>'none'
            };
            $stats['review232'][]=[trim($row['responsable']['nombre']??'')?:'Sin asignar',$group,
                substr($row['creada'],0,10),array_map('intval',array_column($chain,'id')),
                $cross['medium'][0],$cross['area'][0],$cross['type'][0],$source,Recovery234::key(trim((string)($row['id_busqueda']??'')))];
        }
        $stats['months'][$cause][$month]=($stats['months'][$cause][$month]??0)+1;
        $stats['sources'][$source]=($stats['sources'][$source]??0)+1;
        if($price!==null&&$cross['budget'][1]==='direct'){
            $stats['money'][$cause]['sum']=($stats['money'][$cause]['sum']??0)+$price;
            $stats['money'][$cause]['n']=($stats['money'][$cause]['n']??0)+1;
        }
        $cells=[self::CAUSES[$cause],$source,$cross['month'][0],$cross['area'][0],$cross['type'][0],
            $cross['estratos_aceptados'][0]??'—',$cross['budget'][0],$row['responsable']['nombre']??'Sin asignar',$cross['medium'][0]];
        $key=serialize($cells);
        $stats['pivot'][$key]??=['cells'=>$cells,'n'=>0];
        $stats['pivot'][$key]['n']++;
    }

    public static function classification(array $row,string $outcome):array
    {
        $closure=$row['cierre']??[];
        [$cause,$source]=self::reason($closure);
        $resolution=$row['resultado_busqueda']??[];
        $status=$resolution['estado']??'';
        $state=match(true){
            $status==='negocio'||($resolution['negocio_vinculado']??false)===true=>'won',
            $status==='postergada'=>'later',
            in_array($status,['sin_respuesta','por_aclarar'],true)=>'pending',
            $status==='perdida'=>'lost',
            in_array($status,['abierta','excluida'],true)=>'other',
            $outcome==='won'=>'won',
            ($row['estado']['grupo']??'')==='postergada'=>'later',
            ($row['estado']['grupo']??'')!=='perdida'=>'other',
            $cause==='silent'=>'pending',
            default=>'lost',
        };
        return [$state,$cause,$source];
    }
}
