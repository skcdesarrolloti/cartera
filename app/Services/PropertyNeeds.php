<?php
declare(strict_types=1);
namespace App\Services;

final class PropertyNeeds
{
    public const START='2026-12-21';
    // Approved working list frozen on 21 Dec. Never regenerate IDs from a new forecast.
    private const PLAN=[
        1=>['Los Alpes',3,0,1000000],2=>['El Socorro',3,1000000,1500000],
        3=>['Los Alpes',4,1000000,1500000],4=>['El Recreo',3,1000000,1500000],
        5=>['Torices',3,1000000,1500000],6=>['Alto Bosque',3,1000000,1500000],
        7=>['Daniel Lemaitre',3,1000000,1500000],8=>['Crespo',5,1500000,2000000],
        9=>['Manga',5,1500000,2000000],10=>['Paseo Bolivar',3,1000000,1500000],
        11=>['Alto Bosque',3,3000000,4000000],12=>['La castellana',4,1000000,1500000],
        13=>['Ternera',3,1500000,2000000],14=>['Ternera',3,2000000,3000000]
    ];
    public const ACTIONS=['owner'=>'Asignar responsable','outreach'=>'Gestión o campaña','contact'=>'Contacto con propietario',
        'ticket'=>'Vincular búsqueda','capture'=>'Captación confirmada','publish'=>'Publicación','close'=>'Colocación'];
    public static function week(string $date):string
    {
        return (new \DateTimeImmutable($date))->modify('monday this week')->format('Y-m-d');
    }
    public static function report(array $events,string $today,string $selected=''):array
    {
        $weeks=[];
        for($day=self::START;$day<=$today;$day=date('Y-m-d',strtotime($day.' +7 days'))){
            $weeks[$day]=min($today,date('Y-m-d',strtotime($day.' +6 days')));
        }
        if(!$weeks)return [];
        $start=isset($weeks[$selected])?$selected:array_key_last($weeks);
        $end=$weeks[$start];
        $rows=$contacts=$worked=$tickets=[];
        $captured=$placed=$published=$mature=$won=$initial=$spend=0;
        foreach(self::PLAN as $id=>[$zone,$stratum,$low,$high]){
            $rows[$id]=compact('id','zone','stratum','low','high')+['type'=>$id===11?'Casa':'Apartamento',
                'rank'=>$id<=3?1:2,'owner'=>'Mercadeo','due'=>'','version'=>0,'state'=>'Pendiente',
                'capture'=>null,'publish'=>null,'close'=>null,'history'=>[]];
        }
        foreach($events as $e){
            $id=(int)$e['slot'];$on=$e['day'];$action=$e['kind'];
            if(!isset($rows[$id])||$on>$end)continue;
            $row=&$rows[$id];
            $row['history'][]=$e;
            $row['version']=(int)$e['seq'];
            $row['owner']=$e['owner'];$row['due']=$e['due'];
            if($action==='ticket')$tickets[$e['ticket']]=true;
            if($action==='capture'||$action==='publish'||$action==='close'){
                $row[$action]=$on;
                $row['state']=['capture'=>'Captado','publish'=>'Publicado','close'=>'Colocado'][$action];
                if($action==='capture')$row['property']=$e['property_ref'];
            }elseif($action!=='owner'&&!$row['capture'])$row['state']='En gestión';
            if($on>=$start){
                if($action==='contact')$contacts[$e['contact_ref']]=true;
                if(in_array($action,['contact','outreach','capture'],true))$worked[$id]=true;
                $spend+=(int)$e['cost'];
            }
            unset($row);
        }
        foreach($rows as $row){
            if(!$row['capture']||$row['capture']>=$start)$initial++;
            if($row['capture']&&$row['capture']>=$start)$captured++;
            if($row['publish'])$published++;
            if($row['close'])$placed++;
            if($row['publish']&&($limit=date('Y-m-d',strtotime($row['publish'].' +60 days')))<=$end){
                $mature++;
                if($row['close']&&$row['close']<=$limit)$won++;
            }
        }
        $trend=[];$carry=count($rows);
        foreach($weeks as $monday=>$sunday){
            $trend[$monday]=['done'=>0,'active'=>[]];
            if($monday===$start)break;
        }
        foreach($events as $event){
            if($event['day']>$end)continue;
            $key=self::week($event['day']);
            if(!isset($trend[$key]))continue;
            if($event['kind']==='capture')$trend[$key]['done']++;
            if(in_array($event['kind'],['outreach','contact','capture'],true))$trend[$key]['active'][$event['slot']]=true;
        }
        foreach($trend as $key=>$week){
            $trend[$key]['initial']=$carry;
            $carry-=$week['done'];
            $trend[$key]['pending']=$carry;
        }
        $pending=$initial-$captured;
        $total=count($rows)-$pending;
        $managed=count($worked);$owners=count($contacts);$searches=count($tickets);
        return compact('trend','weeks','start','end','rows','initial','captured','pending','total','managed','owners','searches',
            'published','placed','mature','won','spend','worked');
    }

