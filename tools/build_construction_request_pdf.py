"""Build the generic, non-financial technical request distributed in the app."""
from pathlib import Path
from xml.sax.saxutils import escape
from reportlab.lib import colors
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak

ROOT = Path(__file__).resolve().parents[1]
DEST = ROOT / 'public/plantillas/solicitud_tecnica_cierre_inversion.pdf'
DEST.parent.mkdir(parents=True, exist_ok=True)
for name, candidates in {
    'Body': ['C:/Windows/Fonts/arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'],
    'Strong': ['C:/Windows/Fonts/arialbd.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'],
}.items():
    font = next((Path(p) for p in candidates if Path(p).exists()), None)
    if font is None:
        raise RuntimeError('Install Arial or DejaVu Sans to build the request.')
    pdfmetrics.registerFont(TTFont(name, str(font)))
pdfmetrics.registerFontFamily('Body', normal='Body', bold='Strong', italic='Body', boldItalic='Strong')
NAVY = colors.HexColor('#214e77')
styles = {
    'title': ParagraphStyle('title', fontName='Strong', fontSize=19, leading=23, textColor=NAVY, spaceAfter=12),
    'sub': ParagraphStyle('sub', fontName='Strong', fontSize=12, leading=15, textColor=NAVY, spaceBefore=11, spaceAfter=7),
    'body': ParagraphStyle('body', fontName='Body', fontSize=9.4, leading=13.2, spaceAfter=7),
    'small': ParagraphStyle('small', fontName='Body', fontSize=8.1, leading=11, spaceAfter=5),
    'cell': ParagraphStyle('cell', fontName='Body', fontSize=8.2, leading=11),
    'head': ParagraphStyle('head', fontName='Strong', fontSize=8.2, leading=11, textColor=colors.white),
}
story = []

def p(text, style='body'):
    story.append(Paragraph(text, styles[style]))

def title(number, text):
    p(f'{number}. {text}', 'title')

def bullets(items):
    for i, text in enumerate(items, 1):
        p(f'<b>{i}.</b> {text}')

def table(headers, rows, widths):
    data = [[Paragraph(escape(t), styles['head']) for t in headers]]
    data += [[Paragraph(escape(str(t)), styles['cell']) for t in row] for row in rows]
    t = Table(data, colWidths=[n * mm for n in widths], repeatRows=1, hAlign='LEFT')
    t.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, 0), NAVY),
        ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.HexColor('#f0f5fa'), colors.white]),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('GRID', (0, 0), (-1, -1), .35, colors.HexColor('#d2dce5')),
        ('LEFTPADDING', (0, 0), (-1, -1), 7), ('RIGHTPADDING', (0, 0), (-1, -1), 7),
        ('TOPPADDING', (0, 0), (-1, -1), 6), ('BOTTOMPADDING', (0, 0), (-1, -1), 6),
    ]))
    story.extend([t, Spacer(1, 4 * mm)])

title(1, 'Solicitud de información técnica y cotizaciones')
p('Cierre del costo de inversión: cimentación, estructura y accesibilidad', 'sub')
p('Proyecto: _______________________________________________________________<br/>'
  'Solicitante / empresa: ______________________________________________________<br/>'
  'Arquitecto coordinador: ____________________________________________________<br/>'
  'Fecha de solicitud: __________________  Entrega propuesta: _____________________<br/>'
  'Contacto para la respuesta: __________________________________________________')
p('Estimado arquitecto:')
p('Solicitamos coordinar con los especialistas la entrega de los documentos, cantidades y cotizaciones '
  'descritos en esta solicitud. El objetivo es cerrar los alcances pendientes del presupuesto de inversión '
  'antes de definir recursos propios, monto del crédito y calendario de financiación.')
p('Referencia de trabajo: construcción nueva con demolición previa, usos residenciales y comerciales, '
  'zonas comunes, cubierta y equipos. Confirmar los acabados medio-altos de vivienda y la entrega básica '
  'de locales con el propietario. El plano arquitectónico es un punto de partida, no un metrado estructural.')
