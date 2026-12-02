<?php foreach($roadmap as$historyKey=>$historyStep): if(!isset($version['content']['status_'.$historyKey]))continue; ?>
<details><summary><?php echo $h($historyStep['title'].' · '.$version['content']['status_'.$historyKey]); ?></summary><p><?php echo $h($version['content']['owner_'.$historyKey]?:'Responsable pendiente'); ?></p><p style="white-space:pre-wrap"><?php echo $h($version['content']['support_'.$historyKey]); ?></p><?php if(isset($version['content']['chapter_'.$historyKey])): ?><p style="white-space:pre-wrap"><?php echo $h($version['content']['chapter_'.$historyKey]); ?></p><?php endif; ?></details>
<?php endforeach; ?>

<?php foreach($draftService->companyFields() as$field=>$label): if(trim((string)($version['content'][$field]??''))==='')continue; ?><h3 class="h6"><?php echo $h($label); ?></h3><p style="white-space:pre-wrap"><?php echo $h($version['content'][$field]); ?></p><?php endforeach; ?>
