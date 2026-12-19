<?php

declare(strict_types=1);

$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = str_ends_with($basePath, '/admin') ? substr($basePath, 0, -6) : $basePath;
$basePath = $basePath === '.' ? '' : $basePath;
$menuHref = static function (string $href) use ($basePath): string {
  if ($href === '' || $href === '#' || preg_match('/^(https?:)?\/\//i', $href) === 1) {
    return $href;
  }
  if (str_starts_with($href, '/')) {
    return ($basePath !== '' ? $basePath : '') . $href;
  }
  return $href;
};

?>
<style>
  .budget-menu-group{margin:0 0 12px 12px;border-left:1px solid #ffffff55;padding-left:8px}
  .budget-menu-group>.menu-link{font-size:13px;font-weight:700}
  .budget-menu-group .budget-menu-children{margin-left:10px}
  .budget-menu-group .budget-menu-children .menu-link{font-size:12px;line-height:1.5;font-weight:500}
  .budget-menu-group .menu-link[aria-current]{background:#ffffff25;box-shadow:inset 3px 0 #86d8ca}
  .skc-tree,.skc-tree details{background:transparent;border:0;padding:0;margin:0;color:inherit}
  .skc-tree summary,.skc-tree details[open]>summary{cursor:pointer;color:inherit;font:inherit;font-size:14px;font-weight:600;padding:8px;margin:0;white-space:normal}
  .skc-tree details{margin-left:9px;padding-left:5px;border-left:1px solid #ffffff40}
  .skc-tree details summary{font-size:13px}
  .skc-tree summary:hover,.skc-tree a[aria-current]{background:#ffffff20;border-radius:6px}
  .skc-tree .menu-link,.skc-tree .planned{display:block;padding:7px 6px 7px 16px;font-size:13px;white-space:normal}
  .skc-tree .planned{color:#c8d9e7}
</style>
<a class="menu-link main" href="<?php echo htmlspecialchars($menuHref('/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="border:1px solid #bad5ef;background:#ffffff18;margin:14px 0 18px;text-align:center" title="Finalizar la sesión y volver al ingreso">Cerrar sesión</a>
<?php foreach ($sidebarSections as $section): ?>
  <div class="menu-section mb-2">
    <div class="menu-section-title"><?php echo htmlspecialchars((string)$section['title']); ?></div>
    <?php foreach ((array)$section['entries'] as $entry): ?>
      <?php if (($entry['kind'] ?? '') === 'intelligence'): ?>
        <?php
        $insideDemand=str_ends_with((string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/objetivos-estrategicos/demanda');
        $priceView=in_array($_GET['view']??'',['precios','cotizados'],true);
        ?>
        <details class="skc-tree" <?= $insideDemand?'open':'' ?>>
          <summary><?= htmlspecialchars($entry['label']) ?></summary>
          <?php foreach($entry['entries'] as $groupIndex=>$branch): ?>
          <details <?= $insideDemand&&$groupIndex===0?'open':'' ?>>
            <summary><?= htmlspecialchars($branch['label']) ?></summary>
            <?php foreach($branch['entries']??[] as $childIndex=>$leaf):
                $destination=$menuHref($leaf['href']);
                if($insideDemand&&$groupIndex===0){
                    $destination.='&'.http_build_query(array_intersect_key($_GET,array_flip(['advisor','month','year'])));
                } ?>
              <a class="menu-link sub" href="<?= htmlspecialchars($destination) ?>" <?= $insideDemand&&$groupIndex===0&&$childIndex===(int)$priceView?'aria-current="page"':'' ?>><?= htmlspecialchars($leaf['label']) ?></a>
            <?php endforeach ?>
            <?php if(!empty($branch['planned'])): ?><span class="planned">Próximamente</span>
            <?php foreach($branch['planned'] as $future): ?><span class="planned"><?= htmlspecialchars($future) ?></span><?php endforeach; endif ?>
          </details>
          <?php endforeach ?>
        </details>
      <?php elseif (($entry['kind'] ?? '') === 'group'): ?>
        <?php $currentMenuPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH); ?>
        <div class="budget-menu-group" role="group" aria-label="<?php echo htmlspecialchars((string)$entry['label'], ENT_QUOTES, 'UTF-8'); ?>">
          <?php $groupHref = $menuHref((string)$entry['href']); ?>
          <a class="menu-link sub" href="<?php echo htmlspecialchars($groupHref, ENT_QUOTES, 'UTF-8'); ?>" <?php if ($currentMenuPath === parse_url($groupHref, PHP_URL_PATH)) echo 'aria-current="page"'; ?>><?php echo htmlspecialchars((string)$entry['label'], ENT_QUOTES, 'UTF-8'); ?></a>
          <div class="budget-menu-children">
            <?php foreach ($entry['entries'] as $child): $childHref = $menuHref((string)$child['href']); ?>
              <?php $childPath = (string)parse_url($childHref, PHP_URL_PATH); ?>
              <a class="menu-link sub" href="<?php echo htmlspecialchars($childHref, ENT_QUOTES, 'UTF-8'); ?>" <?php if ($currentMenuPath === $childPath) echo 'aria-current="page"'; elseif (is_string($currentMenuPath) && str_starts_with($currentMenuPath, $childPath . '/')) echo 'aria-current="location"'; ?>><?php echo htmlspecialchars((string)$child['label'], ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (($entry['kind'] ?? '') === 'label'): ?>
        <div class="submenu-label"><?php echo htmlspecialchars((string)($entry['label'] ?? '')); ?></div>
      <?php else: ?>
        <?php $variant = (string)($entry['variant'] ?? 'sub'); ?>
        <?php $active = !empty($entry['active']) ? ' active' : ''; ?>
        <?php $href = $menuHref((string)($entry['href'] ?? '#')); ?>
        <a class="menu-link <?php echo htmlspecialchars($variant . $active); ?>" href="<?php echo htmlspecialchars($href); ?>">
          <?php echo htmlspecialchars((string)($entry['label'] ?? '')); ?>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
