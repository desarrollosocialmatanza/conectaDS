<?php
\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
?>
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="mb-1">ConectaDS</h1>
      <p class="text-muted mb-0">Diagnóstico de ConectaDS 1.0 · Fase A</p>
    </div>
    <span class="badge bg-primary">Rebranding Foundation</span>
  </div>

  <div class="alert <?= $this->installationReady ? 'alert-success' : 'alert-warning' ?> d-flex flex-wrap justify-content-between align-items-center gap-3" role="alert">
    <div>
      <strong><?= $this->installationReady ? '✅ Sistema listo para usar' : '⚠️ La instalación requiere atención' ?></strong>
      <div class="mt-1">
        <?php if ($this->installationReady): ?>Todas las extensiones y tablas requeridas están correctamente instaladas.
        <?php else: ?>Se detectaron <?= (int) $this->missingTableCount ?> tabla(s) faltante(s). La reparación no elimina ni reemplaza datos existentes.<?php endif; ?>
      </div>
    </div>
    <form action="<?= Route::_('index.php?option=com_circularchat') ?>" method="post" class="m-0">
      <input type="hidden" name="task" value="display.repairInstallation">
      <?= HTMLHelper::_('form.token') ?>
      <button type="submit" class="btn <?= $this->installationReady ? 'btn-outline-success' : 'btn-warning' ?>">
        <?= $this->installationReady ? 'Verificar y reparar' : 'Reparar instalación' ?>
      </button>
    </form>
  </div>

  <div class="row g-4">
    <div class="col-lg-6"><div class="card"><div class="card-header"><strong>Entorno</strong></div><div class="card-body p-0"><table class="table table-striped mb-0"><tbody>
    <?php foreach ($this->checks as $c): ?><tr><td><?= $c['ok'] ? '✅' : '❌' ?></td><td><?= htmlspecialchars($c['label'], ENT_QUOTES, 'UTF-8') ?></td><td class="text-end"><?= htmlspecialchars($c['value'], ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header"><strong>Extensiones del paquete</strong></div><div class="card-body p-0"><table class="table table-striped mb-0"><thead><tr><th>Extensión</th><th>Versión</th><th>Estado</th></tr></thead><tbody>
    <?php foreach ($this->extensions as $e): ?><tr><td><?= htmlspecialchars($e['name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($e['version'], ENT_QUOTES, 'UTF-8') ?></td><td><?= $e['installed'] && ($e['enabled'] || $e['name'] === 'com_circularchat') ? '✅ Correcta' : ($e['installed'] ? '⚠️ Desactivada' : '❌ Ausente') ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
    <div class="col-12"><div class="card"><div class="card-header"><strong>Tablas principales</strong></div><div class="card-body"><div class="row g-2">
    <?php foreach ($this->tables as $t): ?><div class="col-md-6 col-xl-4"><div class="border rounded p-2"><?= $t['ok'] ? '✅' : '❌' ?> <code><?= htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8') ?></code></div></div><?php endforeach; ?>
    </div><p class="text-muted small mt-3 mb-0">Las preguntas y opciones de las encuestas se almacenan en los metadatos del mensaje; <code>#__circularchat_poll_votes</code> registra los votos.</p></div></div></div>
  </div>
</div>
