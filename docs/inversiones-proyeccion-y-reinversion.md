# Rendimientos financieros · 42100503

La ficha mantiene separados ingreso bruto causado, pago de intereses, retención,
cargos y devolución de principal. Guardar borrador no adopta el presupuesto;
guardar y aplicar reemplaza la cuenta por sus doce rendimientos brutos.

## Lectura documental

`InvestmentPdfService` usa la librería PDF local ya instalada. Reconoce etiquetas
explícitas y ofrece candidatos con evidencia, sin ejecutar instrucciones del
documento. Varias bases o tasas no se resuelven arbitrariamente. No infiere
retenciones, cargos ni equivalencias de monedas; escaneos y documentos no
interpretables quedan para revisión manual. El PDF privado y sus versiones se
conservan aunque la lectura falle.

El analista marca qué campos adoptar. Los campos existentes no se seleccionan
por defecto, salvo la ficha completamente nueva. Las bases revisadas conservan
el nombre del soporte y los fragmentos aceptados. Las acciones `extract` y
`preview` requieren la sesión, CSRF, área y versión vigentes; no guardan ni
adoptan importes.

## Tasas variables

Cada mes recibe una tasa EA, incluyendo valores negativos mayores que -100 % y
ceros explícitos. Falta de tasa es pendiente. Dentro de cada cupón se encadenan
los factores de los tramos mensuales según días reales/base. El capital vuelve
al principal original después de cada cupón: no se reinvierten pagos por defecto.
Los cupones iniciados el año anterior requieren las tasas históricas pertinentes.

Media, mediana y media geométrica de factores EA sirven para proponer hipótesis
en meses vacíos, con mínimo dos observaciones, sin sobrescribir meses digitados.
Al copiar fichas a otro año se vacían las tasas históricas y proyectadas: una
proyección del año anterior no se convierte en dato real. Flujos con cambios de
capital o acumulación en valor de unidad de un FIC se concilian mediante el
detalle mensual de extracto.

## Reinversión comparativa

Es una inversión hipotética separada, no incluida en el presupuesto adoptado.
Recibe solo pagos netos del instrumento original correspondientes al año, desde
la última fecha de pago de cada mes más el plazo de disponibilidad. Si el extracto
no trae fechas diarias se utiliza fin de mes, declarado expresamente.

La nueva tasa EA, la retención efectiva y la fuente son obligatorias. Se supone
un producto líquido sin cargos adicionales, base 365, que capitaliza su beneficio
neto al cierre mensual. Cada aporte genera rendimiento únicamente por sus días
disponibles. No se reinvierte principal original, ni se renueva un CDT, ni se
ejecutan operaciones bancarias. Los pagos disponibles en el siguiente año no
generan rendimientos en el año de origen.

El saldo nuevo concilia aportes más rendimientos netos. El ingreso comparado
con reinversión es ingreso original más rendimiento adicional, nunca más los
aportes. Para presupuestar una reinversión aprobada se registra otra ficha con
sus propias condiciones; el aporte no se registra como ingreso.

## Validación

`php tests/investment_projection_test.php` incluye la suite anterior y verifica
tasas fijas/variables, períodos entre años, pérdidas, pendientes, retenciones,
disponibilidad, capitalización, ausencia de duplicaciones, lectura y ambigüedad.
Admite como argumento opcional un PDF sintético con el título de la fixture para
probar la lectura real. `node --check app/Assets/vendor/investment-budget.js`.
