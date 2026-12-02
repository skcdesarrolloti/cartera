<?php
declare(strict_types=1);
namespace App\Services;

/** Borrador de consulta: no sustituye la validación de perímetro ni guarda asignaciones. */
final class GriEconomicService
{
    private const LABELS = [
        'income'=>'Ingresos candidatos de la operación propia',
        'employees'=>'Personal: salarios y prestaciones identificados',
        'operation'=>'Proveedores y operación identificados',
        'sale_cost'=>'Costo de venta pendiente de clasificación',
        'government'=>'Tributos identificados',
        'interest'=>'Intereses identificados',
        'community'=>'Aportes comunitarios identificados',
        'noncash'=>'Depreciación y ajustes separados de la distribución',
    ];

    private function category(string $code): string
    {
        if ($code[0] === '4') return 'income';
        if (str_starts_with($code, '5160') || $code === '53152005') return 'noncash';
        if (str_starts_with($code, '539525')) return 'community';
        if (str_starts_with($code, '5115') || $code === '53050510') return 'government';
        if ($code === '53052005') return 'interest';
        if (str_starts_with($code, '5105') && !in_array($code, ['51052105','51055105','51056305'], true)) return 'employees';
        if ($code === '61300505') return 'sale_cost';
        return 'operation';
    }

    public function build(array $data, string $profile): array
    {
        $profile = $profile === 'gerencial' ? 'gerencial' : 'niif';
        $month = max(1, min(12, (int)$data['month']));
        $groups = [];
        foreach (self::LABELS as $key=>$label) $groups[$key] = ['label'=>$label,'amount'=>null,'accounts'=>[]];
        $coverage = []; $accounts = [];
        for ($m=1; $m <= $month; $m++) {
            $count=0; $nonzero=0;
            foreach ($data['profiles'][$profile][$m] ?? [] as $code=>$source) {
                $code=(string)$code;
                if (!preg_match('/^[4567]/', $code) || !isset($source['value'])) continue;
                $value=(float)$source['value']; $count++; if (abs($value)>.000001) $nonzero++;
                $accounts[$code] ??= ['code'=>$code,'name'=>$source['name']??('Cuenta '.$code),'amount'=>0.0,'months'=>[]];
                $accounts[$code]['amount'] += $value;
                $accounts[$code]['months'][$m] = $value;
            }
            $coverage[$m] = $count === 0 ? 'Sin registros PYG' : ($nonzero === 0 ? 'Solo ceros: confirmar carga' : 'Con registros; integridad por validar');
        }
        ksort($accounts, SORT_STRING);
        foreach ($accounts as $code=>$account) {
            $key=$this->category((string)$code);
            $account['amount']=round($account['amount'],2);
            $groups[$key]['accounts'][]=$account;
            $groups[$key]['amount']=round(($groups[$key]['amount']??0)+$account['amount'],2);
        }
        $income=$groups['income']['amount'];
        $identified=null;
        foreach (['employees','operation','government','interest','community'] as $key) {
            if ($groups[$key]['amount']!==null) $identified=($identified??0)+$groups[$key]['amount'];
        }
        // El costo de la edificación se presenta aparte: no se da por comprobada una distribución externa.
        $preliminary=$income!==null&&$identified!==null?round($income-$identified,2):null;
        $sale=$groups['sale_cost']['amount'];
        $withSale=$preliminary!==null&&$sale!==null?round($preliminary-$sale,2):null;
        $expense=null;
        foreach ($groups as $key=>$group) if ($key!=='income' && $group['amount']!==null) $expense=($expense??0)+$group['amount'];
        return ['profile'=>$profile,'groups'=>$groups,'coverage'=>$coverage,'income'=>$income,
            'distributed_identified'=>$identified,'retained_before_pending'=>$preliminary,
            'retained_if_sale_cost_distributed'=>$withSale,
            'pyg_arithmetic'=>$income!==null&&$expense!==null?round($income-$expense,2):null,
            'consulted_at'=>$data['consulted_at']??'', 'year'=>(int)$data['year'],'month'=>$month];
    }
}
