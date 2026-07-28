<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;

if ($guest) {
    return;
}

$document = Factory::getApplication()->getDocument();
$document->addStyleSheet('media/mod_conectads/css/notifications.css', ['version' => '0.9.10']);
$document->addScript('media/mod_conectads/js/notifications.js', ['version' => '0.9.10'], ['defer' => true]);

$options = [
    'endpoint' => Route::_($endpoint, false),
    'markAllEndpoint' => Route::_('index.php?option=com_circularchat&task=ajax.markAllNotificationsRead&format=json', false),
    'chatUrl' => Route::_($chatUrl, false),
    'tokenName' => $tokenName,
    'pollInterval' => max(3, (int) $params->get('poll_interval', 5)) * 1000,
    'showDropdown' => (bool) $params->get('show_dropdown', 1),
];
?>
<div class="conectads-notifier" data-conectads-notifier='<?php echo htmlspecialchars(json_encode($options, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>'>
  <button type="button" class="conectads-notifier-button" aria-expanded="false" aria-label="Abrir Centro de Notificaciones de ConectaDS">
    <span class="conectads-notifier-icon" aria-hidden="true">🔔</span>
    <span class="conectads-notifier-label"><?php echo htmlspecialchars((string) $params->get('button_text', 'Notificaciones')); ?></span>
    <span class="conectads-notifier-count" hidden>0</span>
  </button>
  <section class="conectads-notifier-panel" hidden aria-label="Centro de Notificaciones">
    <header class="conectads-notifier-heading">
      <div><small>CENTRO DE NOTIFICACIONES</small><strong>Notificaciones</strong></div>
      <a href="<?php echo Route::_($chatUrl); ?>">Abrir ConectaDS</a>
    </header>
    <div class="conectads-notifier-controls">
      <button type="button" data-notify-sound aria-pressed="true">🔔 Sonido</button>
      <button type="button" data-notify-browser aria-pressed="false">Activar avisos</button>
      <button type="button" data-notify-mark-all>Marcar mensajes leídos</button>
    </div>
    <div class="conectads-notifier-summary">
      <span><strong data-count-messages>0</strong> mensajes</span>
      <span><strong data-count-tasks>0</strong> tareas</span>
      <span><strong data-count-polls>0</strong> encuestas</span>
      <span><strong data-count-announcements>0</strong> comunicados</span>
    </div>
    <nav class="conectads-notifier-tabs" aria-label="Filtros de notificaciones">
      <button type="button" class="active" data-notify-filter="all">Todo</button>
      <button type="button" data-notify-filter="message">Mensajes</button>
      <button type="button" data-notify-filter="task">Tareas</button>
      <button type="button" data-notify-filter="poll">Encuestas</button>
      <button type="button" data-notify-filter="announcement">Comunicados</button>
    </nav>
    <div class="conectads-notifier-items"><p>No hay notificaciones pendientes.</p></div>
  </section>
</div>
