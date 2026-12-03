<?php
declare(strict_types=1);
namespace App\Services;

final class BudgetAccountNavigation
{
    public static function next(array $matrix,?string $category,string $current,array $payrollCodes): ?string
    {
        $rows=[];foreach($matrix['groups']as$key=>$group)if($category===null||$category===$key)foreach($group['rows']as$row)if(!$row['parent'])$rows[]=$row;
        $index=array_search($current,array_column($rows,'code'),true);$index=$index===false?-1:$index;
        $ordered=array_merge(array_slice($rows,$index+1),array_slice($rows,0,$index));
        foreach(['sin_fuente','parcial']as$status)foreach($ordered as$row)if($row['code']!==$current&&!isset($payrollCodes[$row['code']])&&($row['total']['status']??'')===$status)return (string)$row['code'];
        return null;
    }
}
