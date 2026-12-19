# Inteligencia de demanda · integración para el panel comercial

La página GET /finanzas/objetivos-estrategicos/demanda está en Seguimiento de los objetivos estratégicos. Usa la sesión de Cartera. Solo consulta Reportes desde el servidor mediante ReportesApi. No almacena respuestas ni modifica datos.

## Traslado

1. Tomar RentalDemand::queries, read y build en app/Services/RentalDemand.php y las pruebas tests/rental_demand_test.php. Adaptar el transporte del panel al cliente autorizado de Comercial con su propio identificador y el token de servidor. Nunca enviarlo al navegador ni copiarlo en este paquete.
2. En Reportes, actualizar el espejo ApiCatalogo::CONSUMIDORES para cartera con GET reportes/cotizaciones y reportes/tickets además de las 13 rutas existentes. Confirmar para Comercial esas dos rutas y reportes/tickets/conversion y reportes/colocaciones/indicadores. Validar contrato con las pruebas de ambos repositorios antes de exigir autenticación. El registro de esta aplicación no cambia el catálogo remoto.
3. Usar la vista app/Views/finanzas/demanda_arriendo.php como referencia. Sustituir la sesión, rutas, menú y meses de Cartera por los del panel. Respetar permisos del consultor y del equipo antes de consultar. El consolidado suma las filas excluyentes por estado y funcionario una sola vez. Los motivos no se suman al embudo.
4. Ampliar el contrato con una fila por ticket, identificador de contacto seudonimizado, preferencias y canon, fechas de llamada, asignación, primera gestión, cotización, cita, visita realizada y reactivación. El detalle de conversión revisado no entregó esa secuencia. El informe de cotizaciones por fecha de emisión no comparte el universo del embudo de creación. No sumar únicos mensuales. Los tipos de inmuebles de desistimientos son un universo distinto a la falta de oferta.
5. Ejecutar php tests/rental_demand_test.php y php tests/reportes_api_test.php. Para validar, comparar año cerrado, período actual, mes abierto, un consultor y empresa. La referencia histórica de enero a noviembre de 2026 era 1747 tareas, 11 exclusiones, 139 entregas por estado y 138 vinculadas. Los estados pueden cambiar al actualizarse Reportes.
