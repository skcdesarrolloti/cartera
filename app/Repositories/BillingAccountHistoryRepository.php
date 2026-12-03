<?php
declare(strict_types=1);
namespace App\Repositories;

final class BillingAccountHistoryRepository
{
    public function __construct(private \mysqli $db){}
    public function read(int $area,int $baseYear,string $profile):array
    {
        $out=(new IndicatorPeriodSourceRepository($this->db))->read($area,$baseYear-3,$baseYear,$profile,true);
        // Reemplazos confirmados identifican el corte real del año en curso.
        if($this->columns('finanzas_balance_cargas_historial')){
            $s=$this->db->prepare('SELECT MAX(mes) corte FROM finanzas_balance_cargas_historial WHERE area_id=? AND anio=?');$s->bind_param('ii',$area,$baseYear);$s->execute();$cut=(int)($s->get_result()->fetch_assoc()['corte']??0);$s->close();
            if($cut>0&&$cut<12)for($m=$cut+1;$m<=12;$m++)if(($out[$baseYear][$m]['13802001']['value']??null)===0.)unset($out[$baseYear][$m]['13802001']);
        }
        // Los archivos anuales son cierres, no contienen doce movimientos mensuales.
        $columns=$this->columns('finanzas_balance_detalle');
        if(!$columns)return $out;
        $legacy=count(array_intersect(['hoja','fila_excel','concepto','fuente_archivo'],$columns))===4;
        $sql=$legacy?"SELECT b.periodo_anio,b.valor FROM finanzas_balance_detalle b JOIN (SELECT periodo_anio,MAX(id) id FROM finanzas_balance_detalle WHERE periodo_anio BETWEEN ? AND ? AND cuenta_codigo='13802001' GROUP BY periodo_anio) latest ON latest.id=b.id":"SELECT periodo_anio,SUM(valor) valor FROM finanzas_balance_detalle WHERE periodo_anio BETWEEN ? AND ? AND cuenta_codigo='13802001' GROUP BY periodo_anio";
        $from=$baseYear-3;$to=$baseYear-1;$s=$this->db->prepare($sql);$s->bind_param('ii',$from,$to);$s->execute();
        foreach($s->get_result()->fetch_all(MYSQLI_ASSOC)as$row){$year=(int)$row['periodo_anio'];if(!isset($out[$year][12]['13802001']))$out[$year][12]['13802001']=['value'=>(float)$row['valor'],'source_note'=>'Cierre anual del balance histórico, asignado exclusivamente a diciembre; no contiene detalle mensual.'];}$s->close();return $out;
    }
    private function columns(string $table):array
    {
        $s=$this->db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$s->bind_param('s',$table);$s->execute();$out=array_column($s->get_result()->fetch_all(MYSQLI_ASSOC),'COLUMN_NAME');$s->close();return $out;
    }
}
