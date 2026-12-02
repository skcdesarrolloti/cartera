<?php
declare(strict_types=1);
namespace App\Services;

/** XLSX nativo sin servicios externos. Textos siempre se escriben como texto, no como fórmulas. */
final class AuditXlsxResponseService
{
  private static function xml(string $text): string
  {
    return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u','',$text) ?? '',ENT_XML1|ENT_QUOTES,'UTF-8');
  }

  public static function column(int $number): string
  {
    $result='';
    while ($number>0) { $result=chr(65+(($number-1)%26)).$result;$number=intdiv($number-1,26); }
    return $result;
  }

  public static function write(string $path,array $sheets): void
  {
    $zip=new \ZipArchive();
    if ($zip->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE)!==true) throw new \RuntimeException('No fue posible crear el Excel de verificación.');
    try {
      $types='<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
      $book='<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
      $rels='<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
      foreach (array_values($sheets) as $i=>$sheet) {
        $id=$i+1;$name=self::xml($sheet['name']);
        $types.='<Override PartName="/xl/worksheets/sheet'.$id.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $book.='<sheet name="'.$name.'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        $rels.='<Relationship Id="rId'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
        $zip->addFromString('xl/worksheets/sheet'.$id.'.xml',self::worksheet($sheet));
      }
      $rels.='<Relationship Id="styles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
      $zip->addFromString('[Content_Types].xml',$types.'</Types>');
      $zip->addFromString('_rels/.rels','<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="workbook" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
      $zip->addFromString('xl/workbook.xml',$book.'</sheets><calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>');
      $zip->addFromString('xl/_rels/workbook.xml.rels',$rels);
      $zip->addFromString('xl/styles.xml',self::styles());
    } finally { $zip->close(); }
  }

  private static function worksheet(array $sheet): string
  {
    $x='<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane xSplit="2" ySplit="5" topLeftCell="C6" activePane="bottomRight" state="frozen"/></sheetView></sheetViews><cols>';
    foreach ($sheet['widths'] as $i=>$width) $x.='<col min="'.($i+1).'" max="'.($i+1).'" width="'.(float)$width.'" customWidth="1"/>';
    $x.='</cols><sheetData>';
    foreach ($sheet['rows'] as $index=>$row) {
      $r=$index+1;$style=$row['style']??'';
      $x.='<row r="'.$r.'" ht="'.($row['height']??($style==='note'?42:32)).'" customHeight="1">';
      foreach ($row['cells'] as $i=>$value) {
        $address=self::column($i+1).$r;$formula=is_array($value)?($value['formula']??null):null;
        $value=is_array($value)?($value['value']??null):$value;
        $numeric=is_int($value)||is_float($value);
        $styleId=match($style){'header','band'=>1,'title'=>2,'subtotal','total'=>$numeric?5:4,'note'=>6,default=>$numeric?3:0};
        if ($value===null && $formula===null) { $x.='<c r="'.$address.'" s="'.$styleId.'"/>';continue; }
        if ($formula!==null) {
          if (!$numeric || !is_finite((float)$value)) throw new \InvalidArgumentException('Fórmula sin resultado numérico de consulta.');
          $x.='<c r="'.$address.'" s="'.$styleId.'"><f>'.self::xml(ltrim($formula,'=')).'</f><v>'.json_encode($value,JSON_PRESERVE_ZERO_FRACTION).'</v></c>';
        } elseif ($numeric) {
          if (!is_finite((float)$value)) throw new \InvalidArgumentException('Valor no finito en el informe.');
          $x.='<c r="'.$address.'" s="'.$styleId.'"><v>'.json_encode($value,JSON_PRESERVE_ZERO_FRACTION).'</v></c>';
        } else $x.='<c r="'.$address.'" s="'.$styleId.'" t="inlineStr"><is><t xml:space="preserve">'.self::xml((string)$value).'</t></is></c>';
      }
      $x.='</row>';
    }
    $x.='</sheetData>';
    if (!empty($sheet['filter'])) $x.='<autoFilter ref="'.self::xml($sheet['filter']).'"/>';
    $merges=[];
    foreach($sheet['rows']as$i=>$row){
      if(in_array($row['style']??'',['title','band','note'],true)&&count($row['cells'])===1)$merges[]='A'.($i+1).':H'.($i+1);
      if(($row['style']??'')==='note'&&count($row['cells'])===2&&$row['cells'][0]==='')$merges[]='B'.($i+1).':H'.($i+1);
    }
    if($merges!==[]){$x.='<mergeCells count="'.count($merges).'">';foreach($merges as$merge)$x.='<mergeCell ref="'.$merge.'"/>';$x.='</mergeCells>';}
    return $x.'<pageMargins left="0.25" right="0.25" top="0.4" bottom="0.4" header="0.2" footer="0.2"/><pageSetup orientation="landscape" paperSize="1" fitToWidth="1" fitToHeight="0"/></worksheet>';
  }

  private static function styles(): string
  {
    return '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00;[Red](#,##0.00);0.00"/></numFmts><fonts count="4"><font><sz val="11"/><name val="Arial"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Arial"/></font><font><b/><sz val="16"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font></fonts><fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF234B70"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE4EDF5"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="7"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf><xf numFmtId="0" fontId="3" fillId="3" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf><xf numFmtId="164" fontId="3" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center" indent="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
  }

  public static function download(string $fileName,array $sheets): void
  {
    $path=tempnam(sys_get_temp_dir(),'matrix_audit_');
    if ($path===false) throw new \RuntimeException('No fue posible preparar la descarga.');
    try {
      self::write($path,$sheets);
      header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
      header('Content-Disposition: attachment; filename="'.(preg_replace('/[^A-Za-z0-9_.-]/','_',$fileName)??'detalle.xlsx').'"');
      header('Content-Length: '.filesize($path));header('Cache-Control: no-store');
      readfile($path);
    } finally { @unlink($path); }
  }
}
