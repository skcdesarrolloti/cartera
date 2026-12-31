<?php
require dirname(__DIR__).'/app/autoload.php';
use App\Services\{Goals18,GoalEditor18,Programs16};
use App\Repositories\PromotionBoard;
// In-memory storage for the existing repository. Never connect to the production database.
if(extension_loaded('mysqli')){
    $ext=ini_get('extension_dir');
    $cmd=[PHP_BINARY,'-n','-d','extension_dir='.$ext,'-d','extension=mbstring',__FILE__];
    exit(proc_close(proc_open($cmd,[STDIN,STDOUT,STDERR],$pipes)));
}
if(!class_exists('mysqli')){
    class mysqli {}
    class mysqli_stmt {}
    class mysqli_result {}
    define('MYSQLI_STORE_RESULT',0);
}
class GoalTestDb extends mysqli {
    public string $payload='{}';
    function __construct(){}
    function query(string $query,int $result_mode=MYSQLI_STORE_RESULT):mysqli_result|bool{return true;}
    function begin_transaction(int $flags=0,?string $name=null):bool{return true;}
    function commit(int $flags=0,?string $name=null):bool{return true;}
    function rollback(int $flags=0,?string $name=null):bool{return true;}
    function prepare(string $query):mysqli_stmt|false{
        return new class($this,$query) extends mysqli_stmt {
            public int $field_count;
            function __construct(private GoalTestDb $test,private string $sql){$this->field_count=str_starts_with($sql,'SELECT')?1:0;}
            function execute(?array $params=null):bool{
                if(str_starts_with($this->sql,'UPDATE'))$this->test->payload=$params[0];
                return true;
            }
            function get_result():mysqli_result|false{
                return new class($this->test->payload) extends mysqli_result {
                    function __construct(private string $json){}
                    function fetch_row():array|null|false{return [$this->json];}
                };
            }
        };
    }
}
$db=new GoalTestDb;
$repo=new PromotionBoard($db,1);
foreach(['arriendo','venta'] as $line){
    $rows=Goals18::catalog([],2027,$line,1,true);
    $sets=GoalEditor18::groups([],2027,$line,1,$rows);
    foreach($sets as $set=>$values){
        if($set==='program.social')continue;
        $i=array_key_first($values['items']);
        $input=['set'=>$set,'items'=>[$i=>(string)($rows[$i][3]??1)],'version'=>'0'];
        try{GoalEditor18::save($repo,2027,$line,1,1,$input);}
        catch(Throwable $e){echo "$set $line\n";throw $e;}
        try{GoalEditor18::save($repo,2027,$line,1,1,$input);throw new RuntimeException('Stale update');}
        catch(DomainException){}
    }
}
foreach(['arriendo'=>[100,30,60,7],'venta'=>[100,40,60,1]] as $line=>$expected){
    $rows=Goals18::catalog($repo->read(),2027,$line,1,true);
    $pilot=array_values(array_filter($rows,static fn($row)=>$row[7]==='recovery234'));
    if(array_column($pilot,3)!=$expected||array_column($pilot,6)!==['Guardada','Propuesta','Propuesta','Propuesta'])throw new RuntimeException('Metas del primer ciclo');
    $sets=GoalEditor18::groups($repo->read(),2027,$line,1,$rows);
    $index=array_keys($sets['lead243']['items']);
    $update=['set'=>'lead243','version'=>'1','items'=>[$index[0]=>'35']];
    try{GoalEditor18::save($repo,2027,$line,1,1,$update);throw new RuntimeException('Pesos > 100');}
    catch(InvalidArgumentException){}
    $update['items'][$index[1]]='20';
    GoalEditor18::save($repo,2027,$line,1,1,$update);
    if($repo->read()['lead243'][2027][$line]['values']['profit']!=20)throw new RuntimeException();
    $ids=array_keys(GoalEditor18::groups($repo->read(),2027,$line,1,$rows)['recovery234']['items']);
    foreach([1=>'101',3=>'1.5'] as $k=>$invalid){
        try{GoalEditor18::save($repo,2027,$line,1,1,['set'=>'recovery234','version'=>'1','items'=>[$ids[$k]=>$invalid]]);throw new RuntimeException('Meta fuera de rango');}
        catch(InvalidArgumentException){}
    }
}
$data=$repo->read();
if(isset($data['goals313'][2027]['venta']['values']['ready']))throw new RuntimeException('Escala perdida');
if(Programs16::report($data,2027,'venta')['monthly'][12]['ready']!==80)throw new RuntimeException();
echo "OK ".count($data['history18'])." cambios en memoria\n";