p('Entrega coordinada requerida', 'sub')
table(['Documento', 'Contenido mínimo / formato'], [
    ('Planos vigentes', 'Arquitectura coordinada, plantas, cortes, niveles, usos y áreas. PDF firmado y archivo editable cuando esté comprendido en la contratación; indicar fecha y revisión.'),
    ('Estudios y diseños', 'Informe geotécnico, cimentación, estructura y solución de accesibilidad. Responsable, matrícula profesional, memorias y firma según competencia.'),
    ('Cantidades y presupuesto', 'Excel editable con código, actividad, unidad, cantidad, medición, precio unitario, subtotal y soporte; separar cada capítulo y evitar elementos repetidos.'),
    ('Ofertas y cronograma', 'Cotizaciones identificadas y comparables; vigencia, inclusiones, impuestos, pagos y plazo. Cronograma de demolición, ejecución, compras y entrega.'),
], [42, 132])
p('Por favor indicar responsables y fechas de entrega para cada bloque. Si un documento no existe, '
  'informar su alcance de contratación, costo y plazo; no marcarlo como entregado ni asignar cero a lo desconocido.')
p('Esta solicitud no acepta una oferta ni constituye una orden de compra o inicio de obra. No define '
  'soluciones técnicas, cantidades de perforación, capacidades de equipos ni dimensiones de diseño.', 'small')
story.append(PageBreak())

title(2, 'Cimentación y condiciones del suelo')
p('Responsables: ingeniero geotecnista y calculista, con coordinación del arquitecto.', 'sub')
bullets([
    '<b>Estudio geotécnico firmado:</b> exploración y ensayos realizados, estratigrafía, agua subterránea, '
    'recomendaciones de cimentación, capacidad y asentamientos, excavaciones, contenciones e interacción con vecinos. '
    'El especialista definirá la investigación necesaria para este proyecto.',
    '<b>Diseño de cimentación:</b> planos, memorias, especificaciones y revisión coordinada con la estructura. '
    'Distinguir solución ordinaria de mejoramiento, cimentación profunda u otras obras especiales si se requieren.',
    '<b>Condiciones de ejecución:</b> acceso de equipos, manejo de agua, entibados, apuntalamiento, protección de '
    'predios vecinos, retiro, transporte y disposición autorizada de materiales.',
    '<b>Cotizaciones separadas:</b> estudio/diseño y ejecución. Ofertar sobre cantidades y planos de la misma revisión; '
    'indicar actividades incluidas, exclusiones y controles de calidad.',
])
p('Cantidades que deben medirse - no diligenciar con supuestos del plano nuevo', 'sub')
table(['Actividad / elemento', 'Unidad', 'Soporte solicitado'], [
    ('Excavación, cargue y retiro', 'm³', 'Volumen, tipo de material, distancia y destino; aclarar esponjamiento y si transporte está incluido.'),
    ('Rellenos y mejoramientos', 'm³', 'Volumen compactado, material, procedencia y control de compactación.'),
    ('Concreto de cimentación', 'm³', 'Elemento, resistencia y medición; separar limpieza de concreto estructural.'),
    ('Acero de refuerzo', 'kg', 'Despiece por elemento, especificación y tratamiento del desperdicio.'),
    ('Formaleta y entibados', 'm² / unidad', 'Superficie de contacto o solución diseñada; sin confundir con área de piso.'),
    ('Pilotes u obras especiales, si aplican', 'm / unidad', 'Diámetro, longitud, cantidad, pruebas y método según diseño.'),
    ('Manejo extraordinario de agua', 'Actividad / tiempo', 'Sistema, duración, equipos y energía, según condiciones previstas.'),
], [59, 23, 92])
p('Conciliación con el presupuesto actual', 'sub')
p('Entregar un cuadro que identifique lo ya contemplado por los paquetes de construcción, el alcance que '
  'falta y el costo neto adicional. La reserva de suelo no sustituye el estudio ni el precio de toda la '
  'cimentación. Ajustar o retirar la reserva cuando el riesgo quede contratado, sin sumarla otra vez a la misma obra.')
story.append(PageBreak())

