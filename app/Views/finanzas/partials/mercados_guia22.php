<?php
// El mismo contexto acompaña al informe aunque el corte todavía no tenga datos.
$guide22=static function(string $panel,bool $sales) use ($h):void {
    $guide=match($panel){
        'media'=>[
            '¿Por dónde llegan los clientes que concretan un negocio?',
            'Identificar qué medios atraen interesados y cuáles aportan búsquedas que terminan en '.($sales?'venta.':'entrega de un inmueble en arriendo.'),
            'El medio de procedencia es el primer contacto identificado de la búsqueda. Si falta, se toma la primera tarea del período como referencia provisional. Una búsqueda que pasa por varios portales cuenta una sola vez.',
            'Compare los mismos meses de ambos años. Lea primero el número de búsquedas, luego cuántas registran negocio y finalmente su proporción. Revise qué parte tiene origen confirmado en cada año. Una mejora en el registro puede cambiar el reparto entre medios.',
            'Si un portal aporta 100 búsquedas y 5 con negocio, su proporción es 5 %. Si otro aporta 20 y 2, llega al 10 %. El primero aporta más negocios y el segundo tiene una proporción mayor con menos casos.',
            'Para decidir dónde invertir, contraste estas cifras con el costo de cada medio y el tiempo que han tenido los clientes para cerrar. El semáforo indica cambios de volumen. La tabla dinámica usa el medio de la última tarea, que puede ser distinto del origen.'
        ],
        'clients'=>[
            '¿Cuántos clientes hicieron más de una búsqueda?',
            'Separe las personas atendidas de las solicitudes recibidas. Una persona puede abrir varias búsquedas. Revise si quedó una necesidad pendiente, si cambiaron los requisitos o si se duplicó el registro.',
            'Un cliente es recurrente cuando registra dos o más búsquedas distintas en la misma línea y período. Para agruparlas se necesita un identificador estable. Consultar varios inmuebles o barrios dentro de una misma búsqueda cuenta una vez.',
            'Divida los clientes recurrentes entre los clientes identificables. La cobertura indica cuántas búsquedas se pudieron asociar a una persona. Si la cobertura cambia, compare los porcentajes con cautela.',
            'Una persona que consulta tres anuncios para una misma necesidad aporta un cliente y una búsqueda. Si luego inicia otra búsqueda en esa línea durante el período, aporta un cliente recurrente y dos búsquedas en total.',
            'Revise si la persona cambió de requisitos, retomó una necesidad pendiente o inició otra. La recurrencia por sí sola no acredita intermediación ni justifica bloquear información. Una búsqueda en cada uno de dos meses puede mostrar recurrencia solo al consultar ambos juntos.'
        ],
        'listings'=>[
            '¿Qué inmuebles atraen interés de búsquedas distintas?',
            'Reconocer características que conviene buscar en futuras captaciones y detectar anuncios que despiertan interés sin que se haya confirmado un cierre.',
            'El listado reúne inmuebles identificados en al menos dos búsquedas distintas. Se consideran las fichas de la línea elegida y las mixtas. Se excluyen los anuncios que el equipo solo envió como cotización.',
            'Revise primero cuántas búsquedas tienen un código que coincide con una ficha. Para revisar precio, comparables y días publicados, abra el diagnóstico del 3.4 desde el código consultado. Una búsqueda puede aportar interés a más de un inmueble, por lo que sumar las filas duplicaría casos.',
            $sales?'Un comprador consulta dos apartamentos y finalmente compra uno. Ambos recibieron interés. Solo el código vinculado a la venta permite atribuir el cierre.':'Una persona consulta dos apartamentos y arrienda uno. Ambos recibieron interés. Solo el código vinculado a la entrega permite atribuir el cierre.',
            'Para decidir si vale la pena captar inmuebles similares, contraste el interés con la disponibilidad, la duración de la publicación y el desenlace por código. Muchas consultas pueden reflejar exposición prolongada. Por sí solas no demuestran un precio adecuado.'
        ],
        'pivot'=>[
            '¿En qué segmento cambia el resultado de las búsquedas?',
            'Comprobar una pregunta concreta combinando características y resultados. Sirve para ubicar dónde conviene profundizar antes de proponer una intervención.',
            'La tabla dinámica agrupa búsquedas únicas del período. Las filas definen qué grupos comparar y las columnas muestran cómo se distribuye cada grupo. Los filtros reducen el conjunto analizado.',
            'Empiece con el mes de la tarea más reciente en filas y el resultado en columnas. Luego cambie una sola variable, por ejemplo el tipo de inmueble. Revise los totales y los casos sin dato antes de comparar proporciones.',
            $sales?'Si hay 3 búsquedas con venta entre 30 de casas y 4 entre 80 de apartamentos, las casas alcanzan 10 % y los apartamentos 5 %. Los apartamentos aportan más casos con venta.':'Si hay 6 búsquedas con entrega entre 30 de casas y 8 entre 80 de apartamentos, las casas alcanzan 20 % y los apartamentos 10 %. Los apartamentos aportan más casos con entrega.',
            'Compare períodos equivalentes y conserve los mismos filtros. El medio y el mes corresponden a la última tarea. Para investigar quién atrajo al cliente consulte el 2.2.3. Una diferencia entre grupos orienta la revisión y requiere evidencia adicional para explicar su causa.'
        ],
        default=>null
    };
    if(!$guide)return;
    ?>
    <div style="padding:12px 14px;background:#f1f7fa;border-radius:8px;margin:12px 0">
    <strong>Generalidades · <?= $h($guide[0]) ?></strong>
    <p><b>Objetivo de SKC.</b> <?= $h($guide[1]) ?></p>
    <details><summary style="cursor:pointer;color:#006d66;font-weight:600">Academia AIIM · Cómo interpretarlo y qué verificar</summary>
    <?php foreach([2=>'Definición y alcance',3=>'Cómo interpretar los datos',4=>'Ejemplo ilustrativo',5=>'Utilidad para Mercadeo'] as $i=>$title): ?>
    <p><b><?= $title ?>.</b> <?= $h($guide[$i]) ?></p>
    <?php endforeach ?>
    </details>
    </div>
    <?php
};
