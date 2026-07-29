<?php
namespace Circular\Component\Circularchat\Administrator\View\Diagnostics;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;

final class HtmlView extends BaseHtmlView
{
    public array $checks = [];
    public array $tables = [];
    public array $extensions = [];
    public int $missingTableCount = 0;
    public bool $installationReady = false;

    public function display($tpl = null): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $version = new Version();

        $this->checks = [
            ['label' => 'Joomla', 'value' => $version->getShortVersion(), 'ok' => version_compare($version->getShortVersion(), '5.4.0', '>=')],
            ['label' => 'PHP', 'value' => PHP_VERSION, 'ok' => version_compare(PHP_VERSION, '8.2.0', '>=')],
            ['label' => 'Base de datos', 'value' => $db->getServerType() . ' ' . $db->getVersion(), 'ok' => true],
            ['label' => 'JSON', 'value' => extension_loaded('json') ? 'Disponible' : 'No disponible', 'ok' => extension_loaded('json')],
            ['label' => 'mbstring', 'value' => extension_loaded('mbstring') ? 'Disponible' : 'No disponible', 'ok' => extension_loaded('mbstring')],
            ['label' => 'OpenSSL', 'value' => extension_loaded('openssl') ? 'Disponible' : 'No disponible', 'ok' => extension_loaded('openssl')],
            ['label' => 'ZIP', 'value' => extension_loaded('zip') ? 'Disponible' : 'No disponible', 'ok' => extension_loaded('zip')],
            ['label' => 'Límite de memoria', 'value' => (string) ini_get('memory_limit'), 'ok' => true],
            ['label' => 'Tamaño máximo de carga', 'value' => (string) ini_get('upload_max_filesize'), 'ok' => true],
        ];

        // El sistema de encuestas guarda la pregunta y las opciones en metadata del mensaje.
        // Solo los votos requieren una tabla independiente.
        $requiredTables = [
            '#__circularchat_conversations', '#__circularchat_members', '#__circularchat_messages',
            '#__circularchat_user_status', '#__circularchat_rooms', '#__circularchat_announcements',
            '#__circularchat_announcement_reads', '#__circularchat_share_profiles',
            '#__circularchat_message_pins', '#__circularchat_message_status',
            '#__circularchat_poll_votes', '#__circularchat_tasks', '#__circularchat_task_comments',
            '#__circularchat_automation_rules', '#__circularchat_automation_logs'
        ];
        $existing = array_flip($db->getTableList());
        foreach ($requiredTables as $table) {
            $real = $db->replacePrefix($table);
            $ok = isset($existing[$real]);
            $this->tables[] = ['name' => $table, 'ok' => $ok];
            if (!$ok) {
                $this->missingTableCount++;
            }
        }

        foreach ([
            ['type'=>'component','element'=>'com_circularchat','folder'=>''],
            ['type'=>'module','element'=>'mod_conectads','folder'=>''],
            ['type'=>'plugin','element'=>'conectadsshare','folder'=>'system'],
        ] as $ext) {
            $q = $db->getQuery(true)->select(['extension_id','enabled','manifest_cache'])
                ->from('#__extensions')->where('type=' . $db->quote($ext['type']))
                ->where('element=' . $db->quote($ext['element']));
            if ($ext['folder'] !== '') $q->where('folder=' . $db->quote($ext['folder']));
            $row = $db->setQuery($q,0,1)->loadAssoc();
            $manifest = $row ? json_decode((string)$row['manifest_cache'], true) : [];
            $this->extensions[] = [
                'name' => $ext['element'], 'installed' => (bool)$row,
                'enabled' => $row ? (bool)$row['enabled'] : false,
                'version' => (string)($manifest['version'] ?? '—')
            ];
        }

        $environmentReady = !array_filter($this->checks, static fn(array $check): bool => !$check['ok']);
        $extensionsReady = !array_filter($this->extensions, static fn(array $extension): bool => !$extension['installed'] || (!$extension['enabled'] && $extension['name'] !== 'com_circularchat'));
        $this->installationReady = $environmentReady && $extensionsReady && $this->missingTableCount === 0;

        parent::display($tpl);
    }
}