title(3, 'Estructura y cargas del edificio')
p('Responsable del diseño: ingeniero calculista. Ejecución: constructor o contratista especializado.', 'sub')
bullets([
    '<b>Planos y memorias firmados:</b> sistema estructural, materiales, elementos y cargas, coordinados con '
    'arquitectura, cimentación e instalaciones. Incluir revisiones exigibles y observaciones por resolver.',
    '<b>Tanques y equipos:</b> confirmar capacidad real, ubicación, apoyos y cargas de agua, bombas, '
    'climatización y otros equipos. Su representación en el plano no confirma carga admisible ni volumen.',
    '<b>Mediciones trazables:</b> por piso y elemento, vinculadas a plano/revisión. Identificar elementos '
    'compartidos y componentes incluidos en halls, escaleras, balcones o paquetes por área.',
    '<b>Oferta de ejecución:</b> separar concreto, acero, formaleta, colocación/bombeo, montaje, '
    'apuntalamiento, desencofrado, equipos y ensayos; indicar qué conceptos ya están incluidos en cada precio.',
])
p('Cuadro de cantidades y precios requerido', 'sub')
table(['Elemento', 'Medición / unidad', 'Desglose solicitado'], [
    ('Columnas y muros estructurales', 'Concreto m³; acero kg; formaleta m²', 'Por piso y tipo, con especificación y referencia al plano.'),
    ('Vigas', 'Concreto m³; acero kg; formaleta m²', 'Secciones y longitudes; distinguir vigas de cimentación.'),
    ('Losas de entrepiso', 'Área m² y componentes medidos', 'Sistema, espesor y volúmenes; refuerzo, aligeramiento y apoyos según diseño.'),
    ('Escaleras y balcones', 'Componentes medidos', 'Número de tramos/elementos y alcance; conciliar lo incluido en áreas comunes.'),
    ('Cubierta y placa para tanques', 'Componentes medidos', 'Distinguir estructura de pendientes, impermeabilización y acabado.'),
    ('Equipos y controles de ejecución', 'Actividad / tiempo', 'Bombeo, izaje, apuntalamiento y ensayos con plazo y alcance.'),
], [44, 54, 76])
p('Separar servicios profesionales de ejecución', 'sub')
p('Identificar honorarios de cálculo, revisión, dirección, interventoría o supervisión técnica, según '
  'corresponda. Explicar qué incluye la remuneración del constructor y qué administración está incorporada. '
  'No adicionar un AIU u honorarios a una oferta integral que ya los contenga.')
p('El precio SISPAC por m² es una referencia paramétrica: se requiere conciliarlo con estas cantidades. '
  'No sumar una estructura completa encima de paquetes que ya la contemplan; cuantificar y documentar el reemplazo.')
story.append(PageBreak())

title(4, 'Accesibilidad y transporte vertical')
p('Responsable: arquitecto; apoyo del calculista, diseñador eléctrico y proveedor especializado si corresponde.', 'sub')
bullets([
    '<b>Plano y memoria de accesibilidad:</b> ruta desde el andén, accesos, locales, viviendas y zonas comunes; '
    'niveles y desniveles, puertas, circulaciones, estacionamientos y servicios sanitarios que correspondan.',
    '<b>Justificación por usos:</b> indicar criterios normativos aplicables, solución propuesta y aspectos '
    'pendientes de curaduría. No presumir obligación de ascensor ni su exención solamente por el número de pisos.',
    '<b>Solución para niveles superiores:</b> explicar si requiere equipo u obra adicional, sus condiciones '
    'y las alternativas técnicamente admisibles. Si no hay costo adicional, entregar fundamento profesional escrito.',
    '<b>Requisitos del equipo, si aplica:</b> capacidad, paradas, recorrido, dimensiones, espacios, foso, '
    'apoyos, energía, respaldo y puesta en servicio, según la solución diseñada.',
])
table(['Parte de la cotización', 'Contenido mínimo'], [
    ('Equipo y suministro', 'Modelo o solución, capacidad, especificación, transporte, impuestos, entrega y vigencia.'),
    ('Obra e instalaciones asociadas', 'Foso, estructura, adecuaciones civiles, acometida eléctrica y coordinación con otros capítulos.'),
    ('Montaje y entrega', 'Instalación, pruebas, inspección/certificación, puesta en servicio, capacitación y garantías.'),
    ('Operación posterior', 'Mantenimiento, consumo estimado, repuestos y condiciones de servicio, separados de la inversión inicial.'),
], [53, 121])
p('Fundamento para la revisión profesional', 'sub')
p('<b>NSR-10, A.1.3.2 y Título H:</b> orientan la investigación y el informe geotécnico. '
  '<b>A.1.3.4:</b> corresponde al diseño estructural por el ingeniero facultado y a la verificación de '
  'resistencia, rigidez y deformaciones. No permiten resolver aquí la cimentación con un porcentaje.')
p('<b>Decreto 1077 de 2015, arts. 2.2.3.4.2.1 y 2.2.3.4.2.2:</b> contemplan parámetros de accesibilidad '
  'para edificios abiertos al público y su aplicación pertinente a vivienda nueva. El arquitecto debe '
  'justificar el alcance para el proyecto mixto y sus soluciones concretas.')
p('Fuentes de consulta (verificar modificaciones y aplicación al proyecto):<br/>'
  '<link href="https://normograma.supersalud.gov.co/compilacion/docs/decreto_0926_2010.htm" color="#214e77">'
  'Reglamento NSR-10 y normas relacionadas - compilación oficial</link><br/>'
  '<link href="https://cancilleria.gov.co/sites/default/files/Normograma/docs/decreto_1077_2015_pr024.htm" color="#214e77">'
  'Decreto 1077 de 2015 - artículos de accesibilidad</link>', 'small')
