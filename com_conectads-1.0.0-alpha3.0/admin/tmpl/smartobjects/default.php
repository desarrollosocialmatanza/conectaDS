<?php
\defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
$wa = $this->document->getWebAssetManager();
$wa->useStyle('com_circularchat.dashboard')->useScript('com_circularchat.dashboard');
$p = $this->profile ?? [];
$h = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$assignedProfiles = [];
foreach (($this->profiles ?? []) as $assignedProfile) {
  $assignedProfiles[(string) $assignedProfile['provider_key']] = $assignedProfile;
}
$currentProfileId = (int) ($p['id'] ?? 0);
$fieldSelect = static function(string $name,string $label,string $value,array $elements) use($h): string {
  $html='<div class="col-lg-4"><label class="form-label" for="'.$h($name).'">'.$h($label).'</label><select class="form-select cds-field-select" id="'.$h($name).'" name="'.$h($name).'" data-current="'.$h($value).'"><option value="">— Sin asignar —</option></select></div>';
  return $html;
};
?>
<div class="container-fluid conectads-smartobjects">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4"><div><h1 class="mb-1">Smart Objects</h1><p class="lead mb-0">Perfiles configurables para compartir registros contextuales de Fabrik.</p></div><div class="d-flex gap-2"><?php if ($this->profile): ?><a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_circularchat&view=smartobjects'); ?>">Cancelar edición</a><?php endif; ?><a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_circularchat'); ?>">Volver al panel</a></div></div>
  <div class="alert alert-info"><strong>ConectaDS 0.9.3.3.</strong> Smart Objects configurables con detección de listas y elementos Fabrik y tarjetas dinámicas en conversaciones.</div>
  <?php if ($this->fabrikNotice): ?><div class="alert alert-warning"><?php echo $h($this->fabrikNotice); ?> Se mantiene disponible la carga manual.</div><?php endif; ?>
  <div class="card mb-4"><div class="card-header"><strong><?php echo $this->profile ? 'Editar perfil' : 'Nuevo perfil'; ?></strong></div><div class="card-body">
    <form action="<?php echo Route::_('index.php?option=com_circularchat&task=display.saveProfile'); ?>" method="post">
      <input type="hidden" name="id" value="<?php echo (int) ($p['id'] ?? 0); ?>">
      <div class="row g-3">
        <div class="col-lg-5"><label class="form-label" for="profile-title">Nombre del perfil *</label><input class="form-control" id="profile-title" name="title" required maxlength="190" value="<?php echo $h($p['title'] ?? ''); ?>" placeholder="Ej.: Registro PRI"></div>
        <div class="col-lg-2"><label class="form-label" for="profile-provider">Proveedor</label><select class="form-select" id="profile-provider" name="provider"><option value="fabrik" selected>Fabrik</option></select></div>
        <div class="col-lg-5"><label class="form-label" for="profile-key">Lista Fabrik *</label>
          <select class="form-select" id="profile-key" name="provider_key" required data-current="<?php echo $h($p['provider_key'] ?? ''); ?>">
            <option value="">— Seleccionar lista —</option>
            <?php foreach ($this->fabrikLists as $list):
              $listKey = (string) $list['id'];
              $assigned = $assignedProfiles[$listKey] ?? null;
              $isCurrent = $assigned && (int) $assigned['id'] === $currentProfileId;
              $isUnavailable = $assigned && !$isCurrent;
              $optionLabel = $list['label'].' · Lista '.$list['id'].' · '.$list['db_table_name'];
              if ($isUnavailable) { $optionLabel .= ' · ya vinculada a '.$assigned['title']; }
            ?><option value="<?php echo (int)$list['id']; ?>" <?php echo (string)($p['provider_key']??'')===$listKey?'selected':''; ?> <?php echo $isUnavailable?'disabled':''; ?>><?php echo $h($optionLabel); ?></option><?php endforeach; ?>
            <?php if (!$this->fabrikLists && !empty($p['provider_key'])): ?><option selected value="<?php echo $h($p['provider_key']); ?>"><?php echo $h($p['provider_key']); ?></option><?php endif; ?>
          </select><div class="form-text">Cada lista admite un solo perfil. Las listas ya vinculadas aparecen deshabilitadas.</div>
        </div>
        <?php echo $fieldSelect('primary_field','Campo principal',(string)($p['primary_field']??''),[]); ?>
        <?php echo $fieldSelect('secondary_field','Campo secundario',(string)($p['secondary_field']??''),[]); ?>
        <?php echo $fieldSelect('tertiary_field','Campo terciario',(string)($p['tertiary_field']??''),[]); ?>
        <?php echo $fieldSelect('status_field','Campo de estado',(string)($p['status_field']??''),[]); ?>
        <?php echo $fieldSelect('description_field','Campo de descripción',(string)($p['description_field']??''),[]); ?>
        <div class="col-lg-4"><label class="form-label" for="profile-icon">Icono o emoji</label><input class="form-control" id="profile-icon" name="icon" maxlength="100" value="<?php echo $h($p['icon'] ?? 'ⓓ'); ?>" placeholder="ⓓ"></div>
        <div class="col-lg-3"><label class="form-label" for="profile-color">Color</label><input class="form-control" type="color" id="profile-color" name="color" value="<?php echo $h(($p['color'] ?? '') ?: '#245784'); ?>"></div>
        <div class="col-lg-3"><label class="form-label" for="button-text">Texto del botón</label><input class="form-control" id="button-text" name="button_text" maxlength="100" value="<?php echo $h(($p['button_text'] ?? '') ?: 'Ver registro'); ?>"></div>
        <div class="col-lg-2"><label class="form-label" for="profile-ordering">Orden</label><input class="form-control" type="number" min="0" id="profile-ordering" name="ordering" value="<?php echo (int) ($p['ordering'] ?? 0); ?>"></div>
        <div class="col-lg-1 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="profile-enabled" name="enabled" value="1" <?php echo !isset($p['enabled']) || (int) $p['enabled'] === 1 ? 'checked' : ''; ?>><label class="form-check-label" for="profile-enabled">Activo</label></div></div>
        <div class="col-lg-7"><div class="card bg-light h-100"><div class="card-body"><small class="text-muted d-block mb-2">Vista previa</small><div id="cds-preview" class="p-3 bg-white border rounded"><div class="d-flex gap-3"><div id="cds-preview-icon" style="font-size:2rem">ⓓ</div><div><strong id="cds-preview-title">Registro compartido</strong><div id="cds-preview-primary">Campo principal</div><small id="cds-preview-secondary" class="text-muted">Campo secundario</small><div><span id="cds-preview-status" class="badge bg-secondary mt-2">Estado</span></div><small id="cds-preview-description" class="d-block mt-2">Descripción</small><span id="cds-preview-button" class="btn btn-sm btn-primary mt-2">Ver registro</span></div></div></div></div></div></div>
      </div>
      <div class="mt-4"><button class="btn btn-primary" type="submit"><?php echo $this->profile ? 'Guardar cambios' : 'Crear perfil'; ?></button></div><?php echo HTMLHelper::_('form.token'); ?>
    </form>
  </div></div>
  <div class="card"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><div><strong>Perfiles registrados</strong><div class="small text-muted">Buscá y filtrá perfiles sin recargar la página.</div></div></div><div class="card-body">
  <?php if (!$this->profiles): ?><div class="p-4 text-muted">Todavía no hay perfiles Smart Object configurados.</div><?php else: ?><div data-cds-table><div class="dashboard-toolbar"><div class="search-wrap"><input class="form-control" type="search" data-cds-search placeholder="Buscar por nombre, lista o campo…" aria-label="Buscar perfiles"></div><select class="form-select w-auto" data-cds-status aria-label="Filtrar por estado"><option value="all">Todos</option><option value="activo">Activos</option><option value="inactivo">Inactivos</option></select><select class="form-select w-auto" data-cds-page-size><option value="10" selected>10 por página</option><option value="20">20 por página</option><option value="50">50 por página</option></select></div><div class="table-responsive"><table class="table table-striped mb-0 align-middle"><thead><tr><th>Orden</th><th>Nombre</th><th>Proveedor</th><th>Lista</th><th>Campos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
  <?php foreach ($this->profiles as $profile): ?><tr data-status="<?php echo (int)$profile['enabled']?'activo':'inactivo'; ?>"><td><?php echo (int)$profile['ordering']; ?></td><td><strong><?php echo $h($profile['title']); ?></strong></td><td>Fabrik</td><td><code><?php echo $h($profile['provider_key']); ?></code></td><td class="small text-muted">Principal: <?php echo $h($profile['primary_field'] ?: '—'); ?><br>Estado: <?php echo $h($profile['status_field'] ?: '—'); ?></td><td><form class="d-inline" action="<?php echo Route::_('index.php?option=com_circularchat&task=display.toggleProfile'); ?>" method="post"><input type="hidden" name="id" value="<?php echo (int)$profile['id']; ?>"><button class="btn btn-link p-0 text-decoration-none" type="submit"><?php echo (int)$profile['enabled']?'<span class="badge bg-success">Activo</span>':'<span class="badge bg-secondary">Inactivo</span>'; ?></button><?php echo HTMLHelper::_('form.token'); ?></form></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_circularchat&view=smartobjects&edit='.(int)$profile['id']); ?>">Editar</a> <form class="d-inline" action="<?php echo Route::_('index.php?option=com_circularchat&task=display.deleteProfile'); ?>" method="post"><input type="hidden" name="id" value="<?php echo (int)$profile['id']; ?>"><button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('¿Eliminar este perfil Smart Object?');">Eliminar</button><?php echo HTMLHelper::_('form.token'); ?></form></td></tr><?php endforeach; ?>
  </tbody></table></div><div class="cds-empty-filter" data-cds-empty hidden>No se encontraron perfiles con esos filtros.</div><div class="cds-pagination"><small class="text-muted" data-cds-page-info></small><div class="cds-pagination-controls"><button type="button" class="btn btn-sm btn-outline-secondary" data-cds-prev>Anterior</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cds-next>Siguiente</button></div></div></div><?php endif; ?></div></div>
