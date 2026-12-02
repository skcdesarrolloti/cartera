<?php
declare(strict_types=1);
namespace App\Services;

/** Construcción explicable de un escenario, sin repositorios ni persistencia. */
final class FinancingFactorService
{
  public function riskFree(?float $governmentYield,?float $defaultSpread): ?float
  {
    if($governmentYield===null||$defaultSpread===null||!is_finite($governmentYield)||!is_finite($defaultSpread)||$defaultSpread<0)return null;
    return $governmentYield-$defaultSpread; // Puntos porcentuales; no dividir dos veces por 100.
  }

  public function countryPremium(?float $defaultSpread,?float $relativeVolatility): ?float
  {
    if($defaultSpread===null||$relativeVolatility===null||!is_finite($defaultSpread)||!is_finite($relativeVolatility)||$defaultSpread<0||$relativeVolatility<=0)return null;
    return $defaultSpread*$relativeVolatility;
  }

  /** Referencia por saldos: exige datos completos, no sustituye el costo por flujos. */
  public function weightedDebtCost(array $loans): array
  {
    if(!$loans)return ['rate'=>null,'balance'=>null,'reason'=>'No hay créditos informados.'];
    $balance=0.0;$weighted=0.0;
    foreach($loans as$loan){
      foreach(['balance','rate']as$key)if(!isset($loan[$key])||!is_numeric($loan[$key])||!is_finite((float)$loan[$key]))return ['rate'=>null,'balance'=>null,'reason'=>'Falta saldo o tasa en un crédito.'];
      $d=(float)$loan['balance'];$rate=(float)$loan['rate'];
      if($d<0||$rate<0)return ['rate'=>null,'balance'=>null,'reason'=>'Revisar saldos negativos o tasas inválidas antes de ponderar.'];
      $balance+=$d;$weighted+=$d*$rate;
    }
    return ['rate'=>$balance>0?$weighted/$balance:null,'balance'=>$balance,'reason'=>$balance>0?'Tasas antes de impuestos ponderadas por saldos comparables.':'No hay saldo positivo para ponderar.'];
  }

  /** Este conjunto documenta solo octubre de 2026; nunca se extiende a otro corte. */
  public function reference(int $year,int $month,?float $debt,?float $equity,array $stored): ?array
  {
    if($year!==2026||$month!==10)return null;
    $raw=[
      'tes_pct'=>13.25,
      'default_spread_pct'=>1.749881223830583,
      'relative_volatility'=>1.554495526258941,
      'mature_erp_pct'=>4.20,
      'beta_u'=>0.48,
    ];
    $rf=$this->riskFree($raw['tes_pct'],$raw['default_spread_pct']);
    $rm=$rf+$raw['mature_erp_pct'];
    $country=$this->countryPremium($raw['default_spread_pct'],$raw['relative_volatility']);
    // Solo reutilizar los supuestos que existen, sin inventar Kd ni efecto fiscal.
    $scenario=$stored;
    $scenario['rf_pct']=$rf;$scenario['rm_pct']=$rm;$scenario['beta_u']=$raw['beta_u'];$scenario['prima_pais_pct']=$country;
    $capital=(new FinancingAnalysisService())->capital($debt,$equity,$scenario);
    foreach(['prima_tamano_pct','prima_especifica_pct']as$key)if(!isset($stored[$key])||!is_numeric($stored[$key])||!is_finite((float)$stored[$key])){
      $capital=(new FinancingAnalysisService())->capital(null,null,[]);
      $capital['reason']='Falta documentar el supuesto de prima de tamaño o específica; no se completa con cero.';
    }
    return [
      'raw'=>$raw,'rf'=>$rf,'rm'=>$rm,'market_premium'=>$rm-$rf,'country_premium'=>$country,
      'inputs'=>$scenario,'capital'=>$capital,'debt'=>$debt,'equity'=>$equity,
      'cut'=>'2026-10','reviewed_at'=>'2026-11-25',
      'dates'=>['tes'=>'2026-10-30','risk'=>'2026-07-01','risk_correction'=>'2026-07-09','beta'=>'2026-01'],
      'sources'=>[
        'tes'=>'https://suameca.banrep.gov.co/estadisticas-economicas/informacionSerie/220002/tasas_interes_cero_cupon_tes',
        'risk'=>'https://pages.stern.nyu.edu/~adamodar/pc/datasets/ctrypremJuly26.xlsx',
        'beta'=>'https://pages.stern.nyu.edu/~adamodar/New_Home_Page/datafile/BetasGlobal.html',
        'method'=>'https://pages.stern.nyu.edu/~adamodar/pdfiles/blog/CostofCapitalInPractice.pdf',
        'tax'=>'https://normograma.dian.gov.co/dian/compilacion/docs/estatuto_tributario.htm',
      ],
      'pending'=>['Conciliar el alcance de la deuda y sus saldos con contratos del corte.','Sustentar el Kd manual y los costos de los contratos.','Confirmar régimen tributario y aprovechamiento del beneficio fiscal.','Validar la aproximación contable de los pesos D/E frente a la estructura de mercado u objetivo.'],
    ];
  }
}