story.append(PageBreak())

title(5, 'Cotizaciones, conciliación y entrega final')
p('Solicitar ofertas sobre la misma revisión de planos, especificaciones y cantidades. Procurar al menos '
  'dos ofertas comparables en alcances críticos; si solo se consigue una, documentar la limitación.', 'body')
p('Identificación mínima de cada oferta', 'sub')
p('Proveedor: __________________________  Referencia: ___________________________<br/>'
  'Fecha: _____________________________  Vigencia: ______________________________<br/>'
  'Alcance / revisión de planos: __________________________________________________<br/>'
  'Forma de pago y anticipos: ___________________________________________________<br/>'
  'Plazo, garantías y condiciones de reajuste: _______________________________________')
p('Formato de precios - entregar completo en Excel', 'sub')
table(['Código', 'Actividad / especificación', 'Unidad', 'Cantidad', 'Precio unitario', 'Subtotal'], [
    ('', '', '', '', '', ''), ('', '', '', '', '', ''), ('', '', '', '', '', ''),
], [17, 57, 20, 23, 29, 28])
p('Agregar columnas de impuestos, administración/honorarios o AIU si aplica, inclusiones, exclusiones y '
  'soporte de medición. Aclarar transporte, disposición, montaje, pruebas y certificaciones. No duplicar '
  'desperdicios o transporte ya contenidos en un precio unitario.', 'small')
p('Matriz de conciliación con el presupuesto', 'sub')
table(['Capítulo', 'Qué debe quedar resuelto'], [
    ('Cimentación y suelo', 'Partidas ya incluidas, diferencia de ejecución y tratamiento de la reserva especial de suelo.'),
    ('Estructura', 'Elementos compartidos, descuento de paquetes anteriores y separación de honorarios/administración.'),
    ('Accesibilidad', 'Solución justificada, inversión adicional o soporte de que no existe costo adicional.'),
], [43, 131])
p('Indicar para cada reemplazo: importe anterior, importe cotizado, descuento aplicado y valor neto '
  'revisado. No sumar simultáneamente una provisión y la oferta que la sustituye.')
p('Criterio de recepción del cierre', 'sub')
p('Entregar un índice de documentos, responsables y revisiones; diseños y cantidades coordinados; '
  'ofertas e impuestos conciliados; cronograma; exclusiones resueltas; reservas revisadas y un presupuesto '
  'consolidado firmado o validado por los responsables. Identificar lo que continúe pendiente con su '
  'impacto estimado y fecha de resolución, sin presentarlo como cero.')
p('En el aplicativo se actualizará la misma partida, su fundamento y observaciones, registrando proveedor, '
  'referencia y fecha. Guardar una nueva versión conservará el historial. El costo final, recursos propios '
  'y calendario de pagos servirán después para definir cuánto financiar.')
p('La entrega no acredita por sí sola una confiabilidad estadística del 95 %: ese objetivo requiere un '
  'análisis de riesgos e incertidumbre sustentado. Ninguna cotización se acepta mediante esta solicitud.', 'small')

def decorate(canvas, doc):
    width, height = A4
    canvas.setTitle('Solicitud técnica y cotizaciones para cierre de inversión')
    canvas.setAuthor('SKC - Gestión financiera')
    canvas.setStrokeColor(NAVY)
    canvas.setLineWidth(.7)
    canvas.line(18 * mm, height - 17 * mm, width - 18 * mm, height - 17 * mm)
    canvas.setFont('Strong', 8)
    canvas.setFillColor(NAVY)
    canvas.drawString(18 * mm, height - 13 * mm, 'SKC | Gestión financiera | Solicitud al arquitecto')
    canvas.setFont('Body', 7.5)
    canvas.setFillColor(colors.HexColor('#526477'))
    canvas.drawString(18 * mm, 13 * mm, 'Anexo técnico de construcción | Versión 1 | 11/12/2026')
    canvas.drawRightString(width - 18 * mm, 13 * mm, f'Página {doc.page}')

doc = SimpleDocTemplate(str(DEST), pagesize=A4, rightMargin=18 * mm, leftMargin=18 * mm,
                        topMargin=24 * mm, bottomMargin=21 * mm, title='Solicitud técnica de cierre de inversión')
doc.build(story, onFirstPage=decorate, onLaterPages=decorate)
print(DEST)
