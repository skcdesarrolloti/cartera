<?php
declare(strict_types=1);
namespace App\Services;

final class AdvisorMeeting
{
    public const METRICS=[
        'deals'=>'Entregas','rent'=>'Cánones ($)','average'=>'Canon medio ($)','prospects'=>'Precaptaciones',
        'captures'=>'Captaciones','studies'=>'Estudios','first'=>'Gestión en 1 h (%)','quote'=>'Cotización en 2 h (%)',
        'after'=>'Retoma en 8 h (%)','district'=>'Captaciones en barrio (manual)','sqm'=>'Área media en m² (manual)'
    ];
    public const MANUAL=['district','sqm'];

    public static function prepare(array $data,array $sources,array $previous):array
    {
        $d=$data['development'];
        $a=AdvisorAmounts::derive($data['actual']);
        $m=$data['month'];
        $value=static fn($k)=>AdvisorAmounts::number($a[$k]??null,AdvisorAmounts::isMoney($k));
        $extra=[];
        foreach([13=>'Oferta inmobiliaria',4=>'Club PPH'] as $key=>$label){
            $r=array_column($sources[$key]['items']??[],null,'month')[$m]??[];
            $extra[$label]=$key===13?'Meta al corte · '.($r['meta']??'—').'  /  Ver Oferta inmobiliaria':($r['ejecutado']??'—').' de '.($r['meta']??'—').' según Ejecución';
        }
        $extra+=[
            'Tareas / con estudio'=>($a['tasks']??'—').' / '.($a['linked']??'—'),
            'Captaciones / precaptaciones'=>AdvisorReview::pct($a[5]??null,$a[3]??null).' · relación mensual, sin vínculo individual',
            'Negocios / tareas'=>'Entregas del mes por tarea · '.AdvisorReview::pct($a[9]??null,$a['tasks']??null),
            'Estudios aprobados'=>($a['aprobados']??'—').' de '.($a['total']??'—').' · '.AdvisorReview::pct($a['aprobados']??null,$a['total']??null),
            'Rechazos / aplazados / caídos'=>implode(' / ',[$a['rechazados']??'—',$a['aplazados']??'—',$a['aprobados_caidos']??'—']),
            'Cierre de aprobados'=>AdvisorReview::pct($a['entregados']??null,$a['aprobados']??null),
            'Canon medio de entrada'=>$value('avgIn'),
            'Desocupaciones'=>$value(50).' contratos · '.$value(49),
            'Saldo neto'=>$value('net').' contratos · '.$value('netCop')
        ];
        $values=['deals'=>$a[9]??null,'rent'=>$a['entryCop']??null,'average'=>$a['avgIn']??null,'prospects'=>$a[3]??null,'captures'=>$a[5]??null,'studies'=>$a['total']??null];
        foreach(['first','quote','after'] as $i=>$key){
            $number=str_replace([',',' %'],['.',''],$d['service'][$i][2]);
            $values[$key]=is_numeric($number)?(float)$number:null;
        }
        $questions=[];
        foreach($d['activity'] as [$name,,$real,$goal,,$gap]){
            $questions[$name]="$real de $goal. ".match($gap){
                '—'=>'¿Qué dato debemos verificar?',
                '0'=>'¿Qué funcionó y cómo lo repetimos?',
                default=>"Faltaron $gap. ¿Qué caso podemos destrabar y con qué apoyo?"
            };
        }
        $questions['Acumulado anual']='¿Qué ritmo exige el saldo anual en cantidad y canon? Revisar el resultado de los meses fuertes.';
        $questions['Embudo y conversiones']='¿Cuáles precaptaciones pasaron a captación? Verificar los inmuebles vinculados y las aprobaciones sin firma.';
        foreach($extra as $label=>$text)$questions[$label]=$text.'. ¿Qué explica el resultado y qué acción corresponde?';
        $questions['Cobertura de demanda']='¿Qué búsquedas sin oferta por zona y tipo requieren captación? Acordar con Mercadeo una fecha y medir cobertura y registros pendientes.';
        $questions['Captaciones / precaptaciones']=$extra['Captaciones / precaptaciones'].'. ¿Qué propietarios siguen pendientes de autorización?';
        $questions['Desocupaciones']=$extra['Desocupaciones'].'. ¿Qué salida se pudo prevenir y qué contrato requiere seguimiento?';
        $questions['Oferta inmobiliaria']=$extra['Oferta inmobiliaria'].'. Verificar saldo inicial, altas, retiros y vigencia de los anuncios.';
        $questions['Club PPH']=$extra['Club PPH'].'. Revisar como referencia mientras se redefine el programa.';
        $questions['Canon medio de entrada']=$extra['Canon medio de entrada'].'. Revisar qué rango de canon necesita el presupuesto y si la demanda lo soporta.';
        foreach($d['rates'] as [$label,,$result,$ref])$questions[$label]="$result frente a $ref. ¿Qué cambio probaremos este mes?";
        foreach($d['demand'] as $label=>$text)$questions[$label]=$text.' ¿Qué validaremos con el cliente?';
        foreach($d['service'] as [$label,$cases,$rate,$target,$gap])$questions[$label]="$cases ($rate) frente a $target. Brecha de casos · $gap. Revisar el historial y pactar la próxima acción.";
        $questions['Sin respuesta y recuperación']='Revisar intentos con hora real, citas y alertas vencidas. ¿A qué clientes vale la pena volver a contactar?';
        $questions['Calidad del servicio']='Contrastar la encuesta con lo registrado. Si falta respuesta, dejar pendiente.';
        $questions['Apoyo de Mercadeo y Captación']='Confirmar barrios, m², disponibilidad y canon. Acordar responsable, fecha y evidencia.';
        foreach($data['score']['rows']??[] as [$label,,$target,$result,$rate]){
            $questions['KPI · '.$label]="Resultado $result · referencia $target · cumplimiento $rate. ¿Qué evidencia y acción corresponden?";
        }
        $carry=[];
        foreach($previous['goals']??[] as $g){
            $g['result']=$values[$g['key']]??null;
            $carry[]=$g;
        }
        return compact('extra','values','questions','carry');
    }

