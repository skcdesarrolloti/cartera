<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/autoload.php';
foreach([405=>true,404=>false,302=>false,500=>false,200=>false] as $code=>$expected){
    if(\App\Services\BusinessMirrorBridgeService::available(static fn()=>$code)!==$expected)throw new RuntimeException('Detección incorrecta del conector: '.$code);
}
echo "OK: 5 comprobaciones de disponibilidad sin sesiones ni datos de contratos.\n";
