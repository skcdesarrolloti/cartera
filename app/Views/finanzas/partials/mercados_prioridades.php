<?php
$needs=$insight['needs']??[];
$actions=[
    'cotizar'=>['Cotizar','Comercial · confirmar vigencia y disponibilidad antes de enviar opciones.'],
    'captar'=>['Captar','Mercadeo y Captación · verificar que la búsqueda siga activa y pedir referidos por zona y tipo.'],
    'verificar'=>['Completar','Consultor · confirmar presupuesto. Captación · revisar cánones pendientes.']
];
$work=[];$volumes=array_fill_keys(array_keys($actions),0);
foreach($needs as [$zones,$type,$limit,$state,$quantity,$matches,$missing]){
    $action=$matches>0?'cotizar':(!$limit||$missing||$matches===null?'verificar':'captar');
    $volumes[$action]+=$quantity;
    $work[]=[$action,$zones,$type,$limit,$quantity,$matches,$state];
}
$signals=array_filter($insight['signals']??[],static fn($r)=>$r[3]>=3&&$r[5]!==null&&$r[5]<=2);
?>
<h3>Prioridades de hoy</h3>
<?php if($work): ?>
<p>Pedidos del período frente al inventario actual. Confirma con el consultor si la solicitud sigue abierta. Las cifras cuentan búsquedas y no equivalen a unidades por captar.</p>
<div class="cards"><?php foreach($actions as $key=>[$action,$whoActs]): ?>
<div class="card"><b><?= $action ?> · <?= $volumes[$key] ?></b><?= $whoActs ?></div>
<?php endforeach ?></div>
<label>Acción <select id="priority-filter"><option value="">Todas</option>
<?php foreach($actions as $key=>[$action]):if($volumes[$key]):?><option value="<?= $key ?>"><?= $action ?></option><?php endif;endforeach ?></select></label>
<div class="scroll" style="max-height:360px"><table id="priority-table"><thead><tr><th>Acción</th><th>Barrio pedido</th><th>Tipo</th><th>Tope COP</th><th>Pedidos</th><th>Oferta ese día</th><th>Hoy dentro del tope</th></tr></thead>
<tbody><?php foreach($work as [$key,$zones,$type,$limit,$quantity,$matches,$state]):?>
<tr data-action="<?= $key ?>"><th scope="row"><?= $actions[$key][0] ?></th><td><?= $h($zones) ?></td><td><?= $h($type) ?></td><td><?= $limit?'$ '.number_format($limit,0,',','.'):'Por confirmar' ?></td><td><?= $quantity ?></td><td><?= ['gap'=>'Sin publicación','listed'=>'Publicada','unknown'=>'Sin base'][$state] ?></td><td><?= $matches??'—' ?></td></tr>
<?php endforeach ?></tbody></table></div>
<script>document.getElementById('priority-filter').addEventListener('change',function(){
 for(const row of document.querySelectorAll('#priority-table [data-action]'))row.hidden=!!this.value&&row.dataset.action!==this.value;
});</script>
<?php elseif(!empty($coverage['n'])): ?>
<p class="warn">Faltan preferencias explícitas de barrio y tipo. Pide a los consultores confirmar la zona y el presupuesto antes de pautar.</p>
<?php endif ?>
<?php if($signals): ?>
<h3>Validar con Comercial · anuncios con pocas alternativas</h3>
<p>Tres o más tareas y hasta dos opciones actuales. La zona del anuncio es una pista, no una preferencia confirmada. No sumar estas consultas a los pedidos.</p>
<div class="scroll"><table><tr><th>Negocio</th><th>Zona del anuncio</th><th>Tipo</th><th>Tareas</th><th>Opciones hoy</th></tr>
<?php foreach(array_slice($signals,0,5) as [$op,$zone,$kind,$hits,,$qty]): ?>
<tr><td><?= $h(ucfirst($op)) ?></td><td><?= $h($zone) ?></td><td><?= $h($kind) ?></td><td><?= $hits ?></td><td><?= $qty ?></td></tr>
<?php endforeach ?></table></div>
<?php endif ?>
<nav><a class="btn" href="#origenes">Elegir canal de captación</a> <a class="btn" href="#solicitudes">Revisar solicitudes y compromisos</a></nav>
