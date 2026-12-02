<?php
declare(strict_types=1);
namespace App\Services;

/** Transcripción acotada de documentos aportados. Solo prepara campos editoriales; no escribe ni parametriza impuestos. */
final class GriCompanyDocumentService
{
    public function complete(array $draft,array $previous): array
    {
        $values=[
            'company_ciiu'=>'',
            'company_registry_review'=>'',
            'company_rut_ciiu'=>"Principal: 6820 · Actividades inmobiliarias realizadas a cambio de una retribución o por contrata.\nSecundaria: 7490 · Otras actividades profesionales, científicas y técnicas n.c.p.\nOtra actividad: 4290 · Construcción de otras obras de ingeniería civil.\nFuente: RUT DIAN aportado por la empresa, página 1.",
            'company_tax_registry'=>"Responsabilidades, calidades y atributos inscritos en el RUT aportado, casilla 53, página 1:\n05 · Renta y complementarios, régimen ordinario.\n07 · Retención en la fuente a título de renta.\n09 · Retención en la fuente en el impuesto sobre las ventas.\n14 · Informante de información exógena.\n16 · Obligación de facturar por ingresos de bienes y/o servicios excluidos.\n42 · Obligado a llevar contabilidad.\n48 · Impuesto sobre las ventas (IVA).\n52 · Facturador electrónico.\n55 · Informante de beneficiarios finales.\n\nEste listado describe la inscripción; no certifica declaraciones, pagos, entrega de información ni cumplimiento. No fija tarifas, periodicidad, vencimientos ni tratamientos de cada operación. La coexistencia de 16 y 48 debe revisarse según las operaciones; no permite considerar todos los ingresos gravados o excluidos. Los tributos territoriales, incluido ICA, requieren soportes separados: su ausencia aquí no significa inexistencia.",
            'company_address'=>'Sede principal registrada: Manga, calle 28 No. 24-79, edificio Imán, oficina 303, Cartagena, Bolívar. Cámara y RUT describen esta ubicación con distinta abreviación.',
            'company_capital'=>'Según Cámara de Comercio, páginas 3–4: capital autorizado $360.000.000 (36.000 acciones); suscrito y pagado $180.000.000 cada uno (18.000 acciones); valor nominal $10.000 por acción. Referencia registral al 06/11/2026, no saldo consultado del balance ni patrimonio total. No se incorpora a cálculos financieros.',
            'company_source'=>"Cámara de Comercio de Cartagena · certificado expedido el 06/11/2026: identificación, matrícula, capital, representación legal y objeto social.\nRUT DIAN · PDF generado el 10/11/2026: actividades económicas y responsabilidades inscritas.\nDocumentos aportados por la empresa para el informe anual 2026.",
            'company_object'=>"El objeto social comprende las siguientes líneas de trabajo:\n• Servicios inmobiliarios: asesoría, avalúos, administración y gerenciamiento de inmuebles.\n• Construcción e ingeniería: diseño, obras civiles, remodelación, interventoría, consultoría y gerencia de proyectos.\n• Comercio y servicios para inmuebles: suministro y arrendamiento de equipos y herramientas, comercialización de insumos, importación y exportación, mantenimiento y servicios especializados.\n• Inversiones y gestión de activos: adquisición, explotación y compraventa de bienes y participación en otras empresas.\n• Gestión financiera y de cartera: operaciones sobre documentos, mutuos y libranzas, garantías de arrendamiento, estudios de crédito y recuperación de cartera.\n\nEstas líneas resumen el objeto social de la Cámara de Comercio. Las actividades reportadas para este informe se identifican con los códigos del RUT.",
        ];
        foreach($values as$key=>$value){
            // Actualiza únicamente sugerencias anteriores exactas; respeta textos y vacíos editados por el analista.
            if(!array_key_exists($key,$draft)||(isset($previous[$key])&&$draft[$key]===$previous[$key]))$draft[$key]=$value;
        }
        return $draft;
    }
}
