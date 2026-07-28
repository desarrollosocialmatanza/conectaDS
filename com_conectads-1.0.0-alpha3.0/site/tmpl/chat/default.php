<?php \defined('_JEXEC') or die; ?>
<div id="cchat-announcements" class="cchat-announcements" hidden></div>
<div id="cchat-attachment-viewer" class="cchat-attachment-viewer" hidden aria-hidden="true"><div class="cchat-viewer-backdrop" data-viewer-close></div><section class="cchat-viewer-dialog" role="dialog" aria-modal="true" aria-labelledby="cchat-viewer-title"><header><strong id="cchat-viewer-title">Vista previa</strong><a id="cchat-viewer-download" class="btn btn-sm btn-outline-primary" href="#" download>Descargar</a><button type="button" class="cchat-viewer-close" data-viewer-close aria-label="Cerrar">×</button></header><div id="cchat-viewer-content" class="cchat-viewer-content"></div></section></div>
<div id="cchat-record-workspace" class="cchat-record-workspace" hidden aria-hidden="true"><div class="cchat-workspace-backdrop" data-workspace-close></div><section class="cchat-workspace-dialog" role="dialog" aria-modal="true" aria-labelledby="cchat-workspace-title"><header class="cchat-workspace-header"><div><small>EXPEDIENTE COLABORATIVO</small><strong id="cchat-workspace-title">Registro Fabrik</strong><span id="cchat-workspace-subtitle"></span></div><div><a id="cchat-workspace-open-record" class="btn btn-sm btn-outline-primary" href="#">Abrir registro ↗</a><button type="button" class="cchat-workspace-close" data-workspace-close aria-label="Cerrar">×</button></div></header><nav class="cchat-workspace-tabs" aria-label="Secciones del expediente"><button type="button" data-workspace-tab="summary" class="active">Resumen</button><button type="button" data-workspace-tab="tasks">Tareas <b id="cchat-workspace-task-count">0</b></button><button type="button" data-workspace-tab="activity">Actividad</button><button type="button" data-workspace-tab="participants">Participantes</button></nav><div id="cchat-workspace-content" class="cchat-workspace-content"><p class="cchat-empty">Cargando expediente…</p></div></section></div>
<div id="circular-chat" class="cchat" aria-label="Chat interno">
  <aside class="cchat-sidebar">
    <div class="cchat-title">
      <strong>ConectaDS</strong>
      <div class="cchat-title-actions">
        <button type="button" id="cchat-archived-toggle" class="btn btn-sm btn-outline-secondary" aria-pressed="false">Archivados</button>
        <button type="button" id="cchat-new" class="btn btn-sm btn-primary">Nuevo</button>
      </div>
    </div>
    <nav class="cchat-primary-tabs" aria-label="Secciones principales">
      <button type="button" id="cchat-tab-chats" class="active">💬 Chats</button>
      <button type="button" id="cchat-tab-work">📋 Mi Trabajo <span id="cchat-work-badge" hidden>0</span></button>
    </nav>
    <div id="cchat-search-wrap" class="cchat-search" hidden>
      <input id="cchat-search" class="form-control" type="search" placeholder="Buscar persona…" autocomplete="off">
      <div id="cchat-users" class="cchat-list"></div>
    </div>
    <div id="cchat-conversations" class="cchat-list" role="list" aria-label="Conversaciones"><p class="cchat-empty">Cargando conversaciones…</p></div>
  </aside>
  <section class="cchat-main">
    <section id="cchat-my-work" class="cchat-my-work" hidden aria-label="Centro de Trabajo Personal">
      <header class="cchat-work-header">
        <div><small>CENTRO DE TRABAJO PERSONAL</small><h2>Mi Trabajo</h2><p>Todas las tareas que tenés asignadas, sin importar en qué chat, sala o canal fueron creadas.</p></div>
        <button type="button" id="cchat-work-refresh" class="btn btn-sm btn-outline-secondary">Actualizar</button>
      </header>
      <div id="cchat-work-metrics" class="cchat-work-metrics">
        <article><b data-work-metric="pending">0</b><span>Pendientes</span></article>
        <article><b data-work-metric="in_progress">0</b><span>En proceso</span></article>
        <article><b data-work-metric="overdue">0</b><span>Vencidas</span></article>
        <article><b data-work-metric="completed">0</b><span>Finalizadas</span></article>
      </div>
      <div class="cchat-work-toolbar">
        <input id="cchat-work-search" class="form-control" type="search" placeholder="Buscar por título, registro o conversación…" autocomplete="off">
        <select id="cchat-work-filter" class="form-select" aria-label="Filtrar tareas">
          <option value="active">Activas</option><option value="all">Todas</option><option value="pending">Pendientes</option><option value="in_progress">En proceso</option><option value="overdue">Vencidas</option><option value="completed">Finalizadas</option><option value="urgent">Urgentes</option>
        </select>
        <select id="cchat-work-sort" class="form-select" aria-label="Ordenar tareas">
          <option value="due">Por vencimiento</option><option value="priority">Por prioridad</option><option value="updated">Por actividad reciente</option><option value="title">Por título</option>
        </select>
      </div>
      <div id="cchat-work-list" class="cchat-work-list"><p class="cchat-empty">Cargando tus tareas…</p></div>
    </section>
    <header class="cchat-header">
      <div>
        <strong id="cchat-header">Seleccione una conversación</strong>
        <span id="cchat-presence" class="cchat-presence"></span>
      </div>
      <div id="cchat-actions" class="cchat-actions" hidden>
        <button type="button" id="cchat-search-messages-toggle" class="btn btn-sm btn-outline-secondary">Buscar</button>
        <button type="button" id="cchat-mute" class="btn btn-sm btn-outline-secondary">Silenciar</button>
        <button type="button" id="cchat-archive" class="btn btn-sm btn-outline-secondary">Archivar</button>
      </div>
    </header>
    <div id="cchat-message-search" class="cchat-message-search" hidden>
      <div class="cchat-message-search-bar">
        <span class="cchat-message-search-icon" aria-hidden="true">⌕</span>
        <input id="cchat-message-search-input" class="form-control" type="search" placeholder="Buscar mensajes, autores, casos o archivos…" autocomplete="off" aria-label="Buscar mensajes">
        <span id="cchat-message-search-counter" class="cchat-message-search-counter" aria-live="polite"></span>
        <button type="button" id="cchat-message-search-advanced-toggle" class="cchat-message-search-filter-toggle" title="Filtros avanzados" aria-label="Mostrar filtros avanzados" aria-expanded="false">⚙</button>
        <button type="button" id="cchat-message-search-prev" class="cchat-message-search-nav" title="Resultado anterior" aria-label="Resultado anterior" disabled>↑</button>
        <button type="button" id="cchat-message-search-next" class="cchat-message-search-nav" title="Resultado siguiente" aria-label="Resultado siguiente" disabled>↓</button>
        <button type="button" id="cchat-message-search-close" class="cchat-message-search-close" title="Cerrar búsqueda" aria-label="Cerrar búsqueda">×</button>
      </div>
      <div id="cchat-message-search-filters" class="cchat-message-search-filters" hidden>
        <select id="cchat-message-search-author" class="form-select form-select-sm" aria-label="Filtrar por autor"><option value="0">Todos los autores</option></select>
        <select id="cchat-message-search-type" class="form-select form-select-sm" aria-label="Filtrar por tipo">
          <option value="all">Todo el contenido</option><option value="text">Mensajes de texto</option><option value="smart">Objetos Fabrik</option><option value="attachment">Archivos adjuntos</option><option value="reply">Respuestas</option>
        </select>
        <label>Desde <input id="cchat-message-search-date-from" class="form-control form-control-sm" type="date"></label>
        <label>Hasta <input id="cchat-message-search-date-to" class="form-control form-control-sm" type="date"></label>
        <select id="cchat-message-search-history" class="form-select form-select-sm" aria-label="Búsquedas recientes"><option value="">Búsquedas recientes</option></select>
        <button type="button" id="cchat-message-search-clear-filters" class="btn btn-sm btn-outline-secondary">Limpiar</button>
      </div>
      <div id="cchat-message-search-results" class="cchat-message-search-results"></div>
    </div>
    <div id="cchat-pinned" class="cchat-pinned" hidden>
      <button type="button" id="cchat-pinned-toggle" class="cchat-pinned-toggle" aria-expanded="false">
        <span aria-hidden="true">📌</span><strong id="cchat-pinned-summary">Mensajes fijados</strong><span id="cchat-pinned-count" class="cchat-pinned-count">0</span><span class="cchat-pinned-chevron" aria-hidden="true">⌄</span>
      </button>
      <div id="cchat-pinned-list" class="cchat-pinned-list" hidden></div>
    </div>
    <div id="cchat-messages" class="cchat-messages" role="log" aria-live="polite" aria-relevant="additions text" aria-label="Mensajes de la conversación"><p class="cchat-empty">Los mensajes aparecerán aquí.</p></div>
    <form id="cchat-form" class="cchat-form" hidden enctype="multipart/form-data">
      <div class="cchat-compose">
        <div id="cchat-reply-preview" class="cchat-reply-preview" hidden>
          <div class="cchat-reply-preview-content">
            <strong id="cchat-reply-author">Responder mensaje</strong>
            <span id="cchat-reply-text"></span>
          </div>
          <button type="button" id="cchat-reply-cancel" class="cchat-reply-cancel" aria-label="Cancelar respuesta">×</button>
        </div>
        <div class="cchat-textarea-wrap"><textarea id="cchat-message" class="form-control" rows="1" maxlength="1000" placeholder="Escriba un mensaje, use @ para mencionar o comparta un caso…" aria-describedby="cchat-compose-help"></textarea><div id="cchat-mention-menu" class="cchat-mention-menu" role="listbox" aria-label="Sugerencias de menciones" hidden></div></div>
        <div id="cchat-compose-help" class="cchat-compose-help" aria-live="polite">
          <span class="cchat-keyboard-help"><kbd>Shift</kbd> + <kbd>Enter</kbd> para nueva línea <span aria-hidden="true">·</span> <kbd>Enter</kbd> para enviar</span>
          <span id="cchat-char-count" class="cchat-char-count">0 caracteres</span>
        </div>
        <div id="cchat-dropzone" class="cchat-dropzone" tabindex="0" aria-label="Arrastre aquí un archivo o selecciónelo"><div class="cchat-file-row">
          <button type="button" id="cchat-task-toggle" class="btn btn-sm btn-outline-secondary">✅ Tarea</button>
          <button type="button" id="cchat-poll-toggle" class="btn btn-sm btn-outline-secondary">📊 Encuesta</button>
          <label for="cchat-attachment" class="btn btn-sm btn-outline-secondary">📎 Adjuntar</label>
          <input id="cchat-attachment" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" hidden>
          <span id="cchat-file-name" class="cchat-file-name"></span>
          <button type="button" id="cchat-file-clear" class="btn btn-sm btn-link" hidden>Quitar</button>
          <span class="cchat-drop-hint">PDF, Word, Excel o imágenes · sin audio ni video</span>
        </div></div>

        <div id="cchat-task-composer" class="cchat-task-composer" hidden>
          <div class="cchat-task-composer-head"><strong>Nueva tarea</strong><button type="button" id="cchat-task-cancel" class="btn btn-sm btn-link">Cancelar</button></div>
          <div id="cchat-task-linked-record" class="cchat-task-linked-record" hidden></div>
          <input id="cchat-task-title" class="form-control" type="text" maxlength="240" placeholder="Título de la tarea">
          <textarea id="cchat-task-description" class="form-control" rows="2" maxlength="1500" placeholder="Descripción o indicaciones (opcional)"></textarea>
          <div class="cchat-task-fields">
            <label>Responsable<select id="cchat-task-assignee" class="form-select"><option value="">Sin asignar</option></select></label>
            <label>Prioridad<select id="cchat-task-priority" class="form-select"><option value="normal">Normal</option><option value="low">Baja</option><option value="high">Alta</option><option value="urgent">Urgente</option></select></label>
            <label>Fecha límite<input id="cchat-task-due" class="form-control" type="date"></label>
          </div>
          <div class="cchat-task-composer-actions"><small>La tarea quedará vinculada a esta conversación.</small><button type="button" id="cchat-task-create" class="btn btn-sm btn-primary">Crear tarea</button></div>
        </div>

        <div id="cchat-poll-composer" class="cchat-poll-composer" hidden>
          <div class="cchat-poll-composer-head"><strong>Nueva encuesta rápida</strong><button type="button" id="cchat-poll-cancel" class="btn btn-sm btn-link">Cancelar</button></div>
          <input id="cchat-poll-question" class="form-control" type="text" maxlength="240" placeholder="Pregunta de la encuesta">
          <div id="cchat-poll-options" class="cchat-poll-options">
            <input class="form-control cchat-poll-option" type="text" maxlength="120" placeholder="Opción 1">
            <input class="form-control cchat-poll-option" type="text" maxlength="120" placeholder="Opción 2">
          </div>
          <div class="cchat-poll-composer-actions"><button type="button" id="cchat-poll-add-option" class="btn btn-sm btn-outline-secondary">+ Agregar opción</button><label class="cchat-poll-anonymous"><input id="cchat-poll-anonymous" type="checkbox"> Votación anónima</label><button type="button" id="cchat-poll-create" class="btn btn-sm btn-primary">Publicar encuesta</button></div>
          <small>Entre 2 y 6 opciones. Cada persona puede elegir una sola opción y cambiar su voto mientras la encuesta esté abierta.</small>
        </div>
        <div id="cchat-attachment-stats" class="cchat-attachment-stats" aria-live="polite"></div>
      </div>
      <button id="cchat-send" class="btn btn-primary cchat-send" type="submit" disabled aria-disabled="true">Enviar</button>
    </form>
    <div id="cchat-status" class="cchat-status" role="status" aria-live="polite"></div>
  </section>
</div>
