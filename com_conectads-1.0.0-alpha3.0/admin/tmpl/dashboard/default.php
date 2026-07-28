<?php
\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

$wa = $this->document->getWebAssetManager();
$wa->useStyle('com_circularchat.dashboard')->useScript('com_circularchat.dashboard');

$statusMap = [];
foreach ($this->statusMetrics as $metric) {
    $statusMap[$metric['key']] = $metric;
}
$attentionLabels = [
    'attention' => '⚠️ Requiere atención',
    'pending' => '⏳ Pendiente',
    'question' => '❓ Requiere aclaración',
    'review' => '👀 En revisión',
    'progress' => '🔄 En proceso',
];
?>
<style>
.conectads-dashboard .metric-card{height:100%;border:0;box-shadow:0 2px 12px rgba(0,0,0,.07)}
.conectads-dashboard .metric-label{font-size:.82rem;text-transform:uppercase;letter-spacing:.04em;color:#667085}
.conectads-dashboard .metric-value{font-size:2rem;font-weight:700;line-height:1.15}
.conectads-dashboard .version-card{background:linear-gradient(135deg,#f4f8ff,#fff);border-left:4px solid var(--template-link-color,#2a69b8)}
.conectads-dashboard .status-card{border:1px solid #e8eaed;border-radius:.65rem;padding:1rem;height:100%;background:#fff}
.conectads-dashboard .status-icon{font-size:1.45rem}.conectads-dashboard .status-total{font-size:1.65rem;font-weight:700}
.conectads-dashboard .activity-chart{display:flex;align-items:flex-end;gap:.65rem;height:190px;padding:1rem 0 .25rem}
.conectads-dashboard .activity-day{display:flex;flex:1;min-width:38px;height:100%;flex-direction:column;justify-content:flex-end;align-items:center;gap:.35rem}
.conectads-dashboard .activity-bar-wrap{height:125px;width:100%;display:flex;align-items:flex-end;justify-content:center}
.conectads-dashboard .activity-bar{width:min(42px,75%);min-height:3px;border-radius:.35rem .35rem 0 0;background:var(--template-link-color,#2a69b8)}
.conectads-dashboard .activity-count{font-size:.8rem;font-weight:700}.conectads-dashboard .activity-label{font-size:.75rem;color:#667085}
.conectads-dashboard .message-snippet{max-width:430px}.conectads-dashboard .section-anchor{scroll-margin-top:80px}
@media(max-width:767px){.conectads-dashboard .activity-chart{gap:.25rem}.conectads-dashboard .activity-label{font-size:.67rem}}
</style>

<div class="container-fluid conectads-dashboard">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <h1 class="mb-1">ConectaDS</h1>
      <p class="lead mb-0">Panel de métricas y gestión de la mensajería interna.</p>
    </div>
    <div class="card version-card shadow-sm">
      <div class="card-body py-3 px-4">
        <div class="metric-label">Versión instalada</div>
        <div class="h3 mb-1">ConectaDS <?php echo htmlspecialchars($this->systemInfo['version']); ?></div>
        <?php if ($this->systemInfo['updated_at']): ?>
          <small class="text-muted">Última actualización: <?php echo htmlspecialchars($this->systemInfo['updated_at']); ?></small>
        <?php else: ?>
          <small class="text-muted">Versión informada por el manifiesto de Joomla</small>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="mb-4 d-flex flex-wrap gap-2">
    <a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_circularchat&view=smartobjects'); ?>"><span class="icon-database" aria-hidden="true"></span> Smart Objects</a>
    <a class="btn btn-outline-secondary" href="#estados-rapidos">Estados rápidos</a>
    <a class="btn btn-outline-secondary" href="#seguimiento">Seguimiento</a>
    <a class="btn btn-outline-secondary" href="#gestion">Gestión</a>
  </div>

  <div class="row g-3 mb-4">
    <?php
    $topMetrics = [
      ['messages_today','Mensajes hoy','icon-comments'],
      ['active_users','Usuarios activos (24 h)','icon-users'],
      ['conversations','Conversaciones activas','icon-comment'],
      ['messages','Mensajes totales','icon-envelope'],
      ['smart_objects','Smart Objects compartidos','icon-database'],
      ['attachments','Archivos adjuntos','icon-attachment'],
      ['pins','Mensajes fijados','icon-pin'],
      ['status_total','Estados aplicados','icon-check-circle'],
    ];
    foreach ($topMetrics as [$key,$label,$icon]): ?>
      <div class="col-sm-6 col-xl-3">
        <div class="card metric-card"><div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div><div class="metric-label"><?php echo htmlspecialchars($label); ?></div><div class="metric-value mt-2"><?php echo number_format((int)($this->counts[$key] ?? 0),0,',','.'); ?></div></div>
            <span class="metric-icon"><span class="<?php echo htmlspecialchars($icon); ?> fs-4" aria-hidden="true"></span></span>
          </div>
        </div></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div id="estados-rapidos" class="section-anchor card mb-4"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div><h2 class="h4 mb-1">Estados rápidos</h2><p class="text-muted mb-0">Distribución acumulada de los estados institucionales aplicados.</p></div>
      <span class="badge bg-info text-dark">Datos en tiempo real</span>
    </div>
    <div class="row g-3">
      <?php foreach ($this->statusMetrics as $metric): ?>
        <div class="col-6 col-md-4 col-xl-3"><div class="status-card">
          <div class="d-flex justify-content-between gap-2"><span class="status-icon"><?php echo $metric['icon']; ?></span><span class="status-total"><?php echo number_format((int)$metric['total'],0,',','.'); ?></span></div>
          <div class="mt-2 fw-semibold"><?php echo htmlspecialchars($metric['label']); ?></div>
        </div></div>
      <?php endforeach; ?>
    </div>
  </div></div>

  <div class="row g-4 mb-4">
    <div class="col-xl-5">
      <div class="card h-100"><div class="card-body">
        <h2 class="h4">Actividad de los últimos 7 días</h2>
        <p class="text-muted">Cantidad de mensajes enviados por día.</p>
        <div class="activity-chart" role="img" aria-label="Actividad de mensajes durante los últimos siete días">
          <?php foreach ($this->activity as $day): ?>
            <div class="activity-day" title="<?php echo htmlspecialchars($day['date'] . ': ' . $day['total'] . ' mensajes'); ?>">
              <div class="activity-count"><?php echo (int)$day['total']; ?></div>
              <div class="activity-bar-wrap"><div class="activity-bar" style="height:<?php echo max(3,(int)$day['percent']); ?>%"></div></div>
              <div class="activity-label"><?php echo htmlspecialchars($day['label']); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div></div>
    </div>
    <div id="seguimiento" class="col-xl-7 section-anchor">
      <div class="card h-100"><div class="card-body">
        <h2 class="h4">Seguimiento operativo reciente</h2>
        <p class="text-muted">Últimos mensajes marcados como pendientes, en revisión, en proceso o que requieren intervención.</p>
        <?php if (!$this->attentionItems): ?>
          <div class="alert alert-light border mb-0">No hay estados operativos recientes para mostrar.</div>
        <?php else: ?>
          <div class="table-responsive"><table class="table table-hover align-middle">
            <thead><tr><th>Estado</th><th>Conversación y mensaje</th><th>Marcado por</th><th>Fecha</th></tr></thead>
            <tbody><?php foreach ($this->attentionItems as $item): ?>
              <tr>
                <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($attentionLabels[$item['status']] ?? $item['status']); ?></span></td>
                <td class="message-snippet"><strong><?php echo htmlspecialchars((string)$item['conversation_title']); ?></strong><br><small><?php echo htmlspecialchars(mb_strimwidth(trim((string)$item['message']),0,125,'…')); ?></small><br><small class="text-muted">Autor: <?php echo htmlspecialchars((string)$item['author_name']); ?> · Mensaje #<?php echo (int)$item['message_id']; ?></small></td>
                <td><?php echo htmlspecialchars((string)$item['status_user']); ?></td>
                <td><small><?php echo htmlspecialchars((string)$item['status_created_at']); ?></small></td>
              </tr>
            <?php endforeach; ?></tbody>
          </table></div>
        <?php endif; ?>
      </div></div>
    </div>
  </div>

  <div id="gestion" class="section-anchor row g-4 mb-4">
    <div class="col-lg-5">
      <div class="card"><div class="card-body">
        <h2 class="h4">Publicar comunicado institucional</h2>
        <p class="text-muted">Se mostrará en ConectaDS hasta que cada destinatario marque “Entendido”.</p>
        <form action="<?php echo Route::_('index.php?option=com_circularchat&task=display.createAnnouncement'); ?>" method="post">
          <div class="mb-3"><label class="form-label">Título</label><input class="form-control" name="title" required maxlength="190"></div>
          <div class="mb-3"><label class="form-label">Contenido</label><textarea class="form-control" name="message" rows="5" required></textarea></div>
          <div class="mb-3"><label class="form-label">Destinatarios</label><select class="form-select" name="target_type" id="announcement-target-type"><option value="all">Toda la Secretaría</option><option value="group">Un grupo de Joomla</option></select></div>
          <div class="mb-3" id="announcement-group-wrap" hidden><label class="form-label">Grupo Joomla</label><select class="form-select" name="group_id"><option value="">Seleccionar…</option><?php foreach($this->groups as $g): ?><option value="<?php echo (int)$g['id']; ?>"><?php echo htmlspecialchars($g['title']); ?></option><?php endforeach; ?></select></div>
          <div class="mb-3"><label class="form-label">Vencimiento opcional</label><input class="form-control" type="datetime-local" name="expires_at"></div>
          <button class="btn btn-primary">Publicar comunicado</button><?php echo HTMLHelper::_('form.token'); ?>
        </form>
      </div></div>
    </div>
    <div class="col-lg-7">
      <div class="card"><div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="section-title"><span class="section-icon icon-bullhorn" aria-hidden="true"></span><div><h2 class="h4 mb-0"><?php echo $this->showArchivedAnnouncements ? 'Comunicados archivados' : 'Comunicados publicados'; ?></h2><small class="text-muted">Administración, lecturas y estado de publicación.</small></div></div>
          <a class="btn btn-sm btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_circularchat&show_archived_announcements='.($this->showArchivedAnnouncements?0:1).'#gestion'); ?>"><?php echo $this->showArchivedAnnouncements ? 'Ver publicados' : 'Ver archivados ('.(int)$this->archivedAnnouncementCount.')'; ?></a>
        </div>
        <?php if(!$this->announcements): ?><p class="text-muted">No hay comunicados en esta vista.</p><?php else: ?>
          <div data-cds-table>
            <div class="dashboard-toolbar"><div class="search-wrap"><input class="form-control" type="search" data-cds-search placeholder="Buscar comunicado, destino o autor…" aria-label="Buscar comunicados"></div><select class="form-select w-auto" data-cds-status aria-label="Filtrar por estado"><option value="all">Todos los estados</option><option value="activo">Activos</option><option value="inactivo">Inactivos</option><option value="archivado">Archivados</option></select><select class="form-select w-auto" data-cds-page-size aria-label="Registros por página"><option value="10">10 por página</option><option value="20" selected>20 por página</option><option value="50">50 por página</option></select></div>
          <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Comunicado</th><th>Destino</th><th>Lecturas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
          <?php foreach($this->announcements as $a): $announcementStatus=$this->showArchivedAnnouncements?'archivado':((int)$a['published']?'activo':'inactivo'); $readPercent=(int)$a['target_count']>0?min(100,(int)round(((int)$a['read_count']/(int)$a['target_count'])*100)):0; ?><tr data-status="<?php echo $announcementStatus; ?>">
            <td><strong><?php echo htmlspecialchars($a['title']); ?></strong><br><small><?php echo htmlspecialchars(mb_strimwidth((string)$a['message'],0,120,'…')); ?></small><br><small class="text-muted"><?php echo htmlspecialchars((string)$a['created_at']); ?> · <?php echo htmlspecialchars((string)$a['author_name']); ?></small></td>
            <td><?php echo $a['target_type']==='group' ? htmlspecialchars((string)$a['group_title']) : 'Toda la Secretaría'; ?></td>
            <td><div class="cds-progress"><strong><?php echo (int)$a['read_count']; ?></strong> / <?php echo (int)$a['target_count']; ?> <small class="text-muted">(<?php echo $readPercent; ?>%)</small><div class="cds-progress-line" aria-label="<?php echo $readPercent; ?>% leído"><span style="width:<?php echo $readPercent; ?>%"></span></div></div></td>
            <td><?php echo $this->showArchivedAnnouncements ? '<span class="badge bg-secondary">Archivado</span>' : ((int)$a['published'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-dark">Inactivo</span>'); ?></td>
            <td class="text-end text-nowrap">
              <?php if(!$this->showArchivedAnnouncements): ?>
                <form class="d-inline" action="<?php echo Route::_('index.php?option=com_circularchat&task=display.toggleAnnouncement'); ?>" method="post"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><button class="btn btn-sm btn-outline-secondary"><?php echo (int)$a['published'] ? 'Desactivar' : 'Reactivar'; ?></button><?php echo HTMLHelper::_('form.token'); ?></form>
              <?php endif; ?>
              <form class="d-inline" action="<?php echo Route::_('index.php?option=com_circularchat&task=display.archiveAnnouncement'); ?>" method="post"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><input type="hidden" name="return_archived" value="<?php echo $this->showArchivedAnnouncements?1:0; ?>"><button class="btn btn-sm <?php echo $this->showArchivedAnnouncements?'btn-outline-success':'btn-outline-warning'; ?>" onclick="return confirm('<?php echo $this->showArchivedAnnouncements?'¿Restaurar este comunicado?':'¿Archivar este comunicado?'; ?>')"><?php echo $this->showArchivedAnnouncements?'Restaurar':'Archivar'; ?></button><?php echo HTMLHelper::_('form.token'); ?></form>
            </td>
          </tr><?php endforeach; ?></tbody></table></div><div class="cds-empty-filter" data-cds-empty hidden>No se encontraron comunicados con esos filtros.</div><div class="cds-pagination"><small class="text-muted" data-cds-page-info></small><div class="cds-pagination-controls"><button type="button" class="btn btn-sm btn-outline-secondary" data-cds-prev>Anterior</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cds-next>Siguiente</button></div></div></div>
        <?php endif; ?>
      </div></div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-5"><div class="card"><div class="card-body">
      <h2 class="h4"><?php echo $this->editRoom ? 'Editar sala' : 'Crear sala o canal'; ?></h2><p class="text-muted">El espacio será visible para quienes pertenezcan al grupo seleccionado de Joomla. Puede funcionar como sala colaborativa o canal institucional.</p>
      <form action="<?php echo Route::_('index.php?option=com_circularchat&task=display.'.($this->editRoom?'saveRoom':'createRoom')); ?>" method="post">
        <?php if($this->editRoom): ?><input type="hidden" name="id" value="<?php echo (int)$this->editRoom['id']; ?>"><?php endif; ?>
        <div class="mb-3"><label class="form-label">Nombre de la sala</label><input class="form-control" name="title" required maxlength="190" value="<?php echo htmlspecialchars((string)($this->editRoom['title']??'')); ?>"></div>
        <div class="mb-3"><label class="form-label">Grupo Joomla</label><select class="form-select" name="joomla_group_id" required><option value="">Seleccionar…</option><?php foreach($this->groups as $g): ?><option value="<?php echo (int)$g['id']; ?>" <?php echo (int)($this->editRoom['joomla_group_id']??0)===(int)$g['id']?'selected':''; ?>><?php echo htmlspecialchars($g['title']); ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label">Descripción</label><textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars((string)($this->editRoom['description']??'')); ?></textarea></div>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Tipo de espacio</label><select class="form-select" name="channel_kind"><option value="team" <?php echo (($this->editRoom['channel_kind']??'team')==='team')?'selected':''; ?>>Sala de equipo</option><option value="institutional" <?php echo (($this->editRoom['channel_kind']??'team')==='institutional')?'selected':''; ?>>Canal institucional</option></select><div class="form-text">Los canales institucionales se identifican visualmente como espacios oficiales.</div></div>
          <div class="col-md-6"><label class="form-label">Quién puede publicar</label><select class="form-select" name="posting_mode"><option value="members" <?php echo (($this->editRoom['posting_mode']??'members')==='members')?'selected':''; ?>>Todos los integrantes</option><option value="moderators" <?php echo (($this->editRoom['posting_mode']??'members')==='moderators')?'selected':''; ?>>Moderadores y administradores</option><option value="administrators" <?php echo (($this->editRoom['posting_mode']??'members')==='administrators')?'selected':''; ?>>Solo administradores</option></select></div>
          <div class="col-12"><label class="form-label">Grupo moderador de Joomla</label><select class="form-select" name="moderator_group_id"><option value="0">Sin grupo moderador específico</option><?php foreach($this->groups as $g): ?><option value="<?php echo (int)$g['id']; ?>" <?php echo (int)($this->editRoom['moderator_group_id']??0)===(int)$g['id']?'selected':''; ?>><?php echo htmlspecialchars($g['title']); ?></option><?php endforeach; ?></select><div class="form-text">Se utiliza cuando el modo de publicación es «Moderadores y administradores».</div></div>
        </div>
        <button class="btn btn-primary mt-3"><?php echo $this->editRoom?'Guardar cambios':'Crear sala'; ?></button> <?php if($this->editRoom): ?><a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_circularchat#gestion'); ?>">Cancelar</a><?php endif; ?><?php echo HTMLHelper::_('form.token'); ?>
      </form>
    </div></div></div>
    <div class="col-lg-7"><div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div class="section-title"><span class="section-icon icon-comments" aria-hidden="true"></span><div><h2 class="h4 mb-0"><?php echo $this->showArchivedRooms?'Salas archivadas':'Salas existentes'; ?></h2><small class="text-muted">Gestión de salas y canales institucionales mediante grupos de Joomla.</small></div></div><a class="btn btn-sm btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_circularchat&show_archived_rooms='.($this->showArchivedRooms?0:1).'#gestion'); ?>"><?php echo $this->showArchivedRooms?'Ver activas':'Ver archivadas ('.(int)$this->archivedRoomCount.')'; ?></a></div>
      <?php if(!$this->rooms): ?><p class="text-muted">No hay salas en esta vista.</p><?php else: ?><div data-cds-table><div class="dashboard-toolbar"><div class="search-wrap"><input class="form-control" type="search" data-cds-search placeholder="Buscar sala, grupo o descripción…" aria-label="Buscar salas"></div><select class="form-select w-auto" data-cds-page-size aria-label="Registros por página"><option value="10">10 por página</option><option value="20" selected>20 por página</option><option value="50">50 por página</option></select></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Espacio</th><th>Acceso</th><th>Publicación</th><th>Mensajes</th><th class="text-end">Acciones</th></tr></thead><tbody><?php foreach($this->rooms as $r): ?><tr data-status="<?php echo $this->showArchivedRooms?'archivado':'activo'; ?>"><td><strong><?php echo (($r['channel_kind']??'team')==='institutional')?'📢 ':'# '; ?><?php echo htmlspecialchars($r['title']); ?></strong><br><small><?php echo htmlspecialchars((string)$r['description']); ?></small><br><?php echo (($r['channel_kind']??'team')==='institutional')?'<span class="badge bg-primary">Canal institucional</span>':'<span class="badge bg-light text-dark">Sala de equipo</span>'; ?></td><td><?php echo htmlspecialchars((string)$r['group_title']); ?></td><td><?php $mode=$r['posting_mode']??'members'; echo $mode==='administrators'?'Solo administradores':($mode==='moderators'?'Moderadores'.(!empty($r['moderator_group_title'])?' · '.htmlspecialchars((string)$r['moderator_group_title']):''):'Todos los integrantes'); ?></td><td><?php echo (int)$r['message_count']; ?></td><td class="text-end text-nowrap">
      <?php if(!$this->showArchivedRooms): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo Route::_('index.php?option=com_circularchat&edit_room='.(int)$r['id'].'#gestion'); ?>">Editar</a><?php endif; ?>
      <form class="d-inline" action="<?php echo Route::_('index.php?option=com_circularchat&task=display.archiveRoom'); ?>" method="post"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="return_archived" value="<?php echo $this->showArchivedRooms?1:0; ?>"><button class="btn btn-sm <?php echo $this->showArchivedRooms?'btn-outline-success':'btn-outline-warning'; ?>" onclick="return confirm('<?php echo $this->showArchivedRooms?'¿Reactivar esta sala?':'¿Archivar esta sala? El historial se conservará.'; ?>')"><?php echo $this->showArchivedRooms?'Reactivar':'Archivar'; ?></button><?php echo HTMLHelper::_('form.token'); ?></form>
      <form class="d-inline" action="<?php echo Route::_('index.php?option=com_circularchat&task=display.deleteRoom'); ?>" method="post"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><button class="btn btn-sm btn-outline-danger" <?php echo (int)$r['message_count']>0?'disabled title="Solo se pueden eliminar salas sin mensajes"':''; ?> onclick="return confirm('¿Eliminar definitivamente esta sala?')">Eliminar</button><?php echo HTMLHelper::_('form.token'); ?></form>
      </td></tr><?php endforeach; ?></tbody></table></div><div class="cds-empty-filter" data-cds-empty hidden>No se encontraron salas.</div><div class="cds-pagination"><small class="text-muted" data-cds-page-info></small><div class="cds-pagination-controls"><button type="button" class="btn btn-sm btn-outline-secondary" data-cds-prev>Anterior</button><button type="button" class="btn btn-sm btn-outline-secondary" data-cds-next>Siguiente</button></div></div></div><?php endif; ?>
    </div></div></div>
  </div>

  <div class="text-muted small mt-4 pt-3 border-top">ConectaDS <?php echo htmlspecialchars($this->systemInfo['version']); ?> · Joomla <?php echo htmlspecialchars($this->systemInfo['joomla_version']); ?> · PHP <?php echo htmlspecialchars($this->systemInfo['php_version']); ?></div>
</div>
