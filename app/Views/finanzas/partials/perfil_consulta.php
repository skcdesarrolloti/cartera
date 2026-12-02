<?php
// Etiqueta el informe ya calculado; no confunde una selección pendiente con sus cifras.
$profileNoticeProfile=($selectedIncomeProfile??'niif')==='gerencial'?'gerencial':'niif';
$profileNoticeMonths=[1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
$profileNoticeMonth=isset($selectedMonth)?max(1,min(12,(int)$selectedMonth)):null;
$profileNoticePeriod=($profileNoticeMonth!==null?$profileNoticeMonths[$profileNoticeMonth].' ':'Año ').(int)($selectedYear??date('Y'));
if(($selectedModule??'')==='notas')$profileNoticePeriod='T'.(int)ceil($profileNoticeMonth/3).' · cierre '.$profileNoticePeriod;
$profileNoticeEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<div class="mt-2 rounded border-start border-4 p-2" data-profile-consultation="<?php echo $profileNoticeProfile; ?>" data-profile-period="<?php echo $profileNoticeEscape($profileNoticePeriod); ?>" style="background:<?php echo $profileNoticeProfile==='niif'?'#eaf2ff':'#e6f4ef'; ?>;border-color:<?php echo $profileNoticeProfile==='niif'?'#1558b0':'#116149'; ?>!important;color:<?php echo $profileNoticeProfile==='niif'?'#123f7a':'#104d3a'; ?>">
  <div class="small">Informe mostrado</div>
  <strong class="d-block fs-5"><?php echo $profileNoticeProfile==='niif'?'NIIF':'GERENCIAL'; ?></strong>
  <strong class="d-block"><?php echo $profileNoticeEscape($profileNoticePeriod); ?></strong>
  <small class="d-block"><?php echo $profileNoticeProfile==='niif'?'Presentación contable / externa':'Análisis para socios y gestión'; ?></small>
  <div data-profile-pending hidden class="fw-semibold mt-2" role="status" aria-live="polite"></div>
</div>
<script>
(function(){const notice=document.currentScript.previousElementSibling,form=notice.closest('form');if(!form)return;const names=['income_profile','anio','mes','notas_trimestre'];const controls=Array.from(form.elements).filter(el=>names.includes(el.name)&&el.type!=='hidden');const initial=controls.map(el=>el.value);const pending=notice.querySelector('[data-profile-pending]');function check(){const changed=controls.some((el,i)=>el.value!==initial[i]);pending.hidden=!changed;const action=form.querySelector('button[type="submit"],button:not([type])')?.textContent.trim()||'Consultar';pending.textContent=changed?'Selección pendiente: pulsa '+action+'. Las cifras aún corresponden al informe indicado arriba.':'';}controls.forEach(el=>el.addEventListener('change',check));})();
</script>
