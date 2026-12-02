<?php

declare(strict_types=1);

$academicService = new \App\Services\BalanceChartService();
$academicVertical = $academicService->comparison((float)$esfActual['activo_corriente'], (float)$esfComparar['activo_corriente'], (float)$esfActual['total_activo'], (float)$esfComparar['total_activo']);
$academicHorizontal = $academicService->comparison((float)$esfActual['total_activo'], (float)$esfComparar['total_activo'], (float)$esfActual['total_activo'], (float)$esfComparar['total_activo']);
$academicPct = static fn($value): string => $value === null ? 'N/A' : number_format((float)$value, 2, ',', '.') . '%';
$academicBaseLabel = (string)($monthLabels[$balanceSourceMonthCompareYear] ?? 'Sin corte') . ' ' . $selectedCompareYear;
$academicActualLabel = (string)($monthLabels[$balanceSourceMonthYear] ?? 'Sin corte') . ' ' . $selectedYear;
?>
<details class="mb-3 screen-only" id="academia-esf" open>
  <summary class="fw-semibold">Academia: como leer los porcentajes del analisis vertical y horizontal</summary>
  <div class="card shadow-sm mt-2"><div class="card-body">
    <p><strong>Cortes utilizados:</strong> base <?php echo $h($academicBaseLabel); ?> y actual <?php echo $h($academicActualLabel); ?>. Las tablas y la grafica usan las mismas cuentas de esos cortes.</p>
    <div class="row g-3">
      <div class="col-lg-6">
        <h3 class="h6">Vertical: que peso tiene cada rubro</h3>
        <p>Compara una cuenta con el total de activos de su propio corte. Indica cuantos pesos de cada 100 pesos en activos representa ese rubro.</p>
        <p><code>Participacion vertical (%) = Valor del rubro / Total de activos del mismo corte × 100</code></p>
        <p class="mb-1"><strong>Ejemplo: activo corriente actual</strong></p>
        <p><?php echo $formatMoney($esfActual['activo_corriente']); ?> / <?php echo $formatMoney($esfActual['total_activo']); ?> × 100 = <strong><?php echo $academicPct($academicVertical['vert_actual']); ?></strong>.</p>
        <p>En la base representa <?php echo $academicPct($academicVertical['vert_prev']); ?>.
          <?php if ($academicVertical['vert_actual'] !== null && $academicVertical['vert_prev'] !== null): ?>
            El cambio de peso es <?php echo number_format($academicVertical['vert_actual'] - $academicVertical['vert_prev'], 2, ',', '.'); ?> <strong>puntos porcentuales</strong>.
          <?php endif; ?>
          La diferencia entre participaciones se expresa en puntos porcentuales; no equivale al crecimiento del saldo.</p>
      </div>
      <div class="col-lg-6">
        <h3 class="h6">Horizontal: cuanto cambio entre cortes</h3>
        <p>Compara el mismo rubro entre la base y el corte actual. Muestra el cambio en pesos y su magnitud porcentual frente al saldo base.</p>
        <p><code>Variacion en pesos = Actual − Base</code><br><code>Variacion (%) = (Actual − Base) / ABS(Base) × 100</code></p>
        <p class="mb-1"><strong>Ejemplo: activo total</strong></p>
        <p><?php echo $formatMoney($esfActual['total_activo']); ?> − <?php echo $formatMoney($esfComparar['total_activo']); ?> = <strong><?php echo $formatMoney($academicHorizontal['var_abs']); ?></strong>.<br>
          <?php echo $formatMoney($academicHorizontal['var_abs']); ?> / <?php echo $formatMoney(abs($esfComparar['total_activo'])); ?> × 100 = <strong><?php echo $academicPct($academicHorizontal['var_pct']); ?></strong>.</p>
      </div>
    </div>
    <ul class="small mb-2">
      <li>Base cero: la variacion porcentual es N/A; el cambio en pesos sigue siendo calculable.</li>
      <li>Base negativa: el aplicativo usa su valor absoluto como denominador. Interpreta tambien los signos y los valores en pesos.</li>
      <li>Si los meses comparados son distintos, el porcentaje mide el cambio entre esos cortes; no es una variacion del mismo mes ni una tasa anualizada.</li>
      <li>El patrimonio se lee de sus cuentas. Una diferencia de cuadre se muestra para conciliar, sin sumarla ni restarla al patrimonio.</li>
      <li>Los semaforos son reglas orientativas del aplicativo. El umbral de estabilidad es ±3%; no es una regla NIIF ni demuestra por si solo salud financiera.</li>
    </ul>
    <p class="small text-muted mb-0">Referencia conceptual: <a href="https://openstax.org/books/principles-financial-accounting/pages/a-financial-statement-analysis" target="_blank" rel="noopener noreferrer">OpenStax: analisis de estados financieros</a>. La convencion ABS(Base) y los semaforos corresponden a este aplicativo.</p>
  </div></div>
</details>
