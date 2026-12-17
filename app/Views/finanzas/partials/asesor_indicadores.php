<?php
use App\Services\AdvisorReview as R;
?>
<div class="performance">
<h2>Desempeño y conversión · <?= $h($data['name']) ?> · <?= $year ?></h2>
<p class="muted">Los porcentajes del período se calculan con las sumas de los datos de origen. Productividad se expresa en negocios por asesor con meta por mes. El guion indica que falta una base comparable.</p>
<div class="annual-grid">
<?php foreach([0,1,2,3,5,6] as $idx):
    $max=max($idx===3?1:100,...array_column($series,$idx));
    $ratio=$data['aggregate'][$idx];
    $shade=['#135b97','#00746c','#764c96','#a3511b','#26649b','#00746c'][$idx===6?5:($idx===5?4:$idx)];
?>
<figure class="trend">
<header><h3><?= R::PERFORMANCE[$idx] ?></h3><span class="pct"><?= R::format($idx,$ratio) ?><?= $ratio===null?'':' al corte' ?></span></header>
<div class="muted"><?= R::FORMULAS[$idx] ?></div>
<svg viewBox="0 0 552 160" role="group" aria-label="<?= R::PERFORMANCE[$idx] ?> por mes">
<?php foreach([0,1,2] as $level):$yy=127-47*$level;?>
<line x1="0" x2="552" y1="<?= $yy ?>" y2="<?= $yy ?>" stroke="#cbdbe3" stroke-dasharray="4 3"/>
<?php endforeach ?>
<?php foreach($months as $j=>$label):
    $v=$series[$j][$idx];$x=23+46*($j-1);
    $yy=127-round(94*($v??0)/$max);
    $title=$label.' · '.R::PERFORMANCE[$idx].' · '.R::format($idx,$v);
    $value=$v===null?'—':rtrim(rtrim(number_format($v,1,',',''),'0'),',').($idx===3?'':'%');
?>
<a class="selection" href="<?= $h($detail($j)) ?>" aria-label="<?= $h($title) ?>">
<title><?= $h($title) ?></title>
<rect x="<?= $x-22 ?>" y="2" width="44" height="155" rx="6" fill="transparent" class="<?= $m===$j?'focus':'' ?>"/>
<?php if($v!==null):?>
<rect x="<?= $x-12 ?>" y="<?= $yy ?>" width="24" height="<?= 127-$yy ?>" rx="3" fill="<?= $shade ?>"/>
<?php endif ?>
<text x="<?= $x ?>" y="<?= $yy-8 ?>" text-anchor="middle" style="font-weight:600;font-size:11px"><?= $value ?></text>
<text x="<?= $x ?>" y="148" text-anchor="middle"><?= mb_substr($label,0,3) ?></text>
</a>
<?php endforeach ?></svg></figure>
<?php endforeach ?>
</div></div>