</div>
<script>
(() => {
 const elements=<?php echo json_encode($this->fabrikElements, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;
 const list=document.getElementById('profile-key'); const fields=[...document.querySelectorAll('.cds-field-select')];
 const fill=()=>{const rows=elements[String(list.value)]||[];fields.forEach(sel=>{const current=sel.dataset.current||sel.value;sel.innerHTML='<option value="">— Sin asignar —</option>'+rows.map(e=>`<option value="${String(e.value).replace(/"/g,'&quot;')}">${e.label} · ${e.value}</option>`).join('');if(current)sel.value=current;}); updatePreview();};
 const val=(id,fallback)=>{const e=document.getElementById(id);return e&&e.value?e.options&&e.selectedIndex>=0?(e.options[e.selectedIndex].text.split(' · ')[0]||e.value):e.value:fallback};
 const updatePreview=()=>{document.getElementById('cds-preview-title').textContent=document.getElementById('profile-title').value||'Registro compartido';document.getElementById('cds-preview-icon').textContent=document.getElementById('profile-icon').value||'ⓓ';document.getElementById('cds-preview-icon').style.color=document.getElementById('profile-color').value||'#245784';document.getElementById('cds-preview-primary').textContent=val('primary_field','Campo principal');document.getElementById('cds-preview-secondary').textContent=val('secondary_field','Campo secundario');document.getElementById('cds-preview-status').textContent=val('status_field','Estado');document.getElementById('cds-preview-description').textContent=val('description_field','Descripción');document.getElementById('cds-preview-button').textContent=document.getElementById('button-text').value||'Ver registro';};
 list.addEventListener('change',()=>{fields.forEach(s=>s.dataset.current='');fill();});document.querySelector('form').addEventListener('input',updatePreview);fill();
})();
</script>
