<?php
declare(strict_types=1);
namespace App\Services;

/** Reanuda únicamente lecturas GET de la misma sesión y filtros. */
final class ReportReadSteps
{
    private static string $key='';
    private static string $identity='';
    private static array $saved=[];
    private static float $deadline;
    private static int $step;
    private static bool $json=false;

    public static function active():bool {return self::$key!=='';}

    private static function identity():string
    {
        $auth=$_SESSION['cartera_auth']??[];
        unset($auth['last_seen']);
        return hash('sha256',serialize($auth));
    }

    // Solo resultados completos del informe anual, aislados por usuario, permisos y filtros.
    public static function annualKey(array $filters):string
    {
        return hash('sha256',serialize([self::identity(),$filters]));
    }

    public static function annualRead(string $key,bool $refresh):?array
    {
        $entry=$_SESSION['annual22'][$key]??null;
        if($refresh||!$entry||$entry['until']<=time()){
            unset($_SESSION['annual22'][$key]);
            return null;
        }
        return unserialize(gzuncompress($entry['data']),['allowed_classes'=>false]);
    }

    public static function annualSave(string $key,array $result):void
    {
        if(session_status()!==PHP_SESSION_ACTIVE)return;
        $data=gzcompress(serialize($result),1);
        if(!$data||strlen($data)>3000000)return;
        $recent=array_filter($_SESSION['annual22']??[],static fn($v)=>$v['until']>time());
        $recent[$key]=['until'=>time()+300,'data'=>$data];
        $_SESSION['annual22']=array_slice($recent,-2,null,true);
    }

    public static function begin(int $area,bool $json=false,bool $showProgress=false):void
    {
        self::$json=$json;
        if(session_status()!==PHP_SESSION_ACTIVE||($_SERVER['REQUEST_METHOD']??'')!=='GET')return;
        self::$identity=self::identity();
        self::$key=hash('sha256',serialize([$area,self::$identity,$_GET]));
        $jobs=array_filter($_SESSION['report_steps']??[],static fn($job)=>$job['until']>time());
        $job=$jobs[self::$key]??[];
        unset($jobs[self::$key]);
        $_SESSION['report_steps']=$jobs;
        // Mostrar la primera etapa antes de esperar la consulta anual de Reportes.
        if($showProgress&&!$json&&!$job){
            $_SESSION['report_steps'][self::$key]=['until'=>time()+180,'step'=>0,'data'=>[]];
            $_SESSION['report_steps']=array_slice($_SESSION['report_steps'],-2,null,true);
            session_write_close();
            $step=1;
            require __DIR__.'/../Views/finanzas/partials/report_progress.php';
            exit;
        }
        session_write_close();
        self::$saved=$job['data']??[];
        self::$step=($job['step']??0)+1;
        self::$deadline=microtime(true)+9;
    }

    public static function batch(array $queries,callable $fetch):array
    {
        $key=hash('sha256',serialize($queries));
        if(isset(self::$saved[$key])){
            return unserialize(gzuncompress(self::$saved[$key]),['allowed_classes'=>false]);
        }
        if(self::$saved && microtime(true)>=self::$deadline){
            self::resume();
            if(self::$step>=18 || array_sum(array_map('strlen',self::$saved))>16000000){
                http_response_code(503);
                exit('No se completó la consulta. Selecciona un período más corto.');
            }
            $_SESSION['report_steps'][self::$key]=['until'=>time()+180,'step'=>self::$step,'data'=>self::$saved];
            $_SESSION['report_steps']=array_slice($_SESSION['report_steps'],-2,null,true);
            session_write_close();
            $step=self::$step+1;
            if(self::$json){
                header('Content-Type: application/json; charset=utf-8');
                exit(json_encode(['step'=>$step]));
            }
            require __DIR__.'/../Views/finanzas/partials/report_progress.php';
            exit;
        }
        $data=$fetch();
        self::$saved[$key]=gzcompress(serialize($data),1);
        return $data;
    }

    private static function resume():void
    {
        if(!session_start()||self::$identity!==self::identity()){
            http_response_code(403);
            exit('La sesión cambió. Vuelve a iniciar la consulta.');
        }
        header('Cache-Control: private, no-store');
    }

    public static function finish():void
    {
        if(!self::active())return;
        self::$saved=[];
        self::$key='';
        self::resume();
    }
}
