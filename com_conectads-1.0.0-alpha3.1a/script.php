<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class Com_CircularchatInstallerScript
{
    public function postflight(string $type, $adapter): bool
    {
        if (!in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            // Crea únicamente las tablas que todavía no existen.
            $sqlFile = __DIR__ . '/sql/install.mysql.utf8.sql';
            $queries = $db->splitSql((string) file_get_contents($sqlFile));
            foreach ($queries as $query) {
                $query = trim($query);
                if ($query !== '') {
                    $db->setQuery($db->replacePrefix($query))->execute();
                }
            }

            $this->ensureMessageMetadataColumn($db);
            $this->ensureMessageAttachmentColumns($db);
            $this->ensureMessageReplyColumn($db);
            $this->migrateAnnouncementSchema($db);
            $this->ensureDashboardManagementColumns($db);
            $this->ensureInstitutionalChannelColumns($db);
            $this->ensureLinkedTaskColumns($db);
            $this->ensurePerformanceIndexes($db);
            $this->recordInstalledVersion($db, $type);

            return true;
        } catch (\Throwable $e) {
            Factory::getApplication()->enqueueMessage(
                'ConectaDS no pudo actualizar las tablas: ' . $e->getMessage(),
                'error'
            );
            return false;
        }
    }

    private function ensureMessageMetadataColumn(DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__circularchat_messages');
        $columns = $db->getTableColumns($table, false);

        if (!isset($columns['metadata'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('metadata')
                . ' LONGTEXT NULL AFTER ' . $db->quoteName('message')
            )->execute();
        }
    }


    private function ensureMessageReplyColumn(DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__circularchat_messages');
        $columns = $db->getTableColumns($table, false);
        if (!isset($columns['reply_to_message_id'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('reply_to_message_id')
                . ' BIGINT UNSIGNED NULL AFTER ' . $db->quoteName('metadata')
            )->execute();
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD INDEX ' . $db->quoteName('idx_reply_to_message')
                . ' (' . $db->quoteName('reply_to_message_id') . ')'
            )->execute();
        }
    }

    private function ensureMessageAttachmentColumns(DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__circularchat_messages');
        $columns = $db->getTableColumns($table, false);

        $definitions = [
            'attachment_path' => 'VARCHAR(500) NULL AFTER ' . $db->quoteName('message'),
            'attachment_name' => 'VARCHAR(255) NULL AFTER ' . $db->quoteName('attachment_path'),
            'attachment_type' => 'VARCHAR(100) NULL AFTER ' . $db->quoteName('attachment_name'),
            'attachment_size' => 'INT UNSIGNED NULL AFTER ' . $db->quoteName('attachment_type'),
        ];

        foreach ($definitions as $name => $definition) {
            if (!isset($columns[$name])) {
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName($table)
                    . ' ADD ' . $db->quoteName($name) . ' ' . $definition
                )->execute();
            }
        }
    }

    private function ensurePerformanceIndexes(DatabaseInterface $db): void
    {
        $definitions = [
            '#__circularchat_messages' => [
                'idx_conversation_deleted_id' => ['conversation_id', 'deleted', 'id'],
                'idx_conversation_user_created' => ['conversation_id', 'user_id', 'created_at'],
            ],
            '#__circularchat_members' => [
                'idx_user_archived_conversation' => ['user_id', 'archived', 'conversation_id'],
            ],
        ];

        foreach ($definitions as $tableName => $indexes) {
            $table = $db->replacePrefix($tableName);
            $existing = [];
            $db->setQuery('SHOW INDEX FROM ' . $db->quoteName($table));
            foreach ((array) $db->loadAssocList() as $index) {
                if (!empty($index['Key_name'])) {
                    $existing[(string) $index['Key_name']] = true;
                }
            }

            foreach ($indexes as $name => $columns) {
                if (isset($existing[$name])) {
                    continue;
                }
                $quotedColumns = implode(',', array_map([$db, 'quoteName'], $columns));
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName($table)
                    . ' ADD INDEX ' . $db->quoteName($name)
                    . ' (' . $quotedColumns . ')'
                )->execute();
            }
        }
    }

    private function migrateAnnouncementSchema(DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__circularchat_announcements');
        $columns = $db->getTableColumns($table, false);

        // Compatibilidad con la tabla creada por la versión experimental 0.5.0.
        if (!isset($columns['message'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('message') . ' TEXT NULL AFTER ' . $db->quoteName('title')
            )->execute();
        }

        if (!isset($columns['target_type'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('target_type')
                . " VARCHAR(20) NOT NULL DEFAULT 'all' AFTER " . $db->quoteName('message')
            )->execute();
        }

        if (!isset($columns['group_id'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('group_id')
                . ' INT UNSIGNED NULL AFTER ' . $db->quoteName('target_type')
            )->execute();
        }

        // Copia los datos anteriores si existían las columnas de la versión experimental.
        $columns = $db->getTableColumns($table, false);
        if (isset($columns['body'])) {
            $db->setQuery(
                'UPDATE ' . $db->quoteName($table)
                . ' SET ' . $db->quoteName('message') . ' = ' . $db->quoteName('body')
                . ' WHERE (' . $db->quoteName('message') . ' IS NULL OR ' . $db->quoteName('message') . " = '')"
            )->execute();

            // La versión experimental creó body como NOT NULL sin valor por defecto.
            // Se vuelve nullable para que las versiones nuevas puedan insertar en message.
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' MODIFY ' . $db->quoteName('body') . ' TEXT NULL'
            )->execute();
        }

        if (isset($columns['target_group_id'])) {
            $db->setQuery(
                'UPDATE ' . $db->quoteName($table)
                . ' SET ' . $db->quoteName('group_id') . ' = ' . $db->quoteName('target_group_id') . ','
                . ' ' . $db->quoteName('target_type') . ' = CASE'
                . ' WHEN ' . $db->quoteName('target_group_id') . " IS NULL THEN 'all' ELSE 'group' END"
            )->execute();
        }

        $reads = $db->replacePrefix('#__circularchat_announcement_reads');
        $readColumns = $db->getTableColumns($reads, false);
        if (!isset($readColumns['ip_address'])) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($reads)
                . ' ADD ' . $db->quoteName('ip_address') . ' VARCHAR(45) NULL AFTER ' . $db->quoteName('read_at')
            )->execute();
        }
    }

    private function ensureDashboardManagementColumns(DatabaseInterface $db): void
    {
        $definitions = [
            '#__circularchat_rooms' => ['archived' => 'TINYINT NOT NULL DEFAULT 0 AFTER ' . $db->quoteName('published')],
            '#__circularchat_announcements' => ['archived' => 'TINYINT NOT NULL DEFAULT 0 AFTER ' . $db->quoteName('published')],
        ];

        foreach ($definitions as $tableName => $columnsToAdd) {
            $table = $db->replacePrefix($tableName);
            $columns = $db->getTableColumns($table, false);
            foreach ($columnsToAdd as $name => $definition) {
                if (!isset($columns[$name])) {
                    $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD ' . $db->quoteName($name) . ' ' . $definition)->execute();
                }
            }
        }
    }


    private function ensureInstitutionalChannelColumns(DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__circularchat_rooms');
        $columns = $db->getTableColumns($table, false);
        $definitions = [
            'channel_kind' => "VARCHAR(30) NOT NULL DEFAULT 'team' AFTER " . $db->quoteName('archived'),
            'posting_mode' => "VARCHAR(30) NOT NULL DEFAULT 'members' AFTER " . $db->quoteName('channel_kind'),
            'moderator_group_id' => 'INT UNSIGNED NULL AFTER ' . $db->quoteName('posting_mode'),
        ];
        foreach ($definitions as $name => $definition) {
            if (!isset($columns[$name])) {
                $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD ' . $db->quoteName($name) . ' ' . $definition)->execute();
            }
        }
        $existing = [];
        $db->setQuery('SHOW INDEX FROM ' . $db->quoteName($table));
        foreach ((array) $db->loadAssocList() as $index) {
            if (!empty($index['Key_name'])) $existing[(string)$index['Key_name']] = true;
        }
        if (!isset($existing['idx_channel_kind'])) {
            $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD INDEX ' . $db->quoteName('idx_channel_kind') . ' (' . $db->quoteName('channel_kind') . ')')->execute();
        }
        if (!isset($existing['idx_moderator_group'])) {
            $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD INDEX ' . $db->quoteName('idx_moderator_group') . ' (' . $db->quoteName('moderator_group_id') . ')')->execute();
        }
    }


    private function ensureLinkedTaskColumns(DatabaseInterface $db): void
    {
        $table = $db->replacePrefix('#__circularchat_tasks');
        $columns = $db->getTableColumns($table, false);
        $definitions = [
            'fabrik_list_id' => 'INT UNSIGNED NULL AFTER ' . $db->quoteName('completed_at'),
            'fabrik_row_id' => 'BIGINT UNSIGNED NULL AFTER ' . $db->quoteName('fabrik_list_id'),
            'fabrik_url' => 'TEXT NULL AFTER ' . $db->quoteName('fabrik_row_id'),
            'fabrik_title' => 'VARCHAR(240) NULL AFTER ' . $db->quoteName('fabrik_url'),
            'fabrik_profile_id' => 'INT UNSIGNED NULL AFTER ' . $db->quoteName('fabrik_title'),
        ];
        foreach ($definitions as $name => $definition) {
            if (!isset($columns[$name])) {
                $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD ' . $db->quoteName($name) . ' ' . $definition)->execute();
            }
        }
        $indexes=[]; $db->setQuery('SHOW INDEX FROM ' . $db->quoteName($table));
        foreach ((array)$db->loadAssocList() as $index) { if (!empty($index['Key_name'])) $indexes[(string)$index['Key_name']]=true; }
        if (!isset($indexes['idx_fabrik_record'])) {
            $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD INDEX ' . $db->quoteName('idx_fabrik_record') . ' (' . $db->quoteName('fabrik_list_id') . ',' . $db->quoteName('fabrik_row_id') . ')')->execute();
        }
    }

    private function recordInstalledVersion(DatabaseInterface $db, string $type): void
    {
        $query = $db->getQuery(true)
            ->select([$db->quoteName('extension_id'), $db->quoteName('params')])
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_circularchat'));
        $extension = $db->setQuery($query)->loadAssoc();
        if (!$extension) {
            return;
        }

        $params = json_decode((string) ($extension['params'] ?? ''), true);
        if (!is_array($params)) {
            $params = [];
        }
        $params['installed_version'] = '1.0.0-alpha3.1a';
        $params['last_update_at'] = Factory::getDate()->format('Y-m-d H:i:s');
        $params['last_update_type'] = $type;

        $update = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)))
            ->where($db->quoteName('extension_id') . ' = ' . (int) $extension['extension_id']);
        $db->setQuery($update)->execute();
    }

}
