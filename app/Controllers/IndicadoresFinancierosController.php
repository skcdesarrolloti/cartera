<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Http\Request;
use App\Infrastructure\Database;
use App\Repositories\{AreaRepository,IndicadoresFinancierosRepository,IndicatorConfigurationRepository};
use App\Services\{FinancialAreaScopeService,IndicatorConfigurationService,IndicadoresFinancierosService};

/** Configuración técnica únicamente. Metas e informes permanecen en Indicadores. */
final class IndicadoresFinancierosController
{
  public function __construct(private Request $request) {}
  public function handle(): void
  {
    $db=Database::connection();$areas=FinancialAreaScopeService::onlyFinancialArea((new AreaRepository($db))->allReadOnly());
    $selectedAreaId=FinancialAreaScopeService::forcedAreaId($areas);
    $selectedYear=max(1900,(int)$this->request->input('anio',date('Y')));$selectedMonth=max(1,min(12,(int)$this->request->input('mes',date('n'))));
    $selectedIncomeProfile=$this->request->input('income_profile','niif')==='gerencial'?'gerencial':'niif';
    $selectedMode=$this->request->input('modo',$this->request->input('mode','resultado'))==='presupuesto'?'presupuesto':'resultado';
    $context=['area_id'=>$selectedAreaId,'recaudos_area_id'=>max(1,(int)$this->request->input('recaudos_area_id',$selectedAreaId)),'anio'=>$selectedYear,'mes'=>$selectedMonth,'income_profile'=>$selectedIncomeProfile];
    $view=(string)$this->request->input('view','hoja');$action=(string)$this->request->post('action','');
    $retired=['save_target','apply_recommended_targets','apply_recommended_targets_all_profiles','save_target_threshold_unified','apply_default_thresholds','apply_skc_threshold_playbook'];
    if(in_array($action,$retired,true)||in_array($view,['panel','unificado','unificada','consolidado','single','auditoria','analisis','tecnico','tecnica','auditoria_tecnica','lectura','ejecutivo','ejecutiva','consideraciones','presupuesto_pdf','presupuestos','presupuesto','informe_metas','informe_presupuestos','academia','objetivos'],true)){
      header('Location: '.IndicatorConfigurationService::destination($context,in_array($action,$retired,true)||in_array($view,['objetivos','informe_metas'],true)),true,303);return;
    }
    if($this->request->input('config_tab','')==='metas'){
      header('Location: '.IndicatorConfigurationService::destination($context,true),true,303);return;
    }
    $repository=new IndicatorConfigurationRepository($db);$configuration=$repository->read($selectedAreaId,$selectedYear,$selectedMode,$selectedIncomeProfile);
    $selectedCode=strtoupper(trim((string)$this->request->input('codigo','')));$messages=$errors=[];
    if($this->request->method()==='POST'){
      try{
        $code=strtoupper(trim((string)$this->request->post('codigo','')));$known=$configuration['components']+$configuration['indicators'];
        if($action==='save_formula'){
          if(!empty($configuration['indicators'][$code]['financial_basis']))throw new \InvalidArgumentException('Este indicador usa una base financiera específica. La fórmula vigente y sus cuentas se muestran sin sobrescribir la configuración guardada. Las metas se asignan en el módulo existente.');
          if(!isset($configuration['indicators'][$code]))throw new \InvalidArgumentException('Selecciona un indicador existente.');
          $formula=IndicatorConfigurationService::formula((string)$this->request->post('formula_text',''),$known,$code);
          $repository->save($selectedAreaId,'indicator',$code,['formula_text'=>$formula]);$messages[]='Fórmula guardada. No se cambiaron metas ni saldos.';
        }elseif($action==='save_component'){
          if(!empty($configuration['components'][$code]['financial_basis']))throw new \InvalidArgumentException('Esta base financiera se consulta por cuentas exactas. No se guarda como una variable genérica ni cambia la matriz.');
          $component=$configuration['components'][$code]??null;if(!$component)throw new \InvalidArgumentException('Selecciona una variable existente.');
          $changes=['nombre'=>trim((string)$this->request->post('nombre',$component['nombre']))];if($changes['nombre']==='')throw new \InvalidArgumentException('La variable necesita nombre.');
          // Las variables por cuentas conservan sus mapeos; las calculadas permiten editar la fórmula.
          if(($component['origen_tipo']??'')==='formula'||trim((string)($component['formula_text']??''))!=='')$changes['formula_text']=IndicatorConfigurationService::formula((string)$this->request->post('formula_text',''),$known,$code);
          $repository->save($selectedAreaId,'component',$code,$changes);$messages[]='Variable guardada. Se conservaron sus cuentas relacionadas.';
        }elseif($action==='create_variable'){
          (new IndicadoresFinancierosService(new IndicadoresFinancierosRepository($db)))->createFormulaVariable($selectedAreaId,(string)$this->request->post('new_variable_code',''),(string)$this->request->post('new_variable_name',''));$messages[]='Variable creada por solicitud del usuario.';
        }elseif($action==='save_threshold_matrix'){
          if(!isset($configuration['indicators'][$code]))throw new \InvalidArgumentException('Selecciona un indicador existente.');
          $payload=[];foreach(['naturaleza','fuente','frecuencia','accion_correctiva','unidad','umbral_rojo','umbral_amarillo','umbral_verde','umbral_exceso']as$key)$payload[$key]=(string)$this->request->post($key,'');
          (new IndicadoresFinancierosRepository($db))->saveThresholdMatrixRow($selectedAreaId,$selectedYear,$selectedMode,$selectedIncomeProfile,$code,$payload);$messages[]='Umbrales guardados solo para el perfil seleccionado. No se cambió ninguna meta.';
        }else throw new \InvalidArgumentException('Acción no disponible en Configuración.');
        $selectedCode=$code;$configuration=$repository->read($selectedAreaId,$selectedYear,$selectedMode,$selectedIncomeProfile);
      }catch(\Throwable $e){$errors[]=$e->getMessage();}
    }
    $title='Configuración de indicadores';require dirname(__DIR__).'/Views/finanzas/indicadores_financieros/configuracion.php';
  }
}
