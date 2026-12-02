<?php
declare(strict_types=1);
namespace App\Services;

final class GriReportDraftService
{
    public function companyFields(): array
    {
        return ['company_alias'=>'Sigla','company_domicile'=>'Domicilio','company_registration'=>'Matrícula de la sociedad','company_framework'=>'Marco contable registrado','company_establishment'=>'Establecimiento de comercio','company_ciiu'=>'CIIU · Cámara de Comercio','company_rut_ciiu'=>'Actividades económicas · RUT DIAN','company_tax_registry'=>'Responsabilidades inscritas en el RUT','company_registry_review'=>'Diferencias documentales y revisión pendiente','company_address'=>'Sede principal registrada','company_capital'=>'Capital registrado · no es el patrimonio contable','company_object'=>'Objeto social · líneas de trabajo','company_source'=>'Fuente y fecha del soporte','legal_representative'=>'Representante legal','legal_alternate'=>'Representante legal suplente'];
    }

    public function reportCompanyFields(): array
    {
        return array_diff_key($this->companyFields(),array_flip(['company_ciiu','company_registry_review']));
    }

    /** Completa solo el borrador de esta sociedad; no escribe en base de datos ni altera versiones. */
    public function certificateDraft(array $draft): array
    {
        if(preg_replace('/\D/','',(string)($draft['nit']??''))!=='9006232424')return $draft;
        $values=[
            'company_alias'=>'SK&C S.A.S.', 'company_domicile'=>'Cartagena, Bolívar, Colombia',
            'company_registration'=>'31507012 · matrícula: 31 de mayo de 2013',
            'company_framework'=>'Grupo II', 'company_establishment'=>'SUCASA INMOBILIARIA',
            'company_ciiu'=>'Principal: 6820. Secundaria: 4330. Otras: 4111 y 6810. Registro de actividades; no acredita ejecución durante el periodo.',
            'company_object'=>"Además de la administración de arriendos y los servicios inmobiliarios actualmente reportados, el objeto social contempla líneas que, según la información suministrada por la empresa, aún no se ejecutan: diseño, construcción, remodelación, interventoría y consultoría de obras; gerencia de proyectos; servicios de ingeniería; asesoría, avalúos y dirección inmobiliaria; suministro y arrendamiento de equipos y herramientas; comercialización, importación y exportación de bienes e insumos; servicios y mantenimiento de inmuebles; fumigación y desinfección; operaciones sobre documentos y títulos; compraventa de bienes y participaciones empresariales; adquisición y explotación de inmuebles y operaciones de mutuo.\n\nEstas facultades se recuerdan como posibilidades del objeto social; no se presentan como actividades ejecutadas, inversiones aprobadas ni impactos medidos en 2026. Resumen del fragmento aportado: el texto continúa en otra página y debe cotejarse con el certificado completo antes de publicar.",
            'company_source'=>'Fragmentos del certificado de Cámara de Comercio aportados por el usuario. Renovación registrada: 26 de marzo de 2026. Fecha de expedición del certificado: pendiente de confirmar; no equivale a la fecha de renovación.',
            'legal_representative'=>'NASSIF ABUITA NASSAR', 'legal_alternate'=>'GLORIA MARIA CORREA RIVERA',
        ];
        foreach($values as$key=>$value)if(!array_key_exists($key,$draft))$draft[$key]=$value;
        if(in_array($draft['company']??'',['Soluciones Comerciales y Cosntructivas S.A.S','Soluciones Comerciales y Cosntructivas S.A.S.'],true))$draft['company']='SOLUCIONES COMERCIALES Y CONSTRUCTIVAS S.A.S.';
        $draft['scope']=str_replace('[razón social por confirmar]',(string)$draft['company'],(string)($draft['scope']??''));
        return (new GriCompanyDocumentService())->complete($draft,$values);
    }

    public function purposeSuggestion(): string
    {
        return "Este informe explica cómo va la empresa y qué aporta a las personas con las que trabaja. Mostrará cuánto valor genera, cómo lo distribuye y qué recursos conserva para sostener su operación. También presentará sus efectos sobre el medio ambiente y la sociedad, a medida que se cuente con información respaldada.\n\nLa lectura ayudará a la asamblea a reconocer los avances, entender las dificultades y decidir qué mejorar. Cada apartado distinguirá los resultados comprobados, las acciones en curso y los temas pendientes.\n\nEl informe toma como referencia los acuerdos del Protocolo de Familia sobre continuidad, cuidado del patrimonio y valores: honestidad, justicia, respeto, responsabilidad y transparencia. El objetivo es orientar decisiones que fortalezcan la empresa y su continuidad entre generaciones.";
    }

