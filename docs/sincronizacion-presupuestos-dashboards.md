# Actualizar dashboards: presupuestos aprobados de 2027

Menú **PRESUPUESTOS → Actualizar dashboards**, también visible en Variables del presupuesto.

Los botones actualizan comercial, administrativo o todos los conjuntos habilitados. La conexión de servidor usa la API existente de Reportes Gerenciales, origen fijo HTTPS; nunca entrega credenciales al navegador ni utiliza el token de contratos para escribir presupuestos.

## Contrato verificado

El frontend vigente del receptor utiliza `POST ?route=presupuestos/create` con año, funcionario, área, indicador, unidad y `mes_1` a `mes_12`; `overwrite=1` reemplaza la serie. No es un POST de un mes ni una suma de incrementos. Se consulta el listado antes del envío y después se comprueban doce meses únicos y sus valores. No se envían tasas de comisión, salarios, pesos de evaluación, compensaciones ni resultados reales.

La clave de identidad es año + mes + área + indicador + funcionario + unidad. Con una copia idéntica no hay POST. Si hay duplicados anteriores, se bloquea el conjunto; no se eliminan automáticamente. Si una petición falla después de haber persistido, el reintento vuelve a consultar antes de crear. Un bloqueo por área/año evita actualizaciones simultáneas desde Gestión Financiera. El receptor conserva sus propias reglas de consolidación.

## Fuentes y pendientes

- Arriendos: escenario adoptado y reparto completo; deben coincidir los doce meses con el control comercial. Por instrucción de gerencia, las dos nuevas consultoras usan identidades exclusivas de presupuesto 900027001 y 900027002, nombres provisionales y sus 46 negocios desde febrero. No se crean contratos ni fichas de personal y no se atribuyen a otro funcionario. El conjunto no se publica incompleto si falta una vinculación.
- Ventas: presupuesto adoptado de 41559503; se envían las metas de ventas, no la comisión ni la tasa del asesor.
- Desocupaciones: control comercial guardado y un responsable real vinculado para seguimiento.
- Administrativo: facturación 1380 e incumplimientos adoptados, vinculados a los indicadores correspondientes.
- Cartera/recaudo: se conservan en amarillo y fuera de publicación mientras sus bases sean provisionales. No se infiere una aprobación de tener doce números calculados.

Las vinculaciones se conservan con control de versión. El directorio de funcionarios del receptor valida identidad y actividad, con la excepción explícita y acotada de las dos identidades provisionales de presupuesto. Un UUID interno de nómina no sustituye al ID externo. El catálogo de áreas/indicadores se consulta; no se asignan indicadores parecidos. Al contratar, se deben reasignar los doce meses de la identidad provisional en el receptor antes de publicar con la identidad real: la conexión consulta la vinculación anterior y bloquea una segunda copia si todavía existe.

## Actualización automática y trazabilidad

Cuando se activa la opción automática, guardar una versión aprobada programa una actualización. En PHP-FPM o LiteSpeed se procesa después de finalizar la respuesta al usuario. Si el hosting no dispone de esas funciones o agota su tiempo, queda una cola durable que el botón puede reanudar. No hay un cron oculto ni una sincronización desde ediciones no guardadas.

Cada petición procesa series completas y guarda un cursor. Antes de cada bloque se contrasta la versión de origen y las vinculaciones; un cambio vuelve obsoleta la ejecución pendiente. Se muestra última verificación exitosa por conjunto, en hora de Colombia, y un historial con creados, reemplazados, ya coincidentes y bloqueados. Una actualización parcial nunca se muestra como éxito completo. Consultar sin errores no significa que se haya enviado algo.

Verificación: `php tests/dashboard_budget_sync_test.php`; las pruebas son aisladas y no escriben en el destino real.

Si el dashboard reclasifica una serie de valores de arriendos entre los indicadores
9 y 10, la sincronización bloquea una segunda serie del mismo consultor y unidad,
aunque la clave exacta de destino no exista. Se debe vincular explícitamente la
serie existente antes de continuar. Las cantidades y los valores pueden compartir
indicador porque su unidad forma parte de la clave; actualizar valores conserva
las cantidades. No se elimina ni se migra información automáticamente.
