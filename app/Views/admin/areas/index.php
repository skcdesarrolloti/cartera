<?php

declare(strict_types=1);

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$isEditing = is_array($editingArea);
$editId = $isEditing ? (int)$editingArea['id'] : 0;
$editName = $isEditing ? (string)$editingArea['nombre'] : '';
$basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$basePath = str_ends_with($basePath, '/admin') ? substr($basePath, 0, -6) : $basePath;
$basePath = $basePath === '.' ? '' : $basePath;
$url = static fn(string $path): string => ($basePath !== '' ? $basePath : '') . '/' . ltrim($path, '/');
$adminAreasUrl = $url('admin/areas');
$adminAreasActionUrl = isset($adminAreasActionUrl) && is_string($adminAreasActionUrl) && $adminAreasActionUrl !== ''
  ? $adminAreasActionUrl
  : $url('index.php?open=areas');

?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar areas</title>
  <link rel="icon" href="data:,">
  <link href="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-css'), ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
  <style>
    :root {
      --ink: #0f2f52;
      --side-start: #214f82;
      --side-end: #11345c;
      --panel: #ffffff;
      --line: #d4deec;
      --bg: #edf2f8;
    }

    body {
      background: var(--bg);
      color: var(--ink);
    }

    .page-wrap {
      min-height: 100vh;
    }

    .side {
      background: linear-gradient(180deg, var(--side-start), var(--side-end));
      color: #e6f0ff;
      border-right: 1px solid rgba(255, 255, 255, .15);
      min-height: 100vh;
    }

    .brand {
      font-weight: 800;
      font-size: 1.6rem;
      letter-spacing: .04em;
    }

    .subtitle {
      color: #b9cfee;
      font-weight: 600;
      font-size: .92rem;
    }

    .menu-section-title {
      text-transform: uppercase;
      letter-spacing: .08em;
      font-size: .72rem;
      color: #a9c4e8;
      margin-top: 1rem;
      margin-bottom: .6rem;
      font-weight: 700;
    }

    .submenu-label {
      color: #c9dbf3;
      margin: .5rem 0 .35rem;
      font-size: .8rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .05em;
    }

    .menu-link {
      display: block;
      color: #d7e6fa;
      text-decoration: none;
      border-radius: .72rem;
      padding: .58rem .78rem;
      margin-bottom: .38rem;
      font-size: .95rem;
    }

    .menu-link:hover {
      background: rgba(255, 255, 255, .12);
      color: #fff;
    }

    .menu-link.active {
      background: rgba(12, 39, 70, .9);
      color: #fff;
      font-weight: 700;
    }

    .menu-link.tiny {
      font-size: .86rem;
      padding: .45rem .65rem;
    }

    .menu-link.sub {
      font-size: .92rem;
    }

    .cardx {
      border: 1px solid var(--line);
      border-radius: .9rem;
      box-shadow: 0 8px 20px rgba(15, 47, 82, .06);
      background: var(--panel);
    }

    .content-wrap {
      padding: 1.1rem;
    }

    .table> :not(caption)>*>* {
      white-space: nowrap;
      vertical-align: middle;
    }

    @media (max-width: 991.98px) {
      .side {
        min-height: auto;
      }
    }
  </style>
</head>

