<?php
use App\Services\AdvisorMeeting;
?>
<h3>Reunión individual · uso del supervisor</h3>
<p>Marca únicamente lo conversado. Las preguntas se generan con las cifras del período. La lista y la síntesis privada solo aparecen en la guía del supervisor.</p>
<?php $index=-1;foreach($dev['questions']??[] as $topic=>$prompt):
    $index++;
    $selected=$post?isset($formMeeting['checked'][$index]):in_array($topic,$latest['checked']??[],true);?>
<label class="review-check"><input type="checkbox" name="meeting[checked][<?= $index ?>]" value="1" <?= $selected?'checked':'' ?>><span><strong><?= $h($topic) ?></strong> · <?= $h($prompt) ?></span></label>
<?php endforeach ?>
<label>Qué conversaron · privado<textarea maxlength="400" required name="meeting[discussion]"><?= $h($formMeeting['discussion']??$latest['discussion']??'') ?></textarea></label>
<?php foreach($dev['carry']??[] as $i=>$g):if(!in_array($g['key'],AdvisorMeeting::MANUAL,true))continue;?>
<label>Medición del acuerdo anterior · <?= $h($g['action']) ?><input type="number" min="0" step="any" name="meeting[measured][<?= $i ?>]" value="<?= $h($formMeeting['measured'][$i]??$g['result']??'') ?>"></label>
<?php endforeach ?>
<h3>Metas numéricas del mes siguiente</h3>
<p>Los acuerdos del consultor y de la empresa se registran en <a href="#compromisos-mes">Compromisos del mes</a>. Si ya guardaste ambos, estas metas son opcionales.</p>
<p>Los indicadores automáticos se cumplen al alcanzar o superar la meta del siguiente mes cerrado. En los manuales, una meta inferior a la base indica que se busca reducir el valor. Para barrio o m², indica la base y registra la medición en la siguiente revisión. Una medición vacía queda pendiente.</p>
<?php for($i=0;$i<3;$i++):$goal=$formMeeting['goal'][$i]??$latest['goals'][$i]??[];$field="meeting[goal][$i]";?>
<fieldset class="agreement"><legend>Meta <?= $i+1 ?></legend>
<label>Indicador<select name="<?= $field ?>[key]"><option value="">Seleccionar</option>
<?php foreach(AdvisorMeeting::METRICS as $key=>$label):$manual=in_array($key,AdvisorMeeting::MANUAL,true);$val=$dev['values'][$key]??null;?>
<option value="<?= $key ?>" <?= ($goal['key']??'')===$key?'selected':'' ?> <?= !$manual&&!isset($val)?'disabled':'' ?>><?= $h($label.($manual?'':' · Base '.($val??'pendiente'))) ?></option>
<?php endforeach ?></select></label>
<label>Base solo si es manual<input type="number" min="0" step="any" name="<?= $field ?>[base]" value="<?= $h($goal['base']??'') ?>"></label>
<label>Meta<input type="number" min="0" step="any" name="<?= $field ?>[target]" value="<?= $h($goal['target']??'') ?>"></label>
<label>Responsable<input maxlength="80" name="<?= $field ?>[owner]" value="<?= $h($goal['owner']??'') ?>"></label>
<label>Fecha de revisión<input type="date" name="<?= $field ?>[date]" value="<?= $h($goal['date']??'') ?>"></label>
<label>Acción y evidencia<textarea maxlength="400" name="<?= $field ?>[action]"><?= $h($goal['action']??'') ?></textarea></label></fieldset>
<?php endfor ?>
<script>
const meetingForm=document.getElementById('reunion');
let editedMeeting=false;
meetingForm.oninput=()=>editedMeeting=true;
meetingForm.onsubmit=()=>editedMeeting=false;
window.addEventListener('beforeunload',event=>{if(editedMeeting){event.preventDefault();event.returnValue=''}});
</script>
