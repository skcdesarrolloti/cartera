<?php use App\Services\AdvisorAmounts as Money; ?>
<?php foreach(['entryCop','studyCop',50,49] as $key):
$isCop=Money::isMoney($key);$maxAmount=1;
foreach($months as $j=>$label)$maxAmount=max($maxAmount,$actual[$j][$key]??0,$plan[$j][$key]??0);
?>
<figure class="trend" style="order:<?= ['entryCop'=>2,50=>3,49=>4,'studyCop'=>6][$key] ?>"><header><h3><?= Money::LABELS[$key] ?></h3><small><?= $isCop?'Millones COP':'Contratos' ?></small></header>
<div class="muted">Real <?= $fmt($cutActual,$key) ?> · Plan al corte <?= $fmt($cutPlan,$key) ?></div>
<svg viewBox="0 0 552 145" aria-label="<?= Money::LABELS[$key] ?> por mes">
<path d="M0 116H552 M0 72H552 M0 28H552" stroke="#d1dfe6" stroke-dasharray="4 3"/>
<?php foreach($months as $j=>$label):$x=23+46*($j-1);$v=$actual[$j][$key]??null;$p=$plan[$j][$key]??null;
$vh=round(88*($v??0)/$maxAmount);$ph=round(88*($p??0)/$maxAmount);$n=$v??$p;?>
<a href="<?= $h($detail($j)) ?>" class="selection">
<title><?= $label ?> · Real <?= $fmt($actual[$j],$key) ?> · Plan <?= $fmt($plan[$j],$key) ?></title>
<rect x="<?= $x-21 ?>" y="2" width="42" height="142" fill="<?= $j===$m?'#ddecfc':'transparent' ?>"/>
<?php if(isset($v)):?><rect x="<?= $x-11 ?>" y="<?= 116-$vh ?>" width="22" height="<?= $vh ?>" rx="3" fill="<?= $key===49||$key===50?'#bb5c28':'#007b70' ?>"/><?php endif ?>
<?php if(isset($p)):?><rect x="<?= $x-16 ?>" y="<?= 114-$ph ?>" width="32" height="4" fill="#234d80" stroke="white"/><?php endif ?>
<text x="<?= $x ?>" y="<?= 108-max($vh,$ph) ?>" text-anchor="middle" style="font-size:11px"><?= $n===null?'—':($isCop?number_format($n/1000000,1,',','.'):$n) ?></text>
<text x="<?= $x ?>" y="135" text-anchor="middle"><?= mb_substr($label,0,3) ?></text></a>
<?php endforeach ?></svg></figure><?php endforeach ?>
