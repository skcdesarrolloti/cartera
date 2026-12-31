<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/autoload.php';
$today=(new DateTimeImmutable('today',new DateTimeZone('America/Bogota')))->format('Y-m-d');
if($today<'2027-01-01')exit;
$db=\App\Infrastructure\Database::connection();
$area=\App\Services\FinancialAreaScopeService::forcedAreaId((new \App\Repositories\AreaRepository($db))->allReadOnly());
$data=(new \App\Repositories\PromotionBoard($db,$area))->run($today);
echo $data['day'].' · '.count($data['current'])." fichas\n";

$failed=false;
foreach(['arriendo','venta'] as $line){
    try{
        $plan=\App\Services\Campaigns243::run($db,$area,$line,substr($today,0,7),$today);
        echo $line.' · '.count($plan['rows'])." campañas de expansión\n";
    }catch(\Throwable $e){
        $failed=true;
        fwrite(STDERR,"Expansión pendiente $line · ".get_class($e)."\n");
    }
}
if($failed)exit(1);
