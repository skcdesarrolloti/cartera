<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Services\ResultadoYearReplacementService;
use RuntimeException;
use mysqli;

final class ResultadoYearImportRepository
{
  public function __construct(private mysqli $db) {}

  public function rows(int $areaId, int $year, bool $lock=false): array
  {
    $stmt=$this->db->prepare("SELECT m.*,c.cuenta_aux,c.nombre,c.activo,c.area_id FROM cuentas_proyeccion_mensual m
      JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE c.area_id=? AND m.anio=?
      AND LEFT(c.cuenta_aux,1) IN ('4','5','6','7') ORDER BY c.cuenta_aux,m.mes,m.id".($lock?' FOR UPDATE':''));
    if (!$stmt) throw new RuntimeException('No se pudieron consultar los resultados existentes.');
    $stmt->bind_param('ii',$areaId,$year);
    if (!$stmt->execute()) throw new RuntimeException('No se pudieron consultar los resultados existentes.');
    $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();return $rows;
  }

  public static function fingerprint(array $rows): string
  {
    return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION));
  }

  public function replace(array $parsed,int $areaId,int $year,string $expectedHash,string $token,string $fileName,array $source=[]): array
  {
    if ($areaId<=0 || $year<2000 || $year>2100 || !preg_match('/^[a-f0-9]{64}$/',$token)) throw new RuntimeException('Confirmacion de PYG no valida.');
    // Estas tablas solo se preparan al confirmar, nunca durante la validacion.
    if (!$this->db->query("CREATE TABLE IF NOT EXISTS finanzas_resultado_cargas_historial (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,request_key CHAR(64) NOT NULL UNIQUE,
      area_id INT NOT NULL,anio SMALLINT NOT NULL,archivo VARCHAR(190) NOT NULL,
      antes_json LONGTEXT NOT NULL,despues_json LONGTEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) throw new RuntimeException('No se pudo preparar el respaldo de PYG.');
    if (!$this->db->query("CREATE TABLE IF NOT EXISTS finanzas_resultado_ausencias (
      catalogo_id INT UNSIGNED NOT NULL,anio SMALLINT NOT NULL,mes TINYINT NOT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(catalogo_id,anio,mes)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) throw new RuntimeException('No se pudo preparar el control de meses sin resultado.');
    $engines=$this->db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
      AND TABLE_NAME IN ('cuentas_catalogo','cuentas_proyeccion_mensual','finanzas_resultado_cargas_historial','finanzas_resultado_ausencias')");
    if (!$engines || $engines->num_rows!==4) throw new RuntimeException('No se pudo comprobar el soporte transaccional.');
    foreach ($engines->fetch_all(MYSQLI_ASSOC) as $table) if (strtoupper($table['ENGINE'])!=='INNODB') throw new RuntimeException('La carga requiere tablas transaccionales.');
    if (!$this->db->begin_transaction()) throw new RuntimeException('No se pudo iniciar el reemplazo.');
    try {
      $before=$this->rows($areaId,$year,true);
      if (!hash_equals($expectedHash,self::fingerprint($before))) throw new RuntimeException('Los resultados cambiaron desde la validacion. Vuelve a validar.');
      $plan=(new ResultadoYearReplacementService())->prepare($parsed,$areaId,$year);$plan['source']=$source;
      $previousAbsences=$this->db->query("SELECT a.* FROM finanzas_resultado_ausencias a JOIN cuentas_catalogo c ON c.id=a.catalogo_id WHERE c.area_id=$areaId AND a.anio=$year AND LEFT(c.cuenta_aux,1) IN ('4','5','6','7') ORDER BY a.catalogo_id,a.mes");
      if (!$previousAbsences) throw new RuntimeException('No se pudo respaldar el estado de meses ausentes.');
      $beforeJson=json_encode(['rows'=>$before,'absent_results'=>$previousAbsences->fetch_all(MYSQLI_ASSOC)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
      $afterJson=json_encode($plan,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
      $stmt=$this->db->prepare('INSERT INTO finanzas_resultado_cargas_historial(request_key,area_id,anio,archivo,antes_json,despues_json) VALUES(?,?,?,?,?,?)');
      $stmt->bind_param('siisss',$token,$areaId,$year,$fileName,$beforeJson,$afterJson);
      if (!$stmt->execute()) throw new RuntimeException('No se pudo respaldar la carga o esta confirmacion ya fue aplicada.');
      $loadId=(int)$stmt->insert_id;$stmt->close();
      $scope="c.area_id=$areaId AND m.anio=$year AND LEFT(c.cuenta_aux,1) IN ('4','5','6','7')";
      if (!$this->db->query("DELETE a FROM finanzas_resultado_ausencias a JOIN cuentas_catalogo c ON c.id=a.catalogo_id WHERE c.area_id=$areaId AND a.anio=$year AND LEFT(c.cuenta_aux,1) IN ('4','5','6','7')")) throw new RuntimeException('No se pudo preparar el control de ausencias.');
      if (!$this->db->query("DELETE m FROM cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id WHERE $scope AND m.presupuesto=0")) throw new RuntimeException('No se pudieron retirar los resultados anteriores.');
      // Mantener presupuestos; un resultado ausente se marca por separado, sin fingir un cero cargado.
      if (!$this->db->query("UPDATE cuentas_proyeccion_mensual m JOIN cuentas_catalogo c ON c.id=m.catalogo_id SET m.resultado=0 WHERE $scope")) throw new RuntimeException('No se pudieron reemplazar los resultados anteriores.');
      $catalog=$this->db->prepare("INSERT INTO cuentas_catalogo(area_id,cuenta_mayor,cuenta_aux,nombre,orden_vis,activo) VALUES(?,?,?,?,0,1) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
      $active=$this->db->prepare('SELECT activo FROM cuentas_catalogo WHERE id=?');
      $insert=$this->db->prepare("INSERT INTO cuentas_proyeccion_mensual(catalogo_id,anio,mes,presupuesto,resultado,observaciones) VALUES(?,?,?,0,?,?) ON DUPLICATE KEY UPDATE resultado=VALUES(resultado),observaciones=VALUES(observaciones)");
      $obs='Reemplazo anual PYG. Respaldo #'.$loadId;
      foreach ($plan['values'] as $rawCode=>$months) {
        $code=(string)$rawCode;$major=substr($code,0,4);$name=(string)($plan['names'][$code]??'Cuenta '.$code);
        $catalog->bind_param('isss',$areaId,$major,$code,$name);if (!$catalog->execute()) throw new RuntimeException('No se pudo resolver la cuenta '.$code);
        $catalogId=(int)$catalog->insert_id;$active->bind_param('i',$catalogId);
        if (!$active->execute() || (int)($active->get_result()->fetch_assoc()['activo']??0)!==1) throw new RuntimeException('Cuenta inactiva: '.$code.'. No se reactivo.');
        foreach ($months as $month=>$value) {
          $insert->bind_param('iiids',$catalogId,$year,$month,$value,$obs);
          if (!$insert->execute()) throw new RuntimeException('No se pudo guardar '.$code.'.');
        }
      }
      $catalog->close();$active->close();$insert->close();
      $after=$this->rows($areaId,$year);$written=0;$budgets=[];
      foreach ($before as $row) if ((float)$row['presupuesto']!=0) $budgets[$row['catalogo_id'].'|'.$row['mes']]=$row['presupuesto'];
      $absence=$this->db->prepare('INSERT INTO finanzas_resultado_ausencias(catalogo_id,anio,mes) VALUES(?,?,?)');
      foreach ($after as $row) {
        $code=(string)$row['cuenta_aux'];$month=(int)$row['mes'];$id=(int)$row['catalogo_id'];$key=$id.'|'.$month;
        if (isset($budgets[$key]) && $budgets[$key]!==$row['presupuesto']) throw new RuntimeException('El presupuesto cambio; se revierte la carga.');
        unset($budgets[$key]);
        if (array_key_exists($month,$plan['values'][$code]??[])) {
          if (round((float)$row['resultado'],2)!==$plan['values'][$code][$month]) throw new RuntimeException('La lectura posterior no coincide con la validacion.');
          $written++;
        } else {
          if ((float)$row['resultado']!=0 || (float)$row['presupuesto']==0) throw new RuntimeException('Quedo un resultado anterior sin reemplazar.');
          $absence->bind_param('iii',$id,$year,$month);if (!$absence->execute()) throw new RuntimeException('No se pudo distinguir un mes ausente de cero.');
        }
      }
      $absence->close();
      if ($budgets!==[] || $written!==$plan['cells']) throw new RuntimeException('La comprobacion final no coincide. Se revierte todo el reemplazo.');
      if (!$this->db->commit()) throw new RuntimeException('No se pudo confirmar el reemplazo.');
      return ['year'=>$year,'area_id'=>$areaId,'load_id'=>$loadId,'accounts'=>$plan['accounts'],'cells'=>$written,'months'=>array_keys($plan['months'])];
    } catch (\Throwable $e) {$this->db->rollback();throw $e;}
  }
}
