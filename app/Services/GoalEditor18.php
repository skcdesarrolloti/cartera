<?php
declare(strict_types=1);
namespace App\Services;

use App\Repositories\PromotionBoard;

final class GoalEditor18
{
    public static function groups(array $data,int $year,string $line,int $month,array $rows):array
    {
        $groups=[];
        foreach($rows as $index=>$row){
            [$name,$title,$sign,$value,$unit,$target,$state,$set,$key,$help]=$row;
            if($set==='')continue;
            [$type,$id]=explode('.',$set,2)+[1=>null];
            $record=match($type){
                'program'=>$data['programs16'][$year][$line][$id][$month]??[],
                'discard'=>$data['discardGoal'][$year][$line][$id]??[],
                default=>$data[$type][$year][$line]??[]
            };
            $groups[$set]['version']=$record['version']??0;
            $groups[$set]['items'][$index]=[$key,$value];
            if($type==='program')$groups[$set]['override']=$record['goal']??null;
        }
        return $groups;
    }

    public static function save(PromotionBoard $repo,int $year,string $line,int $month,int $actor,array $input):void
    {
        if($year<2027||$year>2100||$actor<1||!in_array($line,['arriendo','venta'],true)||$month<1||$month>12)throw new \InvalidArgumentException();
        $data=$repo->read();
        $rows=Goals18::catalog($data,$year,$line,$month,true);
        $groups=self::groups($data,$year,$line,$month,$rows);
        $set=$input['set']??'';
        $group=$groups[$set]??null;
        $posted=$input['items']??[];
        if(!$group||!is_array($posted)||!$posted||array_diff_key($posted,$group['items']))throw new \InvalidArgumentException();
        $version=$group['version'];
        if((string)$version!==($input['version']??null))throw new \DomainException();
        [$type,$id]=explode('.',$set,2)+[1=>null];
        $fields=[];
        foreach($group['items'] as $index=>[$path,$value]){
            if($type==='recovery234'&&!array_key_exists($index,$posted))continue;
            $v=$posted[$index]??(string)$value;
            if(!is_string($v)||(!is_numeric($v)&&$v!==''))throw new \InvalidArgumentException();
            $keys=explode('.',$path);
            if(count($keys)===2)$fields[$keys[0]][$keys[1]]=$v;
            else $fields[$path]=$v;
        }
        if($type==='program'){
            $prior=$data['programs16'][$year][$line][$id][$month]??[];
            if($id==='social'&&$fields['goal']!=='')throw new \InvalidArgumentException();
            $params=['goal'=>$fields['goal'],'version'=>$version,'id'=>$id,'month'=>$month]+$prior+['owner'=>Programs16::LIST[$id][3]];
            foreach(['actual','base'] as $k)$params[$k]=(string)($params[$k]??'');
            $repo->save16($year,$line,$params,$actor,date('Y-m-d'));
            return;
        }
        if($type==='discard'&&!is_numeric($fields['rate']))throw new \InvalidArgumentException();
        $keepScale=$line==='venta'&&$year===2027&&!isset($data['goals313'][$year][$line]['values']['ready'])
            &&!in_array('ready',array_map(static fn($item)=>$item[0],array_intersect_key($group['items'],$posted)),true);
        match($type){
            'discard'=>$repo->discardGoal($year,$line,(int)$id,(float)$fields['rate'],$actor,$version,$fields),
            'recovery234'=>$repo->recoveryGoals234($year,$line,$fields,$actor,$version),
            'lead243'=>$repo->leadershipWeights($year,$line,$fields,$actor,$version),
            'pilot24'=>$repo->pilotGoals($year,$line,$fields,$actor,$version),
            'social454'=>$repo->socialGoals($year,$line,$fields,$actor,$version),
            'goals313'=>$repo->availabilityGoals($year,$line,$fields,$actor,$version,$keepScale),
            'mix31'=>$repo->inventoryMix($line,$fields,$actor,$version),
            'value314'=>$repo->inventoryValue($line,$fields,$actor,$version),
            'rotation317'=>$repo->rotationGoals($line,$fields,$actor,$version),
            'priorityGoals'=>$repo->priorityGoals($year,$line,$fields,$actor,$version),
            'advisorQuality'=>$repo->advisorQualityGoals($line,$fields,$version,$actor),
            'territory42'=>$repo->saveTerritory($year,$line,$fields,$actor,$version),
            default=>throw new \InvalidArgumentException()
        };
    }

