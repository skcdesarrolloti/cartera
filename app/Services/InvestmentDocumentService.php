<?php
declare(strict_types=1);
namespace App\Services;
/** Original documents remain private. Read text only; never execute embedded content. */
final class InvestmentDocumentService
{
    public static function validate(string $bytes,string $name):string
    {
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if($ext==='pdf'){\App\Repositories\TravelDocumentRepository::validatePdf($bytes,$name);return 'pdf';}
        if($ext!=='docx')throw new \InvalidArgumentException('Selecciona PDF o Word (.docx), máximo 2 MB.');
        self::wordText($bytes);return 'docx';
    }
    private static function wordText(string $bytes):string
    {
        if(strlen($bytes)>2*1024*1024||!str_starts_with($bytes,"PK\x03\x04"))throw new \InvalidArgumentException('Word inválido o mayor de 2 MB. Usa un .docx sin contraseña.');
        $tmp=tempnam(sys_get_temp_dir(),'inv_docx_');if($tmp===false)throw new \RuntimeException('No se pudo leer Word.');$zip=new \ZipArchive();$opened=false;
        try{file_put_contents($tmp,$bytes);if($zip->open($tmp)!==true)throw new \InvalidArgumentException('El archivo Word está dañado o protegido.');$opened=true;$total=0;if($zip->numFiles>500)throw new \InvalidArgumentException('Documento Word demasiado complejo.');
            for($i=0;$i<$zip->numFiles;$i++){$s=$zip->statIndex($i);$total+=$s['size'];if($total>20*1024*1024||str_contains(strtolower($s['name']),'vbaproject'))throw new \InvalidArgumentException('Word no admitido: contenido excesivo o macros.');}
            $types=$zip->getFromName('[Content_Types].xml');$xml=$zip->getFromName('word/document.xml');if(!is_string($types)||!str_contains($types,'wordprocessingml.document.main+xml')||!is_string($xml)||strlen($xml)>2*1024*1024||preg_match('/<!DOCTYPE|<!ENTITY/i',$xml))throw new \InvalidArgumentException('El archivo no es un documento Word .docx válido.');
            $dom=new \DOMDocument();if(!@$dom->loadXML($xml,LIBXML_NONET))throw new \InvalidArgumentException('No se pudo leer el texto de Word.');$xp=new \DOMXPath($dom);$lines=[];
            foreach($xp->query('//*[local-name()="p"]')as$p){$text='';foreach($xp->query('.//*[local-name()="t" and not(ancestor::*[local-name()="del"])]',$p)as$t)$text.=$t->textContent;$lines[]=$text;}
            $text=implode("\n",$lines);if(strlen($text)>500000)throw new \InvalidArgumentException('Texto de Word demasiado extenso.');return$text;
        }finally{if($opened)$zip->close();unlink($tmp);}
    }
    public static function extract(string $bytes,string $name):array
    {
        if(strtolower(pathinfo($name,PATHINFO_EXTENSION))==='docx')return InvestmentPdfService::fromText(self::wordText($bytes),$name);
        return InvestmentPdfService::extract($bytes,$name);
    }
    public static function mime(string $name):string{return strtolower(pathinfo($name,PATHINFO_EXTENSION))==='docx'?'application/vnd.openxmlformats-officedocument.wordprocessingml.document':'application/pdf';}
}
