<?php
$channelGuide=[
    ['Mejorar la portada','Seleccionar fichas vigentes sin consultas en los últimos 14 días. Guardar la foto anterior, cambiar solo la portada y comparar los 14 días siguientes.',
        'Solicitudes únicas por anuncio y visitas realizadas.','Confirmar precio antes de destacar. Comparar visitas realizadas y ofertas por ficha antes de renovar.'],
    ['Orientar la búsqueda web','Crear páginas por barrio y rango de precio. Separar arrendar y comprar en el formulario. Guardar el enlace de origen, zona y presupuesto en la tarea.',
        'Contar búsquedas únicas de formulario y WhatsApp y cuántas llegan a visita.','Registrar financiación y comparar compradores calificados y ofertas por página.'],
    ['Aprovechar destacados','Elegir fichas disponibles del 3.2. Anotar fecha y costo de cada destacado y comparar con fichas similares sin destacar.',
        'Medir solicitudes que pasan a estudio por destacado.','Priorizar fichas con consultas sin visita. Medir visitas y ofertas por ascenso.'],
    ['Depurar publicaciones','Cruzar semanalmente códigos y enlaces de destino con inventario vigente. Retirar duplicados y corregir precio o disponibilidad. Verificar de nuevo en cada destino.',
        'Contactos únicos por anuncio visible y visitas realizadas.','Confirmar primer origen y medir visitas por comprador y ofertas.'],
    ['Rastrear cada campaña','Separar Mercado Libre, redes y pauta con enlaces UTM. Conservar el primer origen en Llamadas y asociar la tarea con la visita y el negocio.',
        'Reactivar solo búsquedas autorizadas con oferta compatible. Medir estudios y entregas.','Medir compradores únicos, ofertas y costo por comprador por campaña.']
];
?>
<h3>Plan de trabajo por canal · <?= (int)$year ?></h3>
<p>Mercadeo revisa cada semana las fichas y registra el cambio, la fecha y los códigos intervenidos. Comercial confirma las visitas realizadas y los negocios en el Dashboard Comercial.</p>
<?php foreach(\App\Services\AdvisorReview::CHANNELS as $iGuide=>$channelName):
[$purpose,$method,$rentCheck,$saleCheck]=$channelGuide[$iGuide]; ?>
<details style="padding:12px;border-bottom:1px solid #d6e4ee"><summary style="cursor:pointer;font-weight:600"><?= $h($channelName.' · '.$purpose) ?></summary>
<p><b>Cómo hacerlo</b> · <?= $h($method) ?></p>
<p><b>Arriendos</b> · <?= $h($rentCheck) ?></p>
<p><b>Ventas</b> · <?= $h($saleCheck) ?></p></details>
<?php endforeach ?>
<p>Al cierre mensual, comparar períodos de igual duración y registrar si se mantiene, ajusta o suspende la acción. Antes de ampliar la pauta, revisar descartes en 1.7 y contrastar el costo del 1.3 con los negocios verificados.</p>
