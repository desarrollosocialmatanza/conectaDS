CREATE TABLE IF NOT EXISTS `#__circularchat_conversations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL DEFAULT 'direct',
  `room_id` int unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `created_by` int unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `published` tinyint NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_room_id` (`room_id`), KEY `idx_type_updated` (`type`,`updated_at`), KEY `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__circularchat_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `joined_at` datetime NOT NULL,
  `last_read_message_id` bigint unsigned NOT NULL DEFAULT 0,
  `muted` tinyint NOT NULL DEFAULT 0,
  `archived` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_conversation_user` (`conversation_id`,`user_id`), KEY `idx_user` (`user_id`), KEY `idx_user_archived` (`user_id`,`archived`), KEY `idx_user_archived_conversation` (`user_id`,`archived`,`conversation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__circularchat_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `message` text NOT NULL,
  `metadata` longtext DEFAULT NULL,
  `reply_to_message_id` bigint unsigned DEFAULT NULL,
  `attachment_path` varchar(500) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `attachment_type` varchar(100) DEFAULT NULL,
  `attachment_size` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `edited_at` datetime DEFAULT NULL,
  `deleted` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), KEY `idx_reply_to_message` (`reply_to_message_id`), KEY `idx_conversation_id` (`conversation_id`,`id`), KEY `idx_conversation_deleted_id` (`conversation_id`,`deleted`,`id`), KEY `idx_conversation_user_created` (`conversation_id`,`user_id`,`created_at`), KEY `idx_user_created` (`user_id`,`created_at`), FULLTEXT KEY `ft_message` (`message`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__circularchat_user_status` (
  `user_id` int unsigned NOT NULL,
  `last_seen` datetime NOT NULL,
  PRIMARY KEY (`user_id`), KEY `idx_last_seen` (`last_seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__circularchat_rooms` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `joomla_group_id` int unsigned NOT NULL,
  `conversation_id` int unsigned NOT NULL,
  `published` tinyint NOT NULL DEFAULT 1,
  `archived` tinyint NOT NULL DEFAULT 0,
  `channel_kind` varchar(30) NOT NULL DEFAULT 'team',
  `posting_mode` varchar(30) NOT NULL DEFAULT 'members',
  `moderator_group_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uniq_group_room` (`joomla_group_id`), UNIQUE KEY `uniq_conversation` (`conversation_id`), KEY `idx_published` (`published`), KEY `idx_channel_kind` (`channel_kind`), KEY `idx_moderator_group` (`moderator_group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__circularchat_announcements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `target_type` varchar(20) NOT NULL DEFAULT 'all',
  `group_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `published` tinyint NOT NULL DEFAULT 1,
  `archived` tinyint NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`), KEY `idx_active` (`published`,`expires_at`), KEY `idx_target` (`target_type`,`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__circularchat_announcement_reads` (
  `announcement_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `read_at` datetime NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`announcement_id`,`user_id`), KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__circularchat_share_profiles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `provider` varchar(50) NOT NULL DEFAULT 'fabrik',
  `provider_key` varchar(190) NOT NULL,
  `enabled` tinyint NOT NULL DEFAULT 1,
  `icon` varchar(100) DEFAULT NULL,
  `color` varchar(30) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `primary_field` varchar(190) DEFAULT NULL,
  `secondary_field` varchar(190) DEFAULT NULL,
  `tertiary_field` varchar(190) DEFAULT NULL,
  `status_field` varchar(190) DEFAULT NULL,
  `description_field` varchar(190) DEFAULT NULL,
  `preview_record` longtext DEFAULT NULL,
  `extra_config` longtext DEFAULT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  `created` datetime DEFAULT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_provider_key` (`provider`,`provider_key`),
  KEY `idx_enabled_ordering` (`enabled`,`ordering`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `#__circularchat_message_pins` (
  `conversation_id` int unsigned NOT NULL,
  `message_id` bigint unsigned NOT NULL,
  `pinned_by` int unsigned NOT NULL,
  `pinned_at` datetime NOT NULL,
  PRIMARY KEY (`conversation_id`,`message_id`),
  KEY `idx_message` (`message_id`),
  KEY `idx_pinned_at` (`conversation_id`,`pinned_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `#__circularchat_message_status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `status` varchar(30) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_message_user_status` (`message_id`,`user_id`,`status`),
  KEY `idx_message_status` (`message_id`,`status`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `idx_user_created` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `#__circularchat_poll_votes` (
  `poll_message_id` bigint unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `option_index` smallint unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`poll_message_id`,`user_id`),
  KEY `idx_poll_option` (`poll_message_id`,`option_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `#__circularchat_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` int unsigned NOT NULL,
  `message_id` bigint unsigned DEFAULT NULL,
  `title` varchar(240) NOT NULL,
  `description` text DEFAULT NULL,
  `assigned_to` int unsigned DEFAULT NULL,
  `created_by` int unsigned NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `due_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `fabrik_list_id` int unsigned DEFAULT NULL,
  `fabrik_row_id` bigint unsigned DEFAULT NULL,
  `fabrik_url` text DEFAULT NULL,
  `fabrik_title` varchar(240) DEFAULT NULL,
  `fabrik_profile_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_task_message` (`message_id`),
  KEY `idx_conversation_status` (`conversation_id`,`status`),
  KEY `idx_assigned_status_due` (`assigned_to`,`status`,`due_at`),
  KEY `idx_created_by` (`created_by`),
  KEY `idx_fabrik_record` (`fabrik_list_id`,`fabrik_row_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__circularchat_task_comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `comment` varchar(1000) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_task_created` (`task_id`,`created_at`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `#__circularchat_automation_rules` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `trigger_type` varchar(40) NOT NULL,
  `conditions` longtext DEFAULT NULL,
  `actions` longtext NOT NULL,
  `enabled` tinyint NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `last_run_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified_at` datetime DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_enabled_trigger` (`enabled`,`trigger_type`,`ordering`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__circularchat_automation_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rule_id` int unsigned NOT NULL,
  `dedup_key` varchar(190) NOT NULL,
  `status` varchar(20) NOT NULL,
  `message` varchar(1000) DEFAULT NULL,
  `context` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rule_dedup_success` (`rule_id`,`dedup_key`,`status`),
  KEY `idx_rule_created` (`rule_id`,`created_at`),
  KEY `idx_status_created` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
