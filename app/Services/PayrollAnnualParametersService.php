<?php
declare(strict_types=1);
namespace App\Services;

final class PayrollAnnualParametersService
{
    public static function reference(array $previousSnapshots):?array
    {
        $s=$previousSnapshots[12]??null;
        if(!$s)return null;
        $p=MonthlyPayrollService::annualParameters($s['plan']['parameters']);
        if(($p['minimum']??0)<=0||($p['transport']??null)===null)return null;
        return ['version'=>(int)$s['id'],'previous_minimum'=>(float)$p['minimum'],'previous_transport'=>(float)$p['transport']];
    }

    public static function formValues(array $plan,int $year,?array $reference):array
    {
        $p=$plan['parameters'];
        if(($p['increase_mode']??'direct')==='increase'&&($year===2027||($reference!==null&&(float)($p['previous_minimum']??0)===$reference['previous_minimum']&&(float)($p['previous_transport']??-1)===$reference['previous_transport'])))return $p;
        if($year===2027)return ['previous_minimum'=>1750905.,'ipc_pct'=>10.1,'previous_transport'=>249095.,'transport_increase_pct'=>(294254/249095-1)*100];
        return ['previous_minimum'=>$reference['previous_minimum']??null,'previous_transport'=>$reference['previous_transport']??null,'ipc_pct'=>null,'transport_increase_pct'=>null];
    }

    public static function prepare(array $snapshots,int $year,array $catalog,array $input):array
    {
        $targets=[];
        foreach(range(1,12) as $m){
            if(!isset($snapshots[$m]))throw new \InvalidArgumentException('Falta nómina guardada del mes '.$m.'.');
            $p=MonthlyPayrollService::forBudget($snapshots[$m]['plan'],$catalog,$year);
            $oldMinimum=$p['parameters']['minimum'];
            $p['parameters']=array_replace($p['parameters'],array_intersect_key($input,array_flip(['previous_minimum','ipc_pct','previous_transport','transport_increase_pct'])));
            $p['parameters']['increase_mode']='increase';
            if(($input['interest_account']??'')!==''){
                $code=(string)$input['interest_account'];
                if(!in_array($code,['51053301','51053305'],true)||!isset($catalog[$code]))throw new \InvalidArgumentException('Selecciona una cuenta existente de intereses de cesantías.');
                $p['accounts']['intereses']=$code;
            }
            foreach($p['people'] as &$person){
                if(($input['replace_individual_ten']??'')==='1'&&($person['salary_mode']??'directo')==='incremento'&&($person['increase_pct']??null)!==null&&abs((float)$person['increase_pct']-10.)<.000001)$person['increase_pct']=$p['parameters']['ipc_pct'];
                if(($input['apply_arl_review']??'')==='1'){
                    $role=mb_strtolower($person['role']);
                    $type=preg_match('/consultor|asesor/u',$role)?'consultants':(preg_match('/auxiliar.*mantenim/u',$role)?'maintenance':null);
                    if($type!==null){
                        $rate=$input[$type.'_arl']??null;
                        if(!is_numeric($rate)||!is_finite((float)$rate)||!in_array((float)$rate,[.522,1.044,2.436,4.35,6.96],true))throw new \InvalidArgumentException('Tarifa ARL de revisión inválida.');
                        $person['arl']=(float)$rate;
                        $note=$type==='consultants'?'ARL presupuestal: consultoría, promoción y comercialización inmobiliaria (referencia Decreto 768/2022, 6820-01, clase I, tarifa inicial 0,522 %).':'ARL presupuestal: auxiliar de mantenimiento, escenario conservador de reparaciones locativas y acabados (referencias Decreto 768/2022, 4330 (acabados, pintura, puertas y ventanas), clase V, tarifa inicial 6,960 %).';
                        $note.=' Tarifa aplicada '.(float)$rate.' %. Hipótesis por naturaleza del cargo; validar funciones, centro de trabajo y clasificación con SST/ARL antes de liquidar. No es certificación de afiliación.';
                        if(!str_contains($person['notes'],$note))$person['notes']=trim($person['notes'].' '.$note);
                    }
                }
            }unset($person);
            // Positions explicitly budgeted at the minimum must follow the same minimum as the rest.
            foreach($p['people'] as &$person)if(($person['salary_mode']??'directo')==='directo'&&$oldMinimum!==null&&$person['salary']!==null&&abs($person['salary']-$oldMinimum)<.011){
                $person['salary_mode']='incremento';$person['base_salary']=$p['parameters']['previous_minimum'];$person['increase_pct']=$p['parameters']['ipc_pct'];
            }unset($person);
            $note='Parámetros anuales '.$year.': mínimo y auxilio con incrementos independientes, redondeados al peso. Acuerdo anunciado el 15/12/2026: mínimo 1.927.746 y auxilio 294.254 para 2027. Auxilio: tasa exacta equivalente 18,12922780385 % (18,13 % divulgado redondeado). Pendiente incorporar decreto. Fuente: https://caracol.com.co/2026/12/15/salario-minimo-en-colombia-para-2027-sera-de-1927746-y-auxilio-de-transporte-294254/';
            if($year===2027&&!str_contains($p['parameters']['source'],$note))$p['parameters']['source']=trim($p['parameters']['source'].' '.$note);
            $p=MonthlyPayrollService::validate($p,$catalog);
            $targets[$m]=['expected'=>(int)$snapshots[$m]['id'],'plan'=>$p];
        }
        return $targets;
    }
}
