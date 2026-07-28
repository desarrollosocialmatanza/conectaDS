<?php
namespace Circular\Component\Circularchat\Site\Model;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseInterface;
use Throwable;

final class WorkspaceModel extends BaseDatabaseModel
{
    private function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    public function getSummary(int $userId): array
    {
        $summary = [
            'tasks_open' => 0,
            'tasks_overdue' => 0,
            'tasks_today' => 0,
            'conversations' => 0,
            'unread_messages' => 0,
            'announcements' => 0,
        ];

        try {
            $db = $this->db();
            $now = Factory::getDate()->toSql();
            $todayStart = Factory::getDate('today')->toSql();
            $todayEnd = Factory::getDate('tomorrow')->toSql();

            $query = $db->getQuery(true)
                ->select([
                    'SUM(CASE WHEN status NOT IN (' . $db->quote('completed') . ',' . $db->quote('cancelled') . ') THEN 1 ELSE 0 END) AS tasks_open',
                    'SUM(CASE WHEN status NOT IN (' . $db->quote('completed') . ',' . $db->quote('cancelled') . ') AND due_at IS NOT NULL AND due_at < ' . $db->quote($now) . ' THEN 1 ELSE 0 END) AS tasks_overdue',
                    'SUM(CASE WHEN status NOT IN (' . $db->quote('completed') . ',' . $db->quote('cancelled') . ') AND due_at >= ' . $db->quote($todayStart) . ' AND due_at < ' . $db->quote($todayEnd) . ' THEN 1 ELSE 0 END) AS tasks_today',
                ])
                ->from($db->quoteName('#__circularchat_tasks'))
                ->where($db->quoteName('assigned_to') . ' = ' . $userId);
            $db->setQuery($query);
            $row = (array) ($db->loadAssoc() ?: []);
            foreach (['tasks_open', 'tasks_overdue', 'tasks_today'] as $key) {
                $summary[$key] = (int) ($row[$key] ?? 0);
            }

            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__circularchat_members', 'm'))
                ->innerJoin($db->quoteName('#__circularchat_conversations', 'c') . ' ON c.id = m.conversation_id')
                ->where('m.user_id = ' . $userId)
                ->where('m.archived = 0')
                ->where('c.published = 1');
            $db->setQuery($query);
            $summary['conversations'] = (int) $db->loadResult();

            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__circularchat_messages', 'msg'))
                ->innerJoin($db->quoteName('#__circularchat_members', 'm') . ' ON m.conversation_id = msg.conversation_id')
                ->where('m.user_id = ' . $userId)
                ->where('m.archived = 0')
                ->where('msg.deleted = 0')
                ->where('msg.user_id <> ' . $userId)
                ->where('msg.id > m.last_read_message_id');
            $db->setQuery($query);
            $summary['unread_messages'] = (int) $db->loadResult();

            $groups = Factory::getApplication()->getIdentity()->getAuthorisedGroups();
            $target = ['a.target_type = ' . $db->quote('all')];
            if ($groups) {
                $target[] = '(a.target_type = ' . $db->quote('group') . ' AND a.group_id IN (' . implode(',', array_map('intval', $groups)) . '))';
            }
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__circularchat_announcements', 'a'))
                ->leftJoin($db->quoteName('#__circularchat_announcement_reads', 'r') . ' ON r.announcement_id = a.id AND r.user_id = ' . $userId)
                ->where('a.published = 1')
                ->where('a.archived = 0')
                ->where('(a.expires_at IS NULL OR a.expires_at >= ' . $db->quote($now) . ')')
                ->where('(' . implode(' OR ', $target) . ')')
                ->where('r.announcement_id IS NULL');
            $db->setQuery($query);
            $summary['announcements'] = (int) $db->loadResult();
        } catch (Throwable $e) {
            // El Workspace debe seguir disponible incluso durante una instalación o reparación incompleta.
        }

        return $summary;
    }

    public function getRecentTasks(int $userId, int $limit = 5): array
    {
        try {
            $db = $this->db();
            $query = $db->getQuery(true)
                ->select(['t.id', 't.title', 't.status', 't.priority', 't.due_at', 't.conversation_id', 't.fabrik_title'])
                ->from($db->quoteName('#__circularchat_tasks', 't'))
                ->where('t.assigned_to = ' . $userId)
                ->where('t.status NOT IN (' . $db->quote('completed') . ',' . $db->quote('cancelled') . ')')
                ->order('CASE WHEN t.due_at IS NULL THEN 1 ELSE 0 END, t.due_at ASC, t.updated_at DESC');
            $db->setQuery($query, 0, $limit);
            return $db->loadAssocList() ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getRecentConversations(int $userId, int $limit = 5): array
    {
        try {
            $db = $this->db();
            $query = $db->getQuery(true)
                ->select([
                    'c.id', 'c.title', 'c.type', 'c.updated_at', 'm.last_read_message_id',
                    'SUM(CASE WHEN msg.id > m.last_read_message_id AND msg.user_id <> ' . $userId . ' AND msg.deleted = 0 THEN 1 ELSE 0 END) AS unread',
                ])
                ->from($db->quoteName('#__circularchat_members', 'm'))
                ->innerJoin($db->quoteName('#__circularchat_conversations', 'c') . ' ON c.id = m.conversation_id')
                ->leftJoin($db->quoteName('#__circularchat_messages', 'msg') . ' ON msg.conversation_id = c.id')
                ->where('m.user_id = ' . $userId)
                ->where('m.archived = 0')
                ->where('c.published = 1')
                ->group('c.id, c.title, c.type, c.updated_at, m.last_read_message_id')
                ->order('c.updated_at DESC');
            $db->setQuery($query, 0, $limit);
            return $db->loadAssocList() ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
