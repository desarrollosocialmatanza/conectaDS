<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

$chatUrl = Route::_('index.php?option=com_circularchat&view=chat');
$workUrl = Route::_('index.php?option=com_circularchat&view=chat&section=work');
$today = new Date('now');
$hour = (int) $today->format('G', true);
$greeting = $hour < 12 ? 'Buenos días' : ($hour < 20 ? 'Buenas tardes' : 'Buenas noches');
$name = trim((string) ($this->user->name ?: $this->user->username));
$dateLabel = HTMLHelper::_('date', $today, 'l d \d\e F');
$statusLabels = ['pending' => 'Pendiente', 'in_progress' => 'En proceso', 'completed' => 'Finalizada', 'cancelled' => 'Cancelada'];
$priorityLabels = ['low' => 'Baja', 'normal' => 'Normal', 'high' => 'Alta', 'urgent' => 'Urgente'];
?>
<div class="cds-workspace">
  <header class="cds-appbar" aria-label="Cabecera del Workspace">
    <a class="cds-brand" href="<?= Route::_('index.php?option=com_circularchat&view=workspace') ?>" aria-label="Ir al inicio de ConectaDS">
      <span class="cds-brand-mark" aria-hidden="true">C</span>
      <span><strong>ConectaDS</strong><small>Centro colaborativo</small></span>
    </a>

    <form class="cds-global-search" action="<?= $chatUrl ?>" method="get" role="search">
      <input type="hidden" name="option" value="com_circularchat">
      <input type="hidden" name="view" value="chat">
      <label class="visually-hidden" for="cds-workspace-search">Buscar en ConectaDS</label>
      <span aria-hidden="true">⌕</span>
      <input id="cds-workspace-search" name="q" type="search" placeholder="Buscar conversaciones, tareas y personas…" autocomplete="off">
      <kbd>⌘ K</kbd>
    </form>

    <nav class="cds-user-tools" aria-label="Acciones personales">
      <a class="cds-tool-button" href="<?= $chatUrl ?>" aria-label="Ver notificaciones">
        <span aria-hidden="true">🔔</span>
        <?php if ((int) ($this->summary['announcements'] + $this->summary['unread_messages']) > 0) : ?>
          <b><?= (int) ($this->summary['announcements'] + $this->summary['unread_messages']) ?></b>
        <?php endif; ?>
      </a>
      <a class="cds-profile-button" href="<?= Route::_('index.php?option=com_users&view=profile') ?>">
        <span class="cds-profile-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($name ?: 'U', 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
        <span><strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong><small>Mi perfil</small></span>
      </a>
    </nav>
  </header>

  <section class="cds-welcome-panel">
    <div class="cds-welcome-copy">
      <span class="cds-eyebrow">TU ESPACIO DE TRABAJO</span>
      <h1><?= htmlspecialchars($greeting . ', ' . $name, ENT_QUOTES, 'UTF-8') ?></h1>
      <p>Todo tu trabajo en un solo lugar.</p>
      <div class="cds-welcome-context" aria-label="Resumen del día">
        <span><?= htmlspecialchars(ucfirst($dateLabel), ENT_QUOTES, 'UTF-8') ?></span>
        <span><strong><?= (int) $this->summary['tasks_today'] ?></strong> para hoy</span>
        <span><strong><?= (int) $this->summary['unread_messages'] ?></strong> mensajes sin leer</span>
      </div>
    </div>
    <div class="cds-welcome-actions">
      <a class="btn btn-primary" href="<?= $chatUrl ?>">Abrir conversaciones</a>
      <a class="btn btn-outline-secondary" href="<?= $workUrl ?>">Ver Mi Trabajo</a>
    </div>
  </section>

  <section class="cds-metrics" aria-label="Resumen personal">
    <a href="<?= $workUrl ?>" class="cds-metric"><span>📋</span><b data-cds-count><?= (int) $this->summary['tasks_open'] ?></b><small>Tareas activas</small></a>
    <a href="<?= $workUrl ?>" class="cds-metric <?= $this->summary['tasks_overdue'] ? 'is-alert' : '' ?>"><span>⏰</span><b data-cds-count><?= (int) $this->summary['tasks_overdue'] ?></b><small>Vencidas</small></a>
    <a href="<?= $chatUrl ?>" class="cds-metric"><span>💬</span><b data-cds-count><?= (int) $this->summary['unread_messages'] ?></b><small>Mensajes nuevos</small></a>
    <a href="<?= $chatUrl ?>" class="cds-metric"><span>🔔</span><b data-cds-count><?= (int) $this->summary['announcements'] ?></b><small>Comunicados pendientes</small></a>
  </section>

  <nav class="cds-quick-nav" aria-label="Accesos principales">
    <a href="<?= $workUrl ?>"><span>📋</span><strong>Mi Trabajo</strong><small>Tareas y vencimientos</small></a>
    <a href="<?= $chatUrl ?>"><span>💬</span><strong>Conversaciones</strong><small><?= (int) $this->summary['conversations'] ?> activas</small></a>
    <a href="<?= $chatUrl ?>"><span>📂</span><strong>Expedientes</strong><small>Registros colaborativos</small></a>
    <a href="<?= $chatUrl ?>"><span>📊</span><strong>Encuestas</strong><small>Consultas del equipo</small></a>
  </nav>

  <div class="cds-workspace-grid">
    <section class="cds-widget cds-widget-wide">
      <header><div><span class="cds-widget-icon">📋</span><div><small>PRIORIDADES</small><h2>Mis tareas</h2></div></div><a href="<?= $workUrl ?>">Ver todas →</a></header>
      <?php if ($this->tasks) : ?>
        <div class="cds-task-list">
          <?php foreach ($this->tasks as $task) :
            $due = !empty($task['due_at']) ? new Date($task['due_at']) : null;
            $overdue = $due && $due->toUnix() < time();
          ?>
          <a href="<?= $chatUrl . '#conversation=' . (int) $task['conversation_id'] ?>" class="cds-task-row">
            <span class="cds-priority is-<?= htmlspecialchars($task['priority'], ENT_QUOTES, 'UTF-8') ?>"></span>
            <span class="cds-task-copy"><strong><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($task['fabrik_title'] ?: ($statusLabels[$task['status']] ?? $task['status']), ENT_QUOTES, 'UTF-8') ?></small></span>
            <span class="cds-task-meta <?= $overdue ? 'is-overdue' : '' ?>"><?= $due ? HTMLHelper::_('date', $task['due_at'], 'd/m/Y') : 'Sin fecha' ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      <?php else : ?><div class="cds-empty"><span>✓</span><strong>No tenés tareas activas</strong><p>Las nuevas tareas asignadas aparecerán aquí.</p></div><?php endif; ?>
    </section>

    <section class="cds-widget">
      <header><div><span class="cds-widget-icon">💬</span><div><small>ACTIVIDAD RECIENTE</small><h2>Conversaciones</h2></div></div><a href="<?= $chatUrl ?>">Abrir →</a></header>
      <?php if ($this->conversations) : ?>
        <div class="cds-conversation-list">
          <?php foreach ($this->conversations as $conversation) : ?>
          <a href="<?= $chatUrl . '#conversation=' . (int) $conversation['id'] ?>">
            <span class="cds-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($conversation['title'] ?: 'C', 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
            <span><strong><?= htmlspecialchars($conversation['title'] ?: 'Conversación', ENT_QUOTES, 'UTF-8') ?></strong><small><?= HTMLHelper::_('date', $conversation['updated_at'], 'd/m · H:i') ?></small></span>
            <?php if ((int) $conversation['unread'] > 0) : ?><b class="cds-unread"><?= (int) $conversation['unread'] ?></b><?php endif; ?>
          </a>
          <?php endforeach; ?>
        </div>
      <?php else : ?><div class="cds-empty"><span>💬</span><strong>Sin conversaciones recientes</strong><p>Iniciá una conversación para verla en este panel.</p></div><?php endif; ?>
    </section>

    <section class="cds-widget cds-widget-placeholder">
      <header><div><span class="cds-widget-icon">📰</span><div><small>PRÓXIMA ITERACIÓN</small><h2>Actividad</h2></div></div></header>
      <div class="cds-placeholder"><span>🧭</span><strong>Timeline del equipo</strong><p>Este bloque queda preparado para reunir tareas, comentarios, encuestas y registros en Alpha 3.2.</p></div>
    </section>

    <section class="cds-widget cds-widget-placeholder">
      <header><div><span class="cds-widget-icon">📅</span><div><small>PRÓXIMA ITERACIÓN</small><h2>Agenda</h2></div></div></header>
      <div class="cds-placeholder"><span>📆</span><strong>Agenda personal y territorial</strong><p>El widget está listo para conectarse con la Agenda Integral de Circular V4.</p></div>
    </section>

    <section class="cds-widget cds-widget-placeholder">
      <header><div><span class="cds-widget-icon">⭐</span><div><small>CONFIGURABLE</small><h2>Favoritos</h2></div></div></header>
      <div class="cds-placeholder"><span>＋</span><strong>Fijá tus accesos frecuentes</strong><p>Salas, expedientes, tareas y módulos podrán organizarse aquí.</p></div>
    </section>
  </div>

  <section class="cds-circular-links">
    <header><div><small>CIRCULAR V4</small><h2>Aplicaciones institucionales</h2></div><span>Accesos configurables en Alpha 3.5</span></header>
    <div>
      <span>📒 Agenda Integral</span><span>📱 Servicio Local</span><span>🧒 APP PRI</span><span>🗂 Mesas Territoriales</span><span>📚 Guía de Recursos</span><span>📊 DATAORG</span>
    </div>
  </section>
</div>