    public static function event(array $input,array $report,string $today):array
    {
        $id=(int)($input['slot']??0);$r=$report['rows'][$id]??null;
        if(!$r||($input['seq']??'')!==(string)$r['version']||($input['week']??'')!==self::week($today))
            throw new \InvalidArgumentException('La ficha o semana cambió. Actualiza antes de guardar.');
        $kind=$input['kind']??'';$owner=trim($input['owner']??'');$due=$input['due']??'';
        $note=trim($input['note']??'');$on=$input['day']??'';
        foreach([$due,$on] as $date)if(!preg_match('/^\d{4}-\d\d-\d\d$/D',$date)||date('Y-m-d',strtotime($date))!==$date)
            throw new \InvalidArgumentException('Revisa las fechas.');
        $last=end($r['history']);
        if(!isset(self::ACTIONS[$kind])||!$owner||!$note||mb_strlen($note)>500||mb_strlen($owner)>100
            ||$on<max($last['day']??self::START,self::week($today))||$on>$today||$due<self::START)
            throw new \InvalidArgumentException('Completa la gestión y revisa el orden de fechas de la semana.');
        if($r['close']||($kind==='close'&&(!$r['publish']||$r['close']))||($kind==='publish'&&(!$r['capture']||$r['publish']))
            ||($r['capture']&&!in_array($kind,['publish','close','owner'],true)))
            throw new \InvalidArgumentException('Revisa la etapa de la solicitud.');
        $ref=null;
        if(in_array($kind,['contact','capture','ticket'],true)){
            $ref=strtoupper(trim($input['ref']??''));
            if(!preg_match('/^[A-Z0-9_-]{1,64}$/D',$ref))throw new \InvalidArgumentException('Indica el código de origen.');
        }
        $extra='';
        if($kind==='ticket'){
            if(!ctype_digit($ref)||!(int)$ref)throw new \InvalidArgumentException('Indica el número de ticket.');
            $ref=ltrim($ref,'0');
            $zones=[DistrictCoverage::key($r['zone'])=>$r['zone']];
            foreach(explode(',',$input['zones']??'') as $name)if(trim($name)!=='')$zones[DistrictCoverage::key($name)]??=trim($name);
            $extra=implode(', ',array_values($zones));
            if(mb_strlen($extra)>500)throw new \InvalidArgumentException('Reduce la lista de barrios.');
        }
        if($kind==='capture'){
            $price=filter_var($input['price']??'',FILTER_VALIDATE_INT);
            if(empty($input['match'])||!$price||$price<$r['low']||$price>=$r['high'])
                throw new \InvalidArgumentException('Confirma barrio, tipo, estrato y canon dentro del rango.');
            $extra='Canon $'.number_format($price,0,',','.');
        }
        $cost=$kind==='outreach'?filter_var($input['cost']??0,FILTER_VALIDATE_INT):0;
        if($cost===false||$cost<0||$cost>999999999)throw new \InvalidArgumentException('Revisa el gasto en pesos.');
        return compact('id','kind','owner','note','on','due','extra','cost')+['seq'=>$r['version']+1,
            'property'=>$kind==='capture'?$ref:null,'contact'=>$kind==='contact'?$ref:null,'ticket'=>$kind==='ticket'?$ref:null];
    }
}
