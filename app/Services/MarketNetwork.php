<?php
declare(strict_types=1);
namespace App\Services;

final class MarketNetwork
{
    // Solo categorías agregadas. No reenviar recientes, fichas ni funcionarios.
    private static function buckets(array $rows,string $field):array
    {
        $out=[];
        foreach($rows as $r){
            if(!is_array($r))continue;
            $name=$r[$field]??$r['categoria']??$r['nombre']??$r['label']??null;
            $count=$r['total']??$r['cantidad']??$r['n']??$r['afiliados']??null;
            if(!is_scalar($name)||!is_numeric($count)||$count<0)continue;
            $out[]=[trim((string)$name)?:'Sin dato',(int)$count];
        }
        usort($out,static fn($a,$b)=>$b[1]<=>$a[1]);
        return $out;
    }

    public static function summary(string $key,array $d):array
    {
        $s=$d['data']??$d;
        if($key==='club'){
            if(!isset($s['por_barrio']))return [];
            return ['barrios'=>self::buckets($s['por_barrio'],'barrio'),
                    'estados'=>self::buckets($s['por_activo']??[],'activo')];
        }
        $n=$s['total_llamadas']??null;
        if(!is_numeric($n)||$n<0)return [];
        $topics=array_unique(array_column($s['por_motivo']??[],'categoria'));
        if(($n>0||$topics)&&array_map('mb_strtolower',array_values($topics))!==[mb_strtolower($key)])return [];
        return ['n'=>(int)$n,'tickets'=>is_numeric($s['tickets_creados']??null)?(int)$s['tickets_creados']:null,
            'medios'=>self::buckets($s['por_medio']??[],'medio'),
            'tipos'=>self::buckets($s['por_tipo_inmueble']??[],'tipo_inmueble')];
    }
}