    public function defaults(int $year, int $month): array
    {
        $data=['company'=>'','nit'=>'','activities'=>'Administración de arriendos y servicios inmobiliarios',
            'period_start'=>sprintf('%04d-01-01',$year),'period_end'=>sprintf('%04d-12-31',$year),
            'purpose'=>$this->purposeSuggestion(),'scope'=>''];
        $data['scope']=$this->scopeSuggestion($data);return (new GriReportRoadmapService())->normalize($data);
    }

    public function scopeSuggestion(array $data): string
    {
        $company=trim((string)($data['company']??''))?:'[razón social por confirmar]';
        $activities=trim((string)($data['activities']??''))?:'[actividades por confirmar]';
        $start=$this->readableDate((string)($data['period_start']??'[fecha inicial]'));
        $end=$this->readableDate((string)($data['period_end']??'[fecha final]'));
        return 'Empresa y periodo'."\n".$company.'. Del '.$start.' al '.$end.'. Actividades incluidas: '.$activities.".\n\nRecursos propios\nPresentaremos los ingresos de las comisiones y servicios de la empresa, junto con sus costos y gastos. Explicaremos cómo se distribuye el valor identificado entre trabajadores, proveedores, Estado y demás destinatarios.\n\nDinero de terceros\nLos cánones, depósitos y otros recursos administrados para propietarios o arrendatarios se mostrarán por separado. Por ejemplo: el arriendo que recaudamos para entregar al propietario no es un ingreso propio; la comisión de nuestro servicio sí lo es, con su soporte.\n\nPersonas y actividades incluidas\nRevisaremos los efectos de la operación sobre trabajadores, clientes, propietarios, arrendatarios y proveedores. Las sedes y actividades cubiertas deberán identificarse. Otras sociedades y el patrimonio personal de los familiares quedan fuera, salvo que se acuerde y documente su inclusión.\n\nInformación pendiente y cierre\nLas cifras llegan hasta el corte indicado en la consulta. Los meses pendientes se completarán con datos reales. Antes de publicar revisaremos los soportes y dejaremos claros los asuntos que aún falten por confirmar.";
    }

    private function readableDate(string $value): string
    {
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        if(!$date||$date->format('Y-m-d')!==$value)return $value;
        $months=[1=>'enero',2=>'febrero',3=>'marzo',4=>'abril',5=>'mayo',6=>'junio',7=>'julio',8=>'agosto',9=>'septiembre',10=>'octubre',11=>'noviembre',12=>'diciembre'];
        return $date->format('j').' de '.$months[(int)$date->format('n')].' de '.$date->format('Y');
    }

    public function validate(array $input, int $year): array
    {
        $out=[];
        foreach(['company'=>240,'nit'=>60,'activities'=>3000,'purpose'=>12000,'scope'=>12000,'period_start'=>10,'period_end'=>10] as $field=>$limit){
            if(!isset($input[$field])||!is_string($input[$field]))throw new \InvalidArgumentException('Falta un campo del borrador. Recarga y revisa el formulario.');
            $out[$field]=trim($input[$field]);if(strlen($out[$field])>$limit)throw new \InvalidArgumentException('El campo '.$field.' supera la extensión permitida.');
        }
        foreach($this->companyFields() as$field=>$label){if(!array_key_exists($field,$input))continue;$value=$input[$field]??'';if(!is_string($value)||strlen($value)>6000)throw new \InvalidArgumentException('Revisa el campo '.$label);$out[$field]=trim($value);}
        foreach(['period_start','period_end']as$field){$date=\DateTimeImmutable::createFromFormat('!Y-m-d',$out[$field]);if(!$date||$date->format('Y-m-d')!==$out[$field]||(int)$date->format('Y')!==$year)throw new \InvalidArgumentException('Las fechas deben ser válidas y pertenecer al año del informe.');}
        if($out['period_start']>$out['period_end'])throw new \InvalidArgumentException('La fecha inicial no puede superar la final.');
        if($out['purpose']===''||$out['scope']==='')throw new \InvalidArgumentException('Completa el propósito y el alcance para guardar el borrador.');
        foreach((new GriReportRoadmapService())->fields()as$field=>$default){
            $value=$input[$field]??$default;
            if(!is_string($value))throw new \InvalidArgumentException('El contenido de un apartado no es válido.');
            $limit=str_starts_with($field,'chapter_')?12000:(str_starts_with($field,'support_')?3000:240);
            if(strlen($value)>$limit)throw new \InvalidArgumentException('El campo '.$field.' supera la extensión permitida.');
            if(str_starts_with($field,'status_')&&!in_array($value,['Pendiente','En preparación','En revisión'],true))throw new \InvalidArgumentException('El estado de trabajo no es válido. No se aprueba desde este formulario.');
            $out[$field]=trim($value);
        }
        return $out;
    }
}
