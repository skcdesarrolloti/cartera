<?php
declare(strict_types=1);
namespace App\Services;

/** Cambia una condición individual en los doce snapshots con control de versiones en el repositorio. */
final class PayrollPensionStatusService
{
    public static function prepare(array $snapshots,int $year,array $catalog,?array $uniform,?array $sales,?array $rental,string $id,string $support):array
    {
        $support=trim($support);
        if($id===''||mb_strlen($support)<15||mb_strlen($support)>500)throw new \InvalidArgumentException('Selecciona funcionario y documenta la confirmación de pensión de vejez/jubilación.');
        $targets=[];
        foreach(range(1,12) as $m){
            if(!isset($snapshots[$m]))throw new \InvalidArgumentException('Falta nómina guardada del mes '.$m.'.');
            $p=MonthlyPayrollService::validate(MonthlyPayrollService::forBudget($snapshots[$m]['plan'],$catalog,$year),$catalog);
            $before=MonthlyPayrollService::calculate($p,$year,$m,$catalog,$uniform,$sales,$rental);
            $found=false;
            foreach($p['people'] as &$person)if($person['id']===$id){
                $found=true;
                $person['pension_status']='retired_old_age';
                // Supersede our earlier provisional note, preserving other analyst observations.
                $person['notes']=trim((string)preg_replace('/Descuentos 2027: .*?Confirmar soporte pensional antes de liquidar\./u','',$person['notes']));
                $note='Condición vigente: pensionado de vejez/jubilación. Sin aportes a pensión del trabajador ni empresa ni solidaridad sobre el salario; salud conserva su cálculo. Soporte: '.$support;
                if(!str_contains($person['notes'],$note))$person['notes']=trim($person['notes'].' '.$note);
            }unset($person);
            if(!$found)throw new \InvalidArgumentException('El funcionario no existe en el mes '.$m.'. No se guardó ningún mes.');
            $p=MonthlyPayrollService::validate($p,$catalog);
            $after=MonthlyPayrollService::calculate($p,$year,$m,$catalog,$uniform,$sales,$rental);
            $old=array_column($before['lines'],null,'id');
            foreach($after['lines'] as $line){
                foreach($line['components'] as $k=>$amount){
                    $permitted=$line['id']===$id&&in_array($k,['pension_empresa','pension_trabajador','solidaridad'],true);
                    if($permitted&&$amount!==0.)throw new \LogicException('No se aplicó la exención pensional.');
                    if(!$permitted&&$amount!==$old[$line['id']]['components'][$k])throw new \LogicException('El cambio alteraría otro concepto o funcionario. No se guardó.');
                }
            }
            $targets[$m]=['expected'=>(int)$snapshots[$m]['id'],'plan'=>$p];
        }
        return $targets;
    }
}
