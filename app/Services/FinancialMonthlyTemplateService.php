<?php
declare(strict_types=1);
namespace App\Services;

/** Deriva la plantilla mensual del catálogo existente, con período y gestión explícitos. */
final class FinancialMonthlyTemplateService
{
    public static function build(string $source,int $year,int $month,int $area):string
    {
        if($year<2000||$year>2100||$month<1||$month>12||$area<=0)throw new \InvalidArgumentException('Período de plantilla inválido.');
        $sheets=XlsxReaderService::readUploadedSheets($source);$rows=reset($sheets);$indicators=[];
        foreach($rows as$i=>$row)if($i>1&&!empty($row[7]))$indicators[(string)$row[7]]=(string)($row[8]??'COP');
        // Algunos lectores indexan las filas desde cero.
        if(!$indicators)throw new \RuntimeException('No se encontró el catálogo de indicadores.');
        $path=tempnam(sys_get_temp_dir(),'gestion-financiera-');if($path===false||!copy($source,$path))throw new \RuntimeException('No se pudo preparar la plantilla.');
        try{
            $zip=new \ZipArchive();if($zip->open($path)!==true)throw new \RuntimeException('Plantilla Excel inválida.');$xml=$zip->getFromName('xl/worksheets/sheet1.xml');$doc=new \DOMDocument();$doc->loadXML($xml);$ns='http://schemas.openxmlformats.org/spreadsheetml/2006/main';$xp=new \DOMXPath($doc);$xp->registerNamespace('s',$ns);$data=$xp->query('//s:sheetData')->item(0);$header=$xp->query('s:row',$data)->item(0)->cloneNode(true);while($data->firstChild)$data->removeChild($data->firstChild);$data->appendChild($header);
            $r=2;foreach($indicators as$name=>$unit){$row=$doc->createElementNS($ns,'row');$row->setAttribute('r',(string)$r);$values=[$area,'Gestión Financiera',null,null,$year,$month,$name,$unit,null,null,null,null];foreach($values as$c=>$value){if($value===null)continue;$cell=$doc->createElementNS($ns,'c');$cell->setAttribute('r',chr(65+$c).$r);if(is_int($value))$cell->appendChild($doc->createElementNS($ns,'v',(string)$value));else{$cell->setAttribute('t','inlineStr');$is=$doc->createElementNS($ns,'is');$text=$doc->createElementNS($ns,'t');$text->appendChild($doc->createTextNode($value));$is->appendChild($text);$cell->appendChild($is);}$row->appendChild($cell);}$data->appendChild($row);$r++;}
            foreach(['dimension'=>'ref','autoFilter'=>'ref']as$tag=>$attr){$element=$xp->query('//s:'.$tag)->item(0);if($element)$element->setAttribute($attr,'A1:L'.($r-1));}$zip->addFromString('xl/worksheets/sheet1.xml',$doc->saveXML());$zip->close();return $path;
        }catch(\Throwable $e){@unlink($path);throw $e;}
    }
}