    public static function guide(array $row):string
    {
        [$origin,$title,$sign,$value,$unit,$target,$state,$set,$field,$help]=$row;
        $type=explode('.',$set)[0];
        $why=match($type){
            'lead243'=>'Distribuya 100 % entre los cinco criterios. Priorice la demanda para ampliar cobertura o la velocidad para reducir tiempos. El margen simulado es una hipótesis. Si falta un dato, su peso queda pendiente. Se usa el año del mes que se va a planificar.',
            'recovery234'=>'Ajuste el primer ciclo de la línea según el volumen revisable y la capacidad de visitas. La antigüedad por sí sola no confirma interés.',
            'program'=>'Use el volumen que el responsable puede atender en el mes. Deje el valor vacío para volver a la referencia del programa. La ejecución y los soportes siguen en 1.6.',
            'goals313'=>match($field){
                'restore'=>'La referencia del 70 % supone recuperar 7 de cada 10 vencidos. Revise cuántos seguían disponibles en los tres últimos meses antes de aumentarla.',
                'prevent'=>'Con 20 alertas que vencen, el 95 % exige resolver 19 a tiempo. Revise los días de preaviso y los contactos autorizados.',
                'ready'=>'Compare el inventario cotizable al cierre con el total publicado. En ventas se propuso subir desde el 57,72 % observado a 65, 70, 75 y 80 % por trimestre. En arriendos, del 95,83 % al 97 %.',
                'quality'=>'Los 85 puntos califican cada ficha. El porcentaje aquí mide cuántas fichas superan esa prueba. Exija los cinco controles con evidencia.',
                default=>'Multiplique la proporción por 100. Tome los últimos tres meses comparables y revise las excepciones. Exija cobertura total si el control es obligatorio.'
            },
            'social454'=>'Parta de los contactos únicos que puede atender el equipo. Aplique la conversión histórica de esa red y verifique la atribución al primer medio. Cero captaciones en un piloto significa que todavía no se exige volumen.',
            'mix31'=>'Fichas del segmento ÷ fichas del grupo × 100. Ajuste por solicitudes y colocaciones del mismo perfil. Compense el cambio en otra categoría hasta sumar 100 %. Guardar fija la composición anual y sustituye la propuesta trimestral.',
            'value314'=>'Compare el mismo uso y amoblamiento. La mediana reduce el efecto de valores extremos. El CV divide la desviación estándar entre el promedio y multiplica por 100. Con dispersión alta, revise área y barrio antes de cambiar el valor.',
            'rotation317'=>'Use la reducción relativa frente al período base. Si el 50 % del inventario está envejecido, reducirlo un 20 % deja el 40 %.',
            'priorityGoals'=>'Compare inmuebles del mismo perfil. Use días en vitrina para fijar un máximo y demanda sin cubrir para definir el mínimo de oferta. Valide el precio por m² con cierres comparables.',
            'advisorQuality'=>'Separe errores confirmados de campos que la API no entrega. Ajuste el umbral con meses completos y revise el volumen de casos antes de calificar.',
            'territory42'=>$field==='close'?'Divida cierres propios entre cotizables y multiplique por 100. Use doce meses conciliados.':'Aplique el incremento al inventario del líder y redondee hacia arriba. Con 10 fichas y 30 % la meta será 13. El tramo depende de la oferta externa del barrio.',
            'pilot24'=>'Use campañas de igual duración y segmento. El costo máximo es presupuesto atribuible ÷ oportunidades calificadas esperadas. En arriendo, ordene los tres niveles de menor a mayor para cánones y participación, y de mayor a menor para días.',
            'discard'=>'Compare once meses cerrados del mismo portal. Reducir descartes debe mantener o mejorar visitas realizadas por cada 100 solicitudes. El umbral verde debe superar al amarillo.',
            default=>match(true){
                str_contains($origin,'Club PPH')=>'La base inicial reúne fichas de tres sectores. Divida las fichas pendientes entre las jornadas disponibles y redondee hacia arriba. Un aliado cuenta una vez aunque tenga varias fichas.',
                str_contains($origin,'Frecuencia')=>'Planifique la producción según la capacidad de respuesta. Revise cada trimestre contactos y visitas atribuibles por publicación antes de aumentar la frecuencia.',
                str_contains($origin,'Mezcla')=>'Calcule la diferencia absoluta entre participación observada y objetivo en puntos porcentuales. Aplique primero verde y después amarillo.',
                str_contains($origin,'Seguimiento')=>'Este hito ayuda a medir la mejora del primer trimestre. El límite de descarte anual del portal determina el cumplimiento.',
                str_contains($origin,'Retiros')=>'Cuente desde la fecha de retiro y respete el próximo contacto acordado y la autorización. Confirme disponibilidad antes de reactivar.',
                str_contains($origin,'Valoración')=>'Filtre el mismo sector, tipo y uso. Para una referencia de 100 m² use áreas entre 80 y 120 m². Si faltan comparables, no ajuste el precio automáticamente.',
                default=>match($target){
                'lights'=>'El amarillo indica cumplimiento parcial. El verde exige alcanzar el 100 % de la meta.',
                'weekly'=>'Asigne más peso a la demanda comprobada y a la falta de oferta. Distribuya 100 puntos y escoja tantos perfiles como pueda atender el equipo en una semana.',
                'alerts'=>'Defina el plazo según el tiempo de respuesta comprometido. La visita se gestiona desde la primera cotización. Estos límites son compartidos.',
                'method'=>'Ordene barrios por demanda, cierres y brecha. Si no hay cierres verificables, use solo el peso disponible.',
                'annual'=>'Use el presupuesto aprobado por operación. Los cupos se miden sobre el contrato vigente y el piloto de propietarios está incluido en la meta anual.',
                'control23'=>'Revise cada cierre y postergación contra el registro de Comercial. Una retoma requiere fecha y responsable.',
                default=>'Use el criterio de '.$origin.' con el mismo período y operación. Esta referencia se muestra para interpretar el resultado y no genera una cuota adicional.'
                }
            }
        };
        return trim($help.' '.$why);
    }
}
