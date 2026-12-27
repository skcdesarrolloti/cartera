<style>
#sample31{width:min(96vw,1060px);max-height:88vh;overflow:auto;border:none;border-radius:15px;padding:20px;color:#163858}
#sample31::backdrop{background:#10294180}
button.sampleBtn31,#sample31 button{white-space:nowrap;background:#e0f4f2;color:#005c57;border:1px solid #8bcac5;padding:6px 9px;border-radius:7px;cursor:pointer}
#sample31 th,#sample31 td{white-space:nowrap;padding:7px}
</style>
<dialog id="sample31" aria-labelledby="sampleTitle31">
<form method="dialog" style="float:right"><button autofocus>← Volver</button></form>
<h3 id="sampleTitle31"></h3><strong></strong>
<p>Un CV bajo indica precios por m² más parecidos. Revise también cuántos casos hay y si las áreas y barrios son comparables. El CV no expresa la probabilidad de acertar.</p>
<details><summary>¿Cómo se calcula y qué significa atípico?</summary>
<p>Desde dos valores positivos usamos la desviación estándar poblacional de los valores por m² dividida por su media, en porcentaje. Desde cuatro, señalamos los que quedan más de 1,5 rangos intercuartílicos por debajo del primer cuartil o por encima del tercero. El guion indica que falta base. Los atípicos siguen en el cálculo. Esta señal del grupo filtrado es independiente de las alertas de publicación de Comercial.</p></details>
<p><label>Buscar código <input type="search" size="12"></label> <button type="button" data-only>Solo atípicos</button></p>
<div style="overflow:auto;max-height:44vh"><table><thead><tr><th>Código</th><th>Barrio</th><th>Tipo</th><th>Estrato</th><th>Área m²</th><th>Importe COP</th><th>COP/m²</th><th>Evaluación</th><th>Amoblamiento</th><th>Área privada m²</th><th>Administración COP</th><th>Habitaciones</th></tr></thead><tbody></tbody></table></div>
</dialog>
<script><?php require __DIR__.'/inventario_muestra.js'; ?></script>
