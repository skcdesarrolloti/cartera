<?php
use App\Repositories\MonthlyCommitments as Pair;
use App\Services\AdvisorMonthlyPdf as Pdf;
require __DIR__.'/../app/Repositories/MonthlyCommitments.php';
require __DIR__.'/../app/Services/AdvisorMonthlyPdf.php';
function checkPair($ok){if(!$ok)throw new RuntimeException('Control de compromisos');}
$plan=['consultor'=>['action'=>'Acordar 3 visitas','date'=>'2027-01-11'],'empresa'=>['owner'=>'Analista','date'=>'2027-01-08','action'=>'Verificar 4 perfiles']];
$current=Pair::build('2026-12','Consultor de prueba',[],$plan,false);
foreach([[],['empresa'=>['owner'=>'Prueba','date'=>'2026-12-31','action'=>'Prueba']]+$plan] as $bad){
    try{Pair::build('2026-12','Prueba',[],$bad,false);checkPair(false);}catch(DomainException){}
}
$outcome=['empresa'=>['state'=>'done','result'=>'Se verificaron 4 perfiles'],'consultor'=>['state'=>'progress','result'=>'Dos visitas realizadas']];
$review=Pair::build('2026-12','Consultor de prueba',$current,$outcome,true);
checkPair($review['items']['empresa']['date']==='2027-01-08');
try{Pair::build('2026-12','Prueba',$review,$plan,false);checkPair(false);}catch(DomainException){}
$lines=Pair::lines($current,$review);
checkPair(count($lines)===4&&str_contains(implode(' ',$lines),'Cumplido'));
if(isset($argv[1])){
    $db=new mysqli('127.0.0.1','root','','',34782);
    $db->query('CREATE DATABASE prueba_acuerdos');
    $db->select_db('prueba_acuerdos');
    foreach(['arriendo','venta'] as $line){
        $repo=new Pair($db,1,$line,10);
        checkPair(!$repo->read('2026-12')['version']);
        $repo->save('2026-12',0,20,$current);
        checkPair($repo->read('2026-12')['items']===$current['items']);
        $repo->save('2026-12',1,20,$review);
        checkPair($repo->read('2026-12')['version']===2);
        checkPair(!(new Pair($db,1,$line,11))->read('2026-12')['version']);
        checkPair(!(new Pair($db,2,$line,10))->read('2026-12')['version']);
        try{$repo->save('2026-12',1,20,$current);checkPair(false);}catch(mysqli_sql_exception){}
    }
    file_put_contents($argv[1],Pdf::encode([Pdf::supportPage($lines,'Prueba · Enero 2027','Consultor de prueba','Compromisos y seguimiento')]));
}
echo "OK compromisos y seguimiento interanual\n";
