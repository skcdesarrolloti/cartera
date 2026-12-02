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
<a class="menu-link main" href="<?php echo htmlspecialchars($menuHref('/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" style="border:1px solid #bad5ef;background:#ffffff18;margin:14px 0 18px;text-align:center" title="Finalizar la sesión y volver al ingreso">Cerrar sesión</a>
<?php foreach ($sidebarSections as $section): ?>
  <div class="menu-section mb-2">
    <div class="menu-section-title"><?php echo htmlspecialchars((string)$section['title']); ?></div>
    <?php foreach ((array)$section['entries'] as $entry): ?>
      <?php if (($entry['kind'] ?? '') === 'label'): ?>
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