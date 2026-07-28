<?php
namespace Circular\Component\Circularchat\Administrator\View\Dashboard;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

final class HtmlView extends BaseHtmlView
{
    public array $counts = [];
    public array $rooms = [];
    public ?array $editRoom = null;
    public bool $showArchivedRooms = false;
    public bool $showArchivedAnnouncements = false;
    public int $archivedRoomCount = 0;
    public int $archivedAnnouncementCount = 0;
    public array $groups = [];
    public array $announcements = [];
    public array $statusMetrics = [];
    public array $activity = [];
    public array $attentionItems = [];
    public array $systemInfo = [];

    private const STATUS_LABELS = [
        'received' => ['icon' => '👍', 'label' => 'Recibido'],
        'done' => ['icon' => '✅', 'label' => 'Realizado'],
        'review' => ['icon' => '👀', 'label' => 'En revisión'],
        'attention' => ['icon' => '⚠️', 'label' => 'Requiere atención'],
        'question' => ['icon' => '❓', 'label' => 'Requiere aclaración'],
        'important' => ['icon' => '📌', 'label' => 'Importante'],
        'pending' => ['icon' => '⏳', 'label' => 'Pendiente'],
        'progress' => ['icon' => '🔄', 'label' => 'En proceso'],
    ];

    public function display($tpl = null): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $this->loadSystemInfo($db);
        $this->loadGeneralMetrics($db);
        $this->loadStatusMetrics($db);
        $this->loadActivity($db);
        $this->loadAttentionItems($db);
        $this->loadManagementData($db);

        parent::display($tpl);
    }

    private function loadSystemInfo(DatabaseInterface $db): void
    {
        $query = $db->getQuery(true)
            ->select([$db->quoteName('manifest_cache'), $db->quoteName('params')])
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_circularchat'));

        $extension = $db->setQuery($query)->loadAssoc() ?: [];
        $manifest = json_decode((string) ($extension['manifest_cache'] ?? ''), true) ?: [];
        $params = new Registry((string) ($extension['params'] ?? ''));

        $this->systemInfo = [
            'version' => (string) ($manifest['version'] ?? $params->get('installed_version', '0.9.3.3')),
            'updated_at' => (string) $params->get('last_update_at', ''),
            'update_type' => (string) $params->get('last_update_type', ''),
            'php_version' => PHP_VERSION,
            'joomla_version' => defined('JVERSION') ? JVERSION : '',
        ];
    }

    private function loadGeneralMetrics(DatabaseInterface $db): void
    {
        $scalarQueries = [
            'conversations' => 'SELECT COUNT(*) FROM #__circularchat_conversations WHERE published = 1',
            'messages' => 'SELECT COUNT(*) FROM #__circularchat_messages WHERE deleted = 0',
            'messages_today' => 'SELECT COUNT(*) FROM #__circularchat_messages WHERE deleted = 0 AND created_at >= CURDATE()',
            'active_users' => 'SELECT COUNT(*) FROM #__circularchat_user_status WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 24 HOUR)',
            'attachments' => "SELECT COUNT(*) FROM #__circularchat_messages WHERE deleted = 0 AND attachment_path IS NOT NULL AND attachment_path <> ''",
            'smart_objects' => "SELECT COUNT(*) FROM #__circularchat_messages WHERE deleted = 0 AND metadata IS NOT NULL AND metadata <> ''",
            'pins' => 'SELECT COUNT(*) FROM #__circularchat_message_pins',
            'status_total' => 'SELECT COUNT(*) FROM #__circularchat_message_status',
        ];

        foreach ($scalarQueries as $key => $sql) {
            try {
                $this->counts[$key] = (int) $db->setQuery($db->replacePrefix($sql))->loadResult();
            } catch (\Throwable $e) {
                $this->counts[$key] = 0;
            }
        }
    }

    private function loadStatusMetrics(DatabaseInterface $db): void
    {
        $totals = [];
        try {
            $query = $db->getQuery(true)
                ->select([$db->quoteName('status'), 'COUNT(*) AS total'])
                ->from($db->quoteName('#__circularchat_message_status'))
                ->group($db->quoteName('status'));
            foreach ((array) $db->setQuery($query)->loadAssocList() as $row) {
                $totals[(string) $row['status']] = (int) $row['total'];
            }
        } catch (\Throwable $e) {
            $totals = [];
        }

        foreach (self::STATUS_LABELS as $key => $definition) {
            $this->statusMetrics[] = [
                'key' => $key,
                'icon' => $definition['icon'],
                'label' => $definition['label'],
                'total' => (int) ($totals[$key] ?? 0),
            ];
        }
    }

    private function loadActivity(DatabaseInterface $db): void
    {
        $byDate = [];
        try {
            $query = $db->getQuery(true)
                ->select(['DATE(' . $db->quoteName('created_at') . ') AS activity_date', 'COUNT(*) AS total'])
                ->from($db->quoteName('#__circularchat_messages'))
                ->where($db->quoteName('deleted') . ' = 0')
                ->where($db->quoteName('created_at') . ' >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)')
                ->group('DATE(' . $db->quoteName('created_at') . ')')
                ->order('activity_date ASC');
            foreach ((array) $db->setQuery($query)->loadAssocList() as $row) {
                $byDate[(string) $row['activity_date']] = (int) $row['total'];
            }
        } catch (\Throwable $e) {
            $byDate = [];
        }

        $max = 1;
        for ($offset = 6; $offset >= 0; $offset--) {
            $date = date('Y-m-d', strtotime('-' . $offset . ' days'));
            $total = (int) ($byDate[$date] ?? 0);
            $max = max($max, $total);
            $this->activity[] = [
                'date' => $date,
                'label' => date('d/m', strtotime($date)),
                'total' => $total,
            ];
        }

        foreach ($this->activity as &$day) {
            $day['percent'] = (int) round(($day['total'] / $max) * 100);
        }
        unset($day);
    }

    private function loadAttentionItems(DatabaseInterface $db): void
    {
        try {
            $query = $db->getQuery(true)
                ->select([
                    's.status', 's.created_at AS status_created_at',
                    'm.id AS message_id', 'm.conversation_id', 'm.message', 'm.created_at AS message_created_at',
                    'u.name AS status_user', 'author.name AS author_name',
                    'COALESCE(NULLIF(c.title, \'\'), CONCAT(\'Conversación #\', c.id)) AS conversation_title',
                ])
                ->from('#__circularchat_message_status AS s')
                ->join('INNER', '#__circularchat_messages AS m ON m.id = s.message_id AND m.deleted = 0')
                ->join('INNER', '#__circularchat_conversations AS c ON c.id = m.conversation_id')
                ->join('LEFT', '#__users AS u ON u.id = s.user_id')
                ->join('LEFT', '#__users AS author ON author.id = m.user_id')
                ->where('s.status IN (' . implode(',', array_map([$db, 'quote'], ['attention', 'pending', 'question', 'review', 'progress'])) . ')')
                ->order('s.created_at DESC');

            $this->attentionItems = (array) $db->setQuery($query, 0, 20)->loadAssocList();
        } catch (\Throwable $e) {
            $this->attentionItems = [];
        }
    }

    private function loadManagementData(DatabaseInterface $db): void
    {
        $app = Factory::getApplication();
        $this->showArchivedRooms = (bool) $app->input->getInt('show_archived_rooms', 0);
        $this->showArchivedAnnouncements = (bool) $app->input->getInt('show_archived_announcements', 0);

        foreach (['conversations', 'messages', 'members', 'rooms', 'announcements'] as $table) {
            if (!isset($this->counts[$table])) {
                try {
                    $this->counts[$table] = (int) $db->setQuery('SELECT COUNT(*) FROM ' . $db->quoteName('#__circularchat_' . $table))->loadResult();
                } catch (\Throwable $e) {
                    $this->counts[$table] = 0;
                }
            }
        }

        $this->archivedRoomCount = (int) $db->setQuery('SELECT COUNT(*) FROM #__circularchat_rooms WHERE archived=1')->loadResult();
        $this->archivedAnnouncementCount = (int) $db->setQuery('SELECT COUNT(*) FROM #__circularchat_announcements WHERE archived=1')->loadResult();

        $roomQuery = $db->getQuery(true)
            ->select('r.*,g.title AS group_title,mg.title AS moderator_group_title,(SELECT COUNT(*) FROM #__circularchat_messages m WHERE m.conversation_id=r.conversation_id AND m.deleted=0) AS message_count')
            ->from('#__circularchat_rooms AS r')
            ->join('LEFT', '#__usergroups AS g ON g.id=r.joomla_group_id')
            ->join('LEFT', '#__usergroups AS mg ON mg.id=r.moderator_group_id')
            ->where('r.archived=' . ($this->showArchivedRooms ? 1 : 0))
            ->order('r.title');
        $this->rooms = (array) $db->setQuery($roomQuery)->loadAssocList();

        $editRoomId = $app->input->getInt('edit_room');
        if ($editRoomId > 0) {
            $this->editRoom = $db->setQuery($db->getQuery(true)->select('*')->from('#__circularchat_rooms')->where('id=' . $editRoomId))->loadAssoc() ?: null;
        }

        $this->groups = $db->setQuery($db->getQuery(true)->select('id,title')->from('#__usergroups')->where('id > 1')->order('title'))->loadAssocList();
        $query = $db->getQuery(true)
            ->select(['a.*', 'u.name AS author_name', 'g.title AS group_title',
                '(SELECT COUNT(*) FROM #__circularchat_announcement_reads ar WHERE ar.announcement_id=a.id) AS read_count',
                '(CASE WHEN a.target_type=' . $db->quote('group') . ' THEN (SELECT COUNT(DISTINCT map.user_id) FROM #__user_usergroup_map map INNER JOIN #__users tu ON tu.id=map.user_id AND tu.block=0 WHERE map.group_id=a.group_id) ELSE (SELECT COUNT(*) FROM #__users tu WHERE tu.block=0) END) AS target_count'])
            ->from('#__circularchat_announcements AS a')
            ->join('LEFT', '#__users AS u ON u.id=a.created_by')
            ->join('LEFT', '#__usergroups AS g ON g.id=a.group_id')
            ->where('a.archived=' . ($this->showArchivedAnnouncements ? 1 : 0))
            ->order('a.id DESC');
        $this->announcements = (array) $db->setQuery($query, 0, 50)->loadAssocList();
    }
}
