<?php
declare(strict_types=1);
require __DIR__.'/../app/autoload.php';
use App\Services\InvestmentDocumentService as D;
$n=0;$check=static function($v,$s)use(&$n){if(!$v)throw new RuntimeException($s);$n++;};
$path=tempnam(sys_get_temp_dir(),'test_word_');$z=new ZipArchive();$z->open($path,ZipArchive::OVERWRITE);$z->addFromString('[Content_Types].xml','<Types><Override ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml" /></Types>');$z->addFromString('word/document.xml','<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Capital: 1.000.000</w:t></w:r></w:p><w:p><w:r><w:t>Tasa EA: 10,5 %</w:t></w:r></w:p></w:body></w:document>');$z->close();$bytes=file_get_contents($path);unlink($path);
$check(D::validate($bytes,'titulo.docx')==='docx','Accepts actual DOCX package');$r=D::extract($bytes,'titulo.docx');$check($r['fields']['capital']===1000000.,'Reads labeled capital from Word');$check($r['fields']['rate_pct']===10.5&&$r['fields']['rate_unit']==='ea','Reads rate and unit from Word');
$check(D::mime('titulo.docx')==='application/vnd.openxmlformats-officedocument.wordprocessingml.document','Download keeps Word MIME');
foreach([['not a zip','titulo.docx'],[$bytes,'titulo.exe'],[str_repeat('x',2*1024*1024+1),'grande.docx']]as[$b,$name]){try{D::validate($b,$name);throw new RuntimeException('Invalid file accepted');}catch(InvalidArgumentException){$n++;}}
$actual='C:/Users/skcge/Downloads/SOLUCIONES COMERCIALES Y CONSTRUCTIVAS S - laura juliana mahecha (1) BAN 100.docx';
if(is_file($actual)){$r=D::extract(file_get_contents($actual),basename($actual));$check($r['fields']['entity']==='BANCIEN S.A.','Recognizes actual issuer');$check($r['fields']['capital']===8700000.,'Actual nominal amount');$check($r['fields']['reference']==='541200','Actual certificate reference');$check($r['fields']['start']==='2026-04-27'&&$r['fields']['maturity']==='2027-04-27','Actual issue and maturity dates');$check($r['fields']['rate_pct']===12.7&&$r['fields']['rate_unit']==='ea','Repeated equal EA rate is unambiguous');$check($r['fields']['frequency']==='maturity','AV maps to reviewable maturity payment');$check(!isset($r['fields']['day_basis'])&&str_contains(implode(' ',$r['warnings']),'360/360'),'Does not confuse actual/360 with contract convention');}
echo "$n document checks passed\n";