<body>
  <div class="container-fluid page-wrap">
    <div class="row g-0">
      <aside class="col-xl-3 col-xxl-2 side p-3">
        <div class="mb-4">
          <div class="brand">SKC</div>
          <div class="subtitle">Dashboard financiero</div>
        </div>
        <?php require dirname(__DIR__, 2) . '/dashboard/partials/legacy_sidebar_menu.php'; ?>
      </aside>

      <main class="col-xl-9 col-xxl-10 content-wrap">
        <div class="cardx p-3 p-lg-4 mb-3">
          <h1 class="h4 mb-2">Administrar areas</h1>
          <div class="text-muted">Crea, edita y elimina areas del sistema con validaciones de dependencias.</div>
        </div>

        <?php foreach ($messages as $msg): ?>
          <div class="alert alert-success py-2"><?php echo $h((string)$msg); ?></div>
        <?php endforeach; ?>
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?php echo $h((string)$err); ?></div>
        <?php endforeach; ?>

        <div class="row g-3">
          <div class="col-lg-4">
            <div class="cardx p-3">
              <h2 id="area-form-title" class="h6 mb-3"><?php echo $isEditing ? 'Editar area' : 'Nueva area'; ?></h2>
              <form id="area-main-form" method="post" action="<?php echo $h($adminAreasActionUrl); ?>">
                <input id="area-action-input" type="hidden" name="action" value="<?php echo $isEditing ? 'actualizar_area' : 'crear_area'; ?>">
                <input id="area-id-input" type="hidden" name="area_id" value="<?php echo $isEditing ? (string)$editId : ''; ?>">
                <label class="form-label">Nombre del area</label>
                <input id="area-name-input" class="form-control" type="text" name="area_nombre" maxlength="160" value="<?php echo $h($editName); ?>" required>
                <div class="d-flex gap-2 mt-3">
                  <button id="area-submit-btn" class="btn btn-primary"><?php echo $isEditing ? 'Actualizar' : 'Crear'; ?></button>
                  <button id="area-cancel-btn" type="button" class="btn btn-outline-secondary <?php echo $isEditing ? '' : 'd-none'; ?>">Cancelar</button>
                </div>
              </form>
            </div>
          </div>

          <div class="col-lg-8">
            <div class="cardx p-3">
              <h2 class="h6 mb-3">Listado de areas</h2>
              <div class="table-responsive">
                <table class="table table-sm table-striped">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Nombre</th>
                      <th>Estado</th>
                      <th class="text-end">Acciones</th>
                    </tr>
                  </thead>
                  <tbody id="areas-table-body">
                    <?php foreach ($areas as $area): ?>
                      <?php $isActive = (int)($area['activo'] ?? 1) === 1; ?>
                      <tr>
                        <td><?php echo (int)$area['id']; ?></td>
                        <td><?php echo $h((string)$area['nombre']); ?></td>
                        <td>
                          <span class="badge <?php echo $isActive ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                            <?php echo $isActive ? 'Activa' : 'Inactiva'; ?>
                          </span>
                        </td>
                        <td class="text-end">
                          <button type="button" class="btn btn-sm btn-outline-primary js-edit-area-btn" data-area-id="<?php echo (int)$area['id']; ?>" data-area-name="<?php echo $h((string)$area['nombre']); ?>">Editar</button>
                          <form method="post" action="<?php echo $h($adminAreasActionUrl); ?>" class="d-inline js-toggle-active-form" data-area-name="<?php echo $h((string)$area['nombre']); ?>" data-area-state="<?php echo $isActive ? 'active' : 'inactive'; ?>">
                            <input type="hidden" name="action" value="<?php echo $isActive ? 'desactivar_area' : 'activar_area'; ?>">
                            <input type="hidden" name="area_id" value="<?php echo (int)$area['id']; ?>">
                            <button class="btn btn-sm <?php echo $isActive ? 'btn-outline-warning' : 'btn-outline-success'; ?>">
                              <?php echo $isActive ? 'Desactivar' : 'Activar'; ?>
                            </button>
                          </form>
                          <form method="post" action="<?php echo $h($adminAreasActionUrl); ?>" class="d-inline js-delete-area-form" data-area-name="<?php echo $h((string)$area['nombre']); ?>">
                            <input type="hidden" name="action" value="eliminar_area">
                            <input type="hidden" name="area_id" value="<?php echo (int)$area['id']; ?>">
                            <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if ($areas === []): ?>
                      <tr>
                        <td colspan="4" class="text-muted">No hay areas registradas todavia.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('sweetalert-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script src="<?php echo htmlspecialchars(\App\Support\LocalFinancialAssets::url('bootstrap-js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
  <script>
    const adminAreasUrl = <?php echo json_encode($adminAreasUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const adminAreasActionUrl = <?php echo json_encode($adminAreasActionUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const areaMainForm = document.getElementById('area-main-form');
    const areasTableBody = document.getElementById('areas-table-body');
    const areaFormTitle = document.getElementById('area-form-title');
    const areaActionInput = document.getElementById('area-action-input');
    const areaIdInput = document.getElementById('area-id-input');
    const areaNameInput = document.getElementById('area-name-input');
    const areaSubmitBtn = document.getElementById('area-submit-btn');
    const areaCancelBtn = document.getElementById('area-cancel-btn');

    const escapeHtml = (value) => String(value)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#39;');

    const setCreateMode = () => {
      areaFormTitle.textContent = 'Nueva area';
      areaActionInput.value = 'crear_area';
      areaIdInput.value = '';
      areaNameInput.value = '';
      areaSubmitBtn.textContent = 'Crear';
      areaCancelBtn.classList.add('d-none');
      areaNameInput.focus();
    };

    const setEditMode = (id, name) => {
      areaFormTitle.textContent = 'Editar area';
      areaActionInput.value = 'actualizar_area';
      areaIdInput.value = String(Number(id));
      areaNameInput.value = name;
      areaSubmitBtn.textContent = 'Actualizar';
      areaCancelBtn.classList.remove('d-none');
      areaNameInput.focus();
    };

    const buildDeleteForm = (area) => {
      const areaName = escapeHtml(area.nombre);
      return `
        <form method="post" action="${adminAreasActionUrl}" class="d-inline js-delete-area-form" data-area-name="${areaName}">
          <input type="hidden" name="action" value="eliminar_area">
          <input type="hidden" name="area_id" value="${Number(area.id)}">
          <button class="btn btn-sm btn-outline-danger">Eliminar</button>
        </form>
      `;
    };

    const buildToggleForm = (area) => {
      const areaName = escapeHtml(area.nombre);
      const isActive = Number(area.activo || 0) === 1;
      const action = isActive ? 'desactivar_area' : 'activar_area';
      const btnClass = isActive ? 'btn-outline-warning' : 'btn-outline-success';
      const label = isActive ? 'Desactivar' : 'Activar';
      const state = isActive ? 'active' : 'inactive';
      return `
        <form method="post" action="${adminAreasActionUrl}" class="d-inline js-toggle-active-form" data-area-name="${areaName}" data-area-state="${state}">
          <input type="hidden" name="action" value="${action}">
          <input type="hidden" name="area_id" value="${Number(area.id)}">
          <button class="btn btn-sm ${btnClass}">${label}</button>
        </form>
      `;
    };

    const buildStatusBadge = (area) => {
      const isActive = Number(area.activo || 0) === 1;
      const cls = isActive ? 'text-bg-success' : 'text-bg-secondary';
      const label = isActive ? 'Activa' : 'Inactiva';
      return `<span class="badge ${cls}">${label}</span>`;
    };

    const buildEditButton = (area) => {
      const areaName = escapeHtml(area.nombre);
      return `<button type="button" class="btn btn-sm btn-outline-primary js-edit-area-btn" data-area-id="${Number(area.id)}" data-area-name="${areaName}">Editar</button>`;
    };

    const renderAreas = (areas) => {
      if (!Array.isArray(areas) || areas.length === 0) {
        areasTableBody.innerHTML = '<tr><td colspan="4" class="text-muted">No hay areas registradas todavia.</td></tr>';
        return;
      }
      areasTableBody.innerHTML = areas.map((area) => `
        <tr>
          <td>${Number(area.id)}</td>
          <td>${escapeHtml(area.nombre)}</td>
          <td>${buildStatusBadge(area)}</td>
          <td class="text-end">
            ${buildEditButton(area)}
            ${buildToggleForm(area)}
            ${buildDeleteForm(area)}
          </td>
        </tr>
      `).join('');
    };

    const resolveActionUrl = (form) => {
      const attrAction = form.getAttribute('action');
      if (typeof attrAction === 'string' && attrAction.trim() !== '' && !attrAction.includes('[object')) {
        return attrAction;
      }
      if (typeof form.action === 'string' && form.action.trim() !== '' && !form.action.includes('[object')) {
        return form.action;
      }
      return adminAreasActionUrl;
    };

    const postAjax = async (form) => {
      const formAction = resolveActionUrl(form);
      const response = await fetch(formAction, {
        method: 'POST',
        body: new FormData(form),
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      });
      const bodyText = await response.text();
      let payload = null;
      try {
        payload = JSON.parse(bodyText);
      } catch (error) {
        const compact = bodyText.replace(/\s+/g, ' ').trim().slice(0, 180);
        throw new Error(compact !== '' ? compact : 'La respuesta del servidor no es JSON valido.');
      }
      if (!response.ok || !payload.ok) {
        throw new Error(payload.error || 'No fue posible procesar la solicitud.');
      }
      return payload;
    };

    areaMainForm?.addEventListener('submit', async (event) => {
      event.preventDefault();
      try {
        const payload = await postAjax(areaMainForm);
        renderAreas(payload.areas || []);
        setCreateMode();
        await Swal.fire({
          icon: 'success',
          title: 'Listo',
          text: payload.message || 'Operacion realizada correctamente.'
        });
      } catch (error) {
        await Swal.fire({
          icon: 'error',
          title: 'No se pudo guardar',
          text: error instanceof Error ? error.message : 'Ocurrio un error inesperado.'
        });
      }
    });

    areaCancelBtn?.addEventListener('click', () => {
      setCreateMode();
    });

    document.addEventListener('click', (event) => {
      const button = event.target;
      if (!(button instanceof HTMLElement) || !button.classList.contains('js-edit-area-btn')) {
        return;
      }
      const areaId = Number(button.dataset.areaId || 0);
      const areaName = button.dataset.areaName || '';
      if (areaId <= 0) {
        return;
      }
      setEditMode(areaId, areaName);
    });

    document.addEventListener('submit', async (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-delete-area-form')) {
        return;
      }
      event.preventDefault();
      const areaName = form.dataset.areaName || 'esta area';
      const confirmation = await Swal.fire({
        icon: 'warning',
        title: 'Eliminar area',
        text: `¿Seguro que deseas eliminar ${areaName}?`,
        showCancelButton: true,
        confirmButtonText: 'Si, eliminar',
        cancelButtonText: 'Cancelar'
      });
      if (!confirmation.isConfirmed) {
        return;
      }
      try {
        const payload = await postAjax(form);
        renderAreas(payload.areas || []);
        if (String(form.querySelector('input[name="area_id"]')?.value || '') === areaIdInput.value) {
          setCreateMode();
        }
        await Swal.fire({
          icon: 'success',
          title: 'Area eliminada',
          text: payload.message || 'La area fue eliminada correctamente.'
        });
      } catch (error) {
        await Swal.fire({
          icon: 'error',
          title: 'No se pudo eliminar',
          text: error instanceof Error ? error.message : 'Ocurrio un error inesperado.'
        });
      }
    });

    document.addEventListener('submit', async (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-toggle-active-form')) {
        return;
      }
      event.preventDefault();
      const areaName = form.dataset.areaName || 'esta area';
      const currentState = form.dataset.areaState || 'active';
      const turningOn = currentState === 'inactive';
      const confirmation = await Swal.fire({
        icon: 'question',
        title: turningOn ? 'Activar area' : 'Desactivar area',
        text: turningOn ?
          `¿Deseas activar ${areaName} para mostrarla en el dashboard?` :
          `¿Deseas desactivar ${areaName} para ocultarla del dashboard?`,
        showCancelButton: true,
        confirmButtonText: turningOn ? 'Si, activar' : 'Si, desactivar',
        cancelButtonText: 'Cancelar'
      });
      if (!confirmation.isConfirmed) {
        return;
      }
      try {
        const payload = await postAjax(form);
        renderAreas(payload.areas || []);
        await Swal.fire({
          icon: 'success',
          title: turningOn ? 'Area activada' : 'Area desactivada',
          text: payload.message || 'Operacion realizada correctamente.'
        });
      } catch (error) {
        await Swal.fire({
          icon: 'error',
          title: 'No se pudo actualizar',
          text: error instanceof Error ? error.message : 'Ocurrio un error inesperado.'
        });
      }
    });

    if (!areaIdInput.value) {
      setCreateMode();
    }
  </script>
</body>

</html>