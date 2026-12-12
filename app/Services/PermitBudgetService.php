<?php
declare(strict_types=1);
namespace App\Services;

/** Auxiliary concepts for the existing account; never a second budget source. */
final class PermitBudgetService
{
    public const ACCOUNT='51401505';
    public static function templates():array
    {
        $items=[
            ['press','Publicaciones en periódicos','quantity_annual','Número de avisos × precio por publicación. Identifica el trámite que exige el aviso y el periódico.'],
            ['curator','Curaduría · expensas','annual','Expensas por área cubierta, uso / estrato y UVT; cargo fijo del uso predominante y cargo variable por cada uso. Cf 10,01 UVT; Cv 20,02 UVT; m Cartagena 0,90. Contrastar con la liquidación.'],
            ['license_tax','Impuestos de licencia','percentage_annual','Base gravable específica × tarifa de la liquidación municipal. Si ya existe liquidación total, usa Valor anual a distribuir.'],
            ['culture','Estampillas Pro Cultura','percentage_annual','Base y tarifa de la obligación aplicable, verificadas en la liquidación y norma territorial. No aplicar automáticamente sobre las expensas.'],
            ['raa','RAA · Registro Abierto de Avaluadores','quantity_annual','Número de avaluadores a cargo de la empresa × tarifa de renovación de su entidad reconocida de autorregulación. Separa inscripción y certificados si se requieren.'],
        ];
        return array_map(static function($i){return ['name'=>$i[1],'variable'=>'','description'=>$i[3],'method'=>'annual','prior_amount'=>null,'quantity'=>null,'unit_price'=>null,'base_amount'=>null,'rate_pct'=>null,'base_source'=>'manual','increase_pct'=>0,'participation_pct'=>100,'adjust_from'=>1,'payment_frequency'=>'annual','months'=>[],'observations'=>'','permit'=>['key'=>$i[0],'authority'=>'','project'=>'','reference'=>'','status'=>'pending','destination'=>'pending','rate_unit'=>'percent','calculator'=>PermitChargeCalculator::defaults($i[0])]];},$items);
    }
    public static function metadata(mixed $raw):array
    {
        if(!is_array($raw))throw new \InvalidArgumentException('Configuración de trámite inválida.');
        $out=[];
        foreach(['key'=>40,'authority'=>200,'project'=>200,'reference'=>1000]as$key=>$limit){$v=$raw[$key]??'';if(!is_string($v)||mb_strlen($v)>$limit)throw new \InvalidArgumentException('Dato de trámite inválido: '.$key);$out[$key]=trim($v);}
        foreach(['status'=>['pending','estimated','quoted','not_applicable'],'destination'=>['pending','expense','investment','third_party'],'rate_unit'=>['percent','permille']]as$key=>$allowed){$v=$raw[$key]??$allowed[0];if(!is_string($v)||!in_array($v,$allowed,true))throw new \InvalidArgumentException('Selección de trámite inválida: '.$key);$out[$key]=$v;}
        if($out['status']==='quoted'&&($out['authority']===''||$out['reference']===''))throw new \InvalidArgumentException('Identifica la entidad y la referencia de la cotización o liquidación.');
        if(isset($raw['calculator']))$out['calculator']=PermitChargeCalculator::validate($raw['calculator']);
        return $out;
    }
    public static function excluded(array $p):bool{return $p['status']==='not_applicable'||in_array($p['destination'],['investment','third_party'],true);}
    public static function incomplete(array $p):bool{return self::excluded($p)||$p['status']==='pending'||$p['destination']==='pending';}
}