    public static function save(array $report,array $form,bool $hasPair=false):array
    {
        $text=static function($input){
            if(!is_string($input)||mb_strlen($input)>400)throw new \InvalidArgumentException('Usa hasta 400 caracteres por campo de la guía.');
            return trim($input);
        };
        $record=['discussion'=>$text($form['discussion']??''),'checked'=>[],'goals'=>[]];
        foreach(array_keys($report['questions']) as $index=>$topic)
            if(($form['checked'][$index]??'')==='1')$record['checked'][]=$topic;
        foreach($report['carry'] as $i=>$g){
            if(!in_array($g['key'],self::MANUAL,true))continue;
            $v=$form['measured'][$i]??'';
            if($v==='')continue;
            if(!is_numeric($v)||$v<0||!is_finite((float)$v))throw new \InvalidArgumentException('Revisa el dato medido.');
            $record['measured'][$i]=(float)$v;
        }
        for($i=0;$i<3;$i++){
            $r=$form['goal'][$i]??[];
            $action=$text($r['action']??'');
            $key=$r['key']??'';
            $owner=$text($r['owner']??'');
            $date=$r['date']??'';
            $target=$r['target']??'';
            $base=in_array($key,self::MANUAL,true)?($r['base']??''):($report['values'][$key]??null);
            if(!$action&&!$owner&&!$date&&$target===''&&!$key)continue;
            if(!isset(self::METRICS[$key])||!$action||!$owner||!is_numeric($target)||$target<0||!is_finite((float)$target)
                ||(in_array($key,['first','quote','after'],true)&&$target>100)||!is_numeric($base)||$base<0||!is_finite((float)$base)
                ||!is_string($date)||!\DateTimeImmutable::createFromFormat('!Y-m-d',$date)||\DateTimeImmutable::createFromFormat('!Y-m-d',$date)->format('Y-m-d')!==$date)
                throw new \InvalidArgumentException('Completa cada compromiso con indicador disponible, base, meta, acción, responsable y fecha.');
            $record['goals'][]=compact('key','base','target','action','owner','date');
        }
        if((!$hasPair&&!$record['goals'])||!$record['discussion']||!$record['checked'])throw new \InvalidArgumentException('Registra los temas conversados, una síntesis privada y al menos un compromiso medible.');
        return $record;
    }

    public static function describe(array $g):string
    {
        $num=static fn($v)=>rtrim(rtrim(number_format((float)$v,2,',','.'),'0'),',');
        $s=self::METRICS[$g['key']].' · '.$g['action'].' · '.$g['owner'].' · '.$g['date'].' · Base '.$num($g['base']).' / meta '.$num($g['target']);
        if(!array_key_exists('result',$g))return $s;
        if(!isset($g['result']))return $s.' · Medición pendiente';
        $delta=$g['result']-$g['base'];
        // Una base alta no convierte una meta comercial en un máximo.
        $reduce=in_array($g['key'],self::MANUAL,true)&&$g['target']<$g['base'];
        $met=$reduce?$g['result']<=$g['target']:$g['result']>=$g['target'];
        return $s.' · Resultado '.$num($g['result']).' · Cambio '.($delta>0?'+':'').$num($delta).($met?' · Cumplido':' · Por alcanzar');
    }
}
