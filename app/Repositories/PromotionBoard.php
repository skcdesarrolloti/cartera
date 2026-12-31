<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Services\PromotionWatch as Watch;

final class PromotionBoard
{
    public function __construct(private \mysqli $db,private int $area)
    {
        $db->query("CREATE TABLE IF NOT EXISTS finanzas_promocion_control (
            area_id INT PRIMARY KEY, contenido LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->query("INSERT IGNORE INTO finanzas_promocion_control VALUES (?, '{}')",[$area]);
    }
    private function query(string $sql,array $args):\mysqli_result|bool
    {
        $q=$this->db->prepare($sql);
        if(!$q->execute($args))throw new \RuntimeException('Error de registro');
        return $q->field_count?$q->get_result():true;
    }
    public function read(bool $lock=false):array
    {
        $json=$this->query("SELECT contenido FROM finanzas_promocion_control WHERE area_id=?".($lock?' FOR UPDATE':''),[$this->area])->fetch_row()[0];
        $data=json_decode($json,true,512,JSON_THROW_ON_ERROR)+['rules'=>Watch::rules(),'cases'=>[],'day'=>'','stats'=>[]];
        $data['rules']+=Watch::rules();
        return $data;
    }
    private function change(callable $fn):void
    {
        $this->db->begin_transaction();
        try{
            $prior=$this->read(true);
            $data=\App\Services\Registry18::audit($prior,$fn($prior));
            $this->query("UPDATE finanzas_promocion_control SET contenido=? WHERE area_id=?",
                [json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$this->area]);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }
    public function store243(string $month,string $line,array $batch):array
    {
        $this->change(static function($data)use($month,$line,&$batch){
            $old=$data['campaigns243'][$month][$line]??null;
            if($old&&(!$old['preview']||$batch['preview']))$batch=$old;
            elseif(($data['lead243'][(int)$month][$line]['values']??\App\Services\Goals18::LEAD243)!==$batch['weights'])
                throw new \RuntimeException('Revisar ponderaciones');
            $data['campaigns243'][$month][$line]=$batch;
            return $data;
        });
        return $batch;
    }

    public function assign243(string $month,string $line,string $key,callable $create):void
    {
        $this->change(static function($data)use($month,$line,$key,$create){
            $batch=&$data['campaigns243'][$month][$line];
            if($batch&&!$batch['preview'])foreach($batch['rows'] as &$row){
                if($row['key']!==$key)continue;
                $row['task']??=$create($row);
                return $data;
            }
            throw new \DomainException();
        });
    }

    public function recovery234(string $line,string $op,array $selected,array $source,int $actor,string $period,?callable $create):int
    {
        if(!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        $count=0;
        $this->change(static function($data)use($line,$op,$selected,$source,$actor,$period,$create,&$count){
            $board=$data['campaign234'][$line]??[];
            $count=\App\Services\Recovery234::update($board,$op,$selected,$source,$actor,$period,$create);
            $data['campaign234'][$line]=$board;
            return $data;
        });
        return $count;
    }

    public function save16(int $year,string $line,array $input,int $actor,string $today):void
    {
        $this->change(static fn($data)=>\App\Services\Programs16::save($data,$year,$line,$input,$actor,$today));
    }

    public function meeting35(array $input,int $actor,\DateTimeImmutable $now):void
    {
        $this->change(static fn($data)=>\App\Services\AutomationProgress35::meeting($data,$input,$actor,$now));
    }

    public function progress35(array $input,int $actor,\DateTimeImmutable $now):void
    {
        $this->change(function($data)use($input,$actor,$now){
            $data['progress35']=\App\Services\AutomationProgress35::update($data['progress35']??[],$input,$actor,$now);
            return $data;
        });
    }

    public function addHistory(array $rows,string $day,int $actor):void
    {
        $this->change(function($data)use($rows,$day,$actor){
            $data['ownerBatch']=\App\Services\OwnerReport::attachHistory($data['ownerBatch']??[],$rows,$day);
            $data['ownerBatch']['historyActor']=$actor;
            return $data;
        });
    }

    public function importListings(array $rows,string $day,int $actor):void
    {
        $this->change(function($data)use($rows,$day,$actor){
            $batch=\App\Services\OwnerReport::importRows($rows,$day,$data['rules']['notice']);
            $data['ownerBatch']=['day'=>$day,'actor'=>$actor,'rows'=>$batch];
            return $data;
        });
    }

    public function saveBenefit(array $input,int $actor):array
    {
        $rows=[];
        $this->change(function($data)use($input,$actor,&$rows){
            $rows=$data['benefits']=\App\Services\MarketBenefits::save($data['benefits']??[],$input,$actor);
            return $data;
        });
        return $rows;
    }

    public function priorities47(string $line,array $inputs,int $actor):void
    {
        $this->change(static fn(array $data)=>\App\Services\CompetitionNeeds::revise($data,$line,$inputs,$actor));
    }
    public function advisorQualityGoals(string $line,array $values,int $version,int $actor):void
    {
        $this->change(static fn(array $data)=>\App\Services\AdvisorQualityGoals::revise($data,$line,$values,$version,$actor));
    }

    public function discardGoal(int $year,string $line,int $portal,float $rate,int $actor,int $version,?array $controls=null):void
    {
        if($year<2024||$year>2100||$actor<=0||!in_array($line,['arriendo','venta'],true)
            ||!isset(\App\Services\PortalReview::MEDIA[$portal])||!is_finite($rate)||$rate<0||$rate>100)throw new \InvalidArgumentException();
        $this->change(function($data)use($year,$line,$portal,$rate,$actor,$version,$controls){
            $data['discardGoal'][$year][$line][$portal]=\App\Services\DiscardGoals::update(
                $data['discardGoal'][$year][$line][$portal]??[],$rate,$controls,$actor,$version);
            return $data;
        });
    }

    public static function territoryRates(array $board,int $year,string $line):array
    {
        $record=$board['territory42'][$year][$line]??[];
        return ['version'=>$record['version']??0,'values'=>$record['values']??[
            'small'=>30,'medium'=>20,'large'=>15,'close'=>$line==='arriendo'?30:10
        ]];
    }

    public function saveTerritory(int $year,string $line,array $input,int $actor,int $version):void
    {
        if($year<2027||$year>2100||!in_array($line,['arriendo','venta'],true)||$actor<=0)throw new \InvalidArgumentException();
        $values=[];
        foreach(['small','medium','large','close'] as $key){
            $v=$input[$key]??null;
            if(!is_numeric($v)||(float)$v<1||(float)$v>100||floor((float)$v)!=(float)$v)throw new \InvalidArgumentException();
            $values[$key]=(int)$v;
        }
        $this->change(function($data)use($year,$line,$values,$actor,$version){
            if(($data['territory42'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['territory42'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function rotationGoals(string $line,array $input,int $actor,int $version):void
    {
        if(!in_array($line,['arriendo','venta'],true)||$actor<=0)throw new \InvalidArgumentException();
        $values=\App\Services\InventoryMix::rotation($input);
        $this->change(function($data)use($line,$values,$actor,$version){
            if(($data['rotation317'][2027][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['rotation317'][2027][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function socialGoals(int $year,string $line,array $input,int $actor,int $version):void
    {
        if($actor<=0)throw new \InvalidArgumentException();
        $values=\App\Services\SocialGoals454::values($year,$line,$input);
        $business=isset($input['LinkedIn'])?\App\Services\SocialGoals454::business($year,$input['LinkedIn']):null;
        $this->change(function($data)use($year,$line,$values,$actor,$version,$business){
            if(($data['social454'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['social454'][$year][$line]=['business'=>$business??$data['social454'][$year][$line]['business']??null,'values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function availabilityGoals(int $year,string $line,array $input,int $actor,int $version,bool $keepScale=false):void
    {
        if($year<2027||$actor<=0)throw new \InvalidArgumentException();
        $values=\App\Services\InventoryAvailability::goals($line,$input);
        if($keepScale)unset($values['ready']);
        $this->change(function($data)use($year,$line,$values,$actor,$version){
            if(($data['goals313'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['goals313'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function leadershipWeights(int $year,string $line,array $input,int $actor,int $version):void
    {
        if($actor<1||$year<2027||$year>2100||!in_array($line,['arriendo','venta'],true))throw new \InvalidArgumentException();
        $values=[];
        foreach(\App\Services\Goals18::LEAD243 as $key=>$_){
            $raw=$input[$key]??'';
            if(!is_numeric($raw)||$raw<0||$raw>100||round((float)$raw,2)!==(float)$raw)throw new \InvalidArgumentException();
            $values[$key]=(float)$raw;
        }
        if(round(array_sum($values),2)!==100.0)throw new \InvalidArgumentException();
        $this->change(function($data)use($year,$line,$values,$actor,$version){
            if(($data['lead243'][$year][$line]['version']??0)!==$version)throw new \DomainException();
            $data['lead243'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function priorityGoals(int $year,string $line,array $input,int $actor,int $version):void
    {
        if($actor<=0||$year!==2027)throw new \InvalidArgumentException();
        $values=\App\Services\InventoryPriorities::goals($line,$input);
        $this->change(function($data)use($year,$line,$values,$actor,$version){
            if(($data['priorityGoals'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['priorityGoals'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function inventoryValue(string $line,array $input,int $actor,int $version):void
    {
        if($actor<=0)throw new \InvalidArgumentException();
        $values=\App\Services\InventoryValue::validate($line,$input);
        $year=\App\Services\InventoryValue::YEAR;
        $this->change(function($data)use($line,$year,$values,$version,$actor){
            if(($data['value314'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['value314'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function inventoryMix(string $line,array $input,int $actor,int $version):void
    {
        if(!in_array($line,['arriendo','venta'],true)||$actor<=0)throw new \InvalidArgumentException();
        $year=\App\Services\InventoryMix::YEAR;
        $values=\App\Services\InventoryMix::validate($input);
        $this->change(function($data)use($year,$line,$values,$actor,$version){
            if(($data['mix31'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['mix31'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function pilotGoals(int $year,string $line,array $input,int $actor,int $version):void
    {
        $values=\App\Services\MarketPilot::goals($line,$input);
        $this->change(function($data)use($year,$line,$values,$actor,$version){
            if(($data['pilot24'][$year][$line]['version']??0)!==$version)throw new \RuntimeException();
            $data['pilot24'][$year][$line]=['values'=>$values,'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function recoveryGoals234(int $year,string $line,array $input,int $actor,int $version):void
    {
        $rules=\App\Services\Goals18::recoveryRules($line);
        if(!$input||array_diff_key($input,$rules))throw new \InvalidArgumentException();
        foreach($input as $key=>$v){
            if(!is_numeric($v)||!is_finite((float)$v)||$v<0||($key==='wins'?filter_var($v,FILTER_VALIDATE_INT)===false:$v>100))throw new \InvalidArgumentException();
            $input[$key]=$key==='wins'?(int)$v:(float)$v;
        }
        $this->change(function($data)use($year,$line,$input,$actor,$version){
            $prior=$data['recovery234'][$year][$line]??[];
            if(($prior['version']??0)!==$version)throw new \RuntimeException();
            $data['recovery234'][$year][$line]=['values'=>$input+($prior['values']??[]),'version'=>$version+1,'actor'=>$actor,'updated'=>date('c')];
            return $data;
        });
    }

    public function approve18(int $year,string $line,int $month,int $actor,string $hash):void
    {
        $this->change(static fn($d)=>\App\Services\Registry18::approve($d,$year,$line,$month,$actor,$hash));
    }
    public function lights18(int $year,string $line,array $fields,int $actor):void
    {
        $this->change(static fn($data)=>\App\Services\Goals18::revise($data,$year,$line,$fields,$actor));
    }

    public function configure(array $rules,int $actor,?string $stamp=null):void
    {
        $this->change(function($data)use($rules,$actor,$stamp){
            if($stamp!==null&&($stamp!==\App\Services\Goals18::stamp($data['rules'])||array_diff_key(Watch::RULES,$rules)))throw new \RuntimeException();
            $data['rules']=Watch::rules($rules);
            $data['configuredBy']=$actor;
            $data['dirty']=true;
            return $data;
        });
    }
    public function run(string $day,bool $force=false):array
    {
        $old=$this->read();
        if($day<'2027-01-01'||(!$force&&$old['day']===$day&&empty($old['dirty'])))return $old;
        $scan=Watch::scan($day,$old['rules']);
        $this->change(function($data)use($scan,$day,$old){
            if($data['rules']!==$old['rules']||$data['day']>$day)throw new \RuntimeException();
            return self::merge($data,$scan,$day);
        });
        return $this->read();
    }
    public static function merge(array $data,array $scan,string $day):array
    {
        $live=$waiting=[];
        foreach($scan['cases'] as $item){
            if(!empty($item['pending'])){
                $waiting[]=['item'=>$item,'seen'=>$day,'history'=>[]];
                continue;
            }
            $base=hash('sha256',json_encode([$item['ref'],$item['start'],isset($item['actions']['fast'])]));
            $key=$data['current'][$base]??'';
            $previous=$data['cases'][$key]??null;
            $event=[$item['deadline'],array_keys($item['actions'])];
            if(!$previous||(!empty($previous['handled'])&&($event[0]!==$previous['event'][0]||array_diff($event[1],$previous['event'][1])))){
                $key=hash('sha256',$base.'|'.count($data['cases']));
                $data['cases'][$key]=['opened'=>$day,'due'=>Watch::shift($day,$data['rules']['sla']),'version'=>0,'history'=>[]];
            }
            $live[$base]=$key;
            $entry=&$data['cases'][$key];
            if(($entry['item']??null)!==$item)$entry['version']++;
            if(isset($item['actions']['due'])||isset($item['actions']['soon']))$entry['review']=true;
            if($day>='2027-01-01')foreach($item['controls']??[] as $signal=>$flag){
                if(isset($data['seen322'][$base][$signal]))continue;
                $entry['checks322'][$signal]=['opened'=>$day,'due'=>Watch::shift($day,$data['rules']['sla']),'mode'=>$item['mode']];
                $data['seen322'][$base][$signal]=true;
            }
            $entry['item']=$item;
            $entry['event']=$event;
            unset($entry['inactive']);
            $entry['seen']=$day;
            unset($entry);
        }
        foreach(array_diff_key($data['current']??[],$live) as $base=>$oldKey){
            $ref=$data['cases'][$oldKey]['item']['ref'];
            if(isset($scan['conflicts'][$ref])||!empty($scan['cases'][$ref]['pending'])){
                $live[$base]=$oldKey;
                $data['cases'][$oldKey]['inactive']=$day;
            }else $data['cases'][$oldKey]['inactive']=$day;
        }
        if(!empty($scan['availability'])&&$day>='2027-01-01'){
            if(!empty($scan['priorities314'])&&str_starts_with($day,'2027-')){
                $data['priorityCuts'][substr($day,0,7)]=['date'=>$day,'results'=>$scan['priorities314']];
            }
            $data['ledger313']=\App\Services\InventoryAvailability::track($data['ledger313']??[],$scan['availability'],$day);
        }
        unset($scan['cases'],$scan['availability'],$scan['priorities314']);
        return array_replace($data,['waiting'=>$waiting,'day'=>$day,'dirty'=>false,'stats'=>$scan,'current'=>$live]);
    }
    public const STATES=['Revisado','Contactado','Respondió','Acuerdo','Validación confirmada'];
    public function log(string $key,int $version,string $status,string $proof,int $actor,string $day,bool $confirm322=false):void
    {
        if(!in_array($status,self::STATES,true)||mb_strlen(trim($proof))<5||mb_strlen($proof)>400)
            throw new \InvalidArgumentException('Registra el resultado y la referencia del soporte.');
        $this->change(function($data)use($key,$version,$status,$proof,$actor,$day,$confirm322){
            if(($data['cases'][$key]['version']??null)!==$version)throw new \InvalidArgumentException('La ficha cambió. Vuelve a abrirla.');
            $case=&$data['cases'][$key];
            foreach($case['checks322']??[] as $k=>$check){
                if(isset($check['done']))continue;
                if(!$confirm322||isset($case['inactive']))throw new \InvalidArgumentException('Confirma la revisión preventiva y registra su soporte.');
                $case['checks322'][$k]['done']=$day;
            }
            $case['handled']??=$day;
            if(in_array($status,['Contactado','Respondió','Acuerdo'],true))$case['contact']??=$day;
            if(in_array($status,['Respondió','Acuerdo'],true))$case['response']??=$day;
            if($status==='Acuerdo')$case['agreement']??=$day;
            if($status==='Validación confirmada')$case['verified']??=$day;
            $case['history'][]=compact('status','proof','actor','day');
            $case['version']++;
            return $data;
        });
    }
    public static function kpi(array $cases,int $year,int $month):array
    {
        $prefix=$month?sprintf('%04d-%02d',$year,$month):(string)$year;
        $n=$done=$onTime=$contact=$reply=$agree=$due=$verified=0;
        foreach($cases as $c){
            if(!str_starts_with($c['opened'],$prefix))continue;
            $n++;
            if(isset($c['handled'])){$done++;if($c['handled']<=$c['due'])$onTime++;}
            $contact+=isset($c['contact']);
            $reply+=isset($c['response']);
            $agree+=isset($c['agreement']);
            if(!empty($c['review'])){
                $due++;
                $verified+=isset($c['verified']);
            }
        }
        return ['Gestionadas'=>[$done,$n],'En plazo'=>[$onTime,$n],'Respuestas'=>[$reply,$contact],'Acuerdos'=>[$agree,$contact],'Validaciones con soporte'=>[$verified,$due]];
    }
}
