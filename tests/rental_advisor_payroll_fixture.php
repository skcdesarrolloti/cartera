<?php
declare(strict_types=1);
require __DIR__.'/business_advisor_fixture.php';
// La inclusión anterior verifica servidor, puerto y base aislada antes de cualquier escritura.
$code='51051806';$name='SOBRESUELDOS · PRUEBA';$s=$db->prepare('INSERT INTO cuentas_catalogo(area_id,cuenta_aux,nombre,activo) SELECT 1,?,?,1 WHERE NOT EXISTS(SELECT 1 FROM cuentas_catalogo WHERE area_id=1 AND cuenta_aux=? AND activo=1)');$s->bind_param('sss',$code,$name,$code);$s->execute();
$cat=(new App\Repositories\FinancialProjectionRepository($db))->catalog(1);$pay=App\Services\MonthlyPayrollService::defaults(2097,$cat);$pay['parameters']['minimum']=2000000;$pay['parameters']['transport']=0.;$pay['accounts']['extras']=$code;
foreach(['p1','p2']as$id)$pay['people'][]=['id'=>$id,'name'=>'Asesor de prueba '.$id,'role'=>'Asesor','salary'=>3000000,'days'=>30,'commission_amount'=>0,'extras'=>100000,'exemption'=>'no','transport_mode'=>'no','arl'=>.522,'solidarity_override'=>0];
$pay=App\Services\MonthlyPayrollService::validate($pay,$cat);$payRepo=new App\Repositories\MonthlyPayrollRepository($db);$old=$payRepo->latestByYear(1,2097);for($m=1;$m<=12;$m++)$payRepo->append(1,2097,$m,$pay,'Nómina sintética para prueba de arriendos',(int)($old[$m]['id']??0));
echo "Nóminas sintéticas para arriendos listas.\n";
