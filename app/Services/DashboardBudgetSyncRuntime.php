<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DashboardBudgetSyncRepository;
final class DashboardBudgetSyncRuntime
{
    private static bool $scheduled=false;
    /** Schedule only after an approved append; a failed export never rolls back the approved budget. */
    public static function schedule(\mysqli $db,int $area,int $year):void
    {
        if(PHP_SAPI==='cli'||$year!==2027||self::$scheduled)return;
        try{if(!(new DashboardBudgetSyncRepository($db))->config($area,$year)['auto'])return;}catch(\Throwable){return;}
        self::$scheduled=true;
        register_shutdown_function(static function()use($db,$area,$year):void{
            try{
                if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
                $background=function_exists('fastcgi_finish_request')||function_exists('litespeed_finish_request');
                if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();
                ignore_user_abort(true);if($background)@set_time_limit(120);
                $service=new DashboardBudgetSyncService($db);$manifest=DashboardBudgetSyncService::manifest($service->plan($area,$year)['groups'],'todos');$id=$service->start($area,$year,'todos',$manifest['source_hash']);
                // On hosts without a response-finishing API, leave a durable queue for the update button.
                if(!$background)return;
                $deadline=microtime(true)+85;
                do{$run=$service->step($area,$year,$id,2);}while(in_array($run['estado'],['pending','running'],true)&&microtime(true)<$deadline);
            }catch(\Throwable $e){error_log('Dashboard budget synchronization pending; review its authenticated history.');}
        });
    }
}
