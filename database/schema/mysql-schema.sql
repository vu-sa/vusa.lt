/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `log_name` varchar(125) DEFAULT NULL,
  `description` text NOT NULL,
  `subject_type` varchar(125) DEFAULT NULL,
  `event` varchar(125) DEFAULT NULL,
  `subject_id` varchar(26) DEFAULT NULL,
  `root_subject_type` varchar(125) DEFAULT NULL,
  `root_subject_id` varchar(26) DEFAULT NULL,
  `causer_type` varchar(125) DEFAULT NULL,
  `causer_id` varchar(26) DEFAULT NULL,
  `attribute_changes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attribute_changes`)),
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject` (`subject_type`,`subject_id`),
  KEY `causer` (`causer_type`,`causer_id`),
  KEY `activity_log_log_name_index` (`log_name`),
  KEY `root_subject` (`root_subject_type`,`root_subject_id`),
  KEY `activity_log_causer_created_idx` (`causer_type`,`causer_id`,`created_at`),
  KEY `activity_log_root_created_idx` (`root_subject_type`,`root_subject_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `advent_doors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `advent_doors` (
  `id` char(26) NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `user_id` char(26) NOT NULL,
  `day` tinyint(3) unsigned NOT NULL,
  `opened_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `advent_doors_year_user_id_day_unique` (`year`,`user_id`,`day`),
  KEY `advent_doors_user_id_foreign` (`user_id`),
  CONSTRAINT `advent_doors_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `agenda_item_handoffs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `agenda_item_handoffs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `origin_item_id` char(26) NOT NULL,
  `institution_id` char(26) NOT NULL,
  `agenda_item_id` char(26) DEFAULT NULL,
  `dismissed_at` timestamp NULL DEFAULT NULL,
  `dismissed_by` char(26) DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `agenda_item_handoffs_origin_item_id_institution_id_unique` (`origin_item_id`,`institution_id`),
  KEY `agenda_item_handoffs_institution_id_foreign` (`institution_id`),
  KEY `agenda_item_handoffs_agenda_item_id_foreign` (`agenda_item_id`),
  KEY `agenda_item_handoffs_dismissed_by_foreign` (`dismissed_by`),
  CONSTRAINT `agenda_item_handoffs_agenda_item_id_foreign` FOREIGN KEY (`agenda_item_id`) REFERENCES `agenda_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `agenda_item_handoffs_dismissed_by_foreign` FOREIGN KEY (`dismissed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `agenda_item_handoffs_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `agenda_item_handoffs_origin_item_id_foreign` FOREIGN KEY (`origin_item_id`) REFERENCES `agenda_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `agenda_item_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `agenda_item_notes` (
  `id` char(26) NOT NULL,
  `agenda_item_id` char(26) NOT NULL,
  `yjs_state` longtext DEFAULT NULL,
  `notes_html` longtext DEFAULT NULL,
  `version` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `agenda_item_notes_agenda_item_id_unique` (`agenda_item_id`),
  KEY `agenda_item_notes_updated_by_foreign` (`updated_by`),
  CONSTRAINT `agenda_item_notes_agenda_item_id_foreign` FOREIGN KEY (`agenda_item_id`) REFERENCES `agenda_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `agenda_item_notes_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `agenda_item_problem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `agenda_item_problem` (
  `agenda_item_id` char(26) NOT NULL,
  `problem_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`agenda_item_id`,`problem_id`),
  KEY `agenda_item_problem_problem_id_foreign` (`problem_id`),
  CONSTRAINT `agenda_item_problem_agenda_item_id_foreign` FOREIGN KEY (`agenda_item_id`) REFERENCES `agenda_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `agenda_item_problem_problem_id_foreign` FOREIGN KEY (`problem_id`) REFERENCES `problems` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `agenda_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `agenda_items` (
  `id` char(26) NOT NULL,
  `meeting_id` char(26) NOT NULL,
  `matter_id` char(26) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `order` int(11) NOT NULL DEFAULT 0,
  `brought_by_students` tinyint(1) NOT NULL DEFAULT 0,
  `type` varchar(125) DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `student_position` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`student_position`)),
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `public_title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`public_title`)),
  `template` varchar(50) DEFAULT NULL,
  `template_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`template_data`)),
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `confirmed_by` char(26) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `agenda_items_meeting_id_foreign` (`meeting_id`),
  KEY `agenda_items_matter_id_foreign` (`matter_id`),
  KEY `agenda_items_order_index` (`order`),
  KEY `agenda_items_template_index` (`template`),
  KEY `agenda_items_confirmed_by_foreign` (`confirmed_by`),
  CONSTRAINT `agenda_items_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `agenda_items_meeting_id_foreign` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `approval_flows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `approval_flows` (
  `id` char(26) NOT NULL,
  `name` varchar(125) NOT NULL,
  `flowable_type` varchar(125) DEFAULT NULL,
  `flowable_id` char(26) DEFAULT NULL,
  `steps` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`steps`)),
  `is_sequential` tinyint(1) NOT NULL DEFAULT 1,
  `escalation_days` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `approval_flows_flowable_type_flowable_id_index` (`flowable_type`,`flowable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `approvals` (
  `id` char(26) NOT NULL,
  `approvable_type` varchar(125) NOT NULL,
  `approvable_id` char(26) NOT NULL,
  `user_id` char(26) DEFAULT NULL,
  `decision` varchar(125) NOT NULL,
  `step` int(10) unsigned NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `reverted_at` timestamp NULL DEFAULT NULL,
  `reverted_by_id` char(26) DEFAULT NULL,
  `reversion_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_name` varchar(125) DEFAULT NULL,
  `reverted_by_name` varchar(125) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `approvals_approvable_type_approvable_id_index` (`approvable_type`,`approvable_id`),
  KEY `approvals_approvable_type_approvable_id_step_index` (`approvable_type`,`approvable_id`,`step`),
  KEY `approvals_reverted_by_id_foreign` (`reverted_by_id`),
  KEY `approvals_user_id_foreign` (`user_id`),
  CONSTRAINT `approvals_reverted_by_id_foreign` FOREIGN KEY (`reverted_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `approvals_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `banners` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci NOT NULL,
  `link_url` text NOT NULL,
  `lang` varchar(2) CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci NOT NULL DEFAULT 'lt',
  `order` int(11) NOT NULL,
  `is_active` int(11) NOT NULL DEFAULT 1,
  `tenant_id` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `banners_order_padalinys_id_unique` (`order`,`tenant_id`),
  KEY `banners_padalinys_id_foreign` (`tenant_id`),
  CONSTRAINT `banners_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cadences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cadences` (
  `id` char(26) NOT NULL,
  `institution_id` char(26) DEFAULT NULL,
  `start_meeting_id` char(26) DEFAULT NULL,
  `end_meeting_id` char(26) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cadences_institution_id_start_date_unique` (`institution_id`,`start_date`),
  KEY `cadences_start_meeting_id_foreign` (`start_meeting_id`),
  KEY `cadences_end_meeting_id_foreign` (`end_meeting_id`),
  CONSTRAINT `cadences_end_meeting_id_foreign` FOREIGN KEY (`end_meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cadences_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cadences_start_meeting_id_foreign` FOREIGN KEY (`start_meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `calendar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calendar` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `permalink` longtext DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `location` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`location`)),
  `is_remote` tinyint(1) NOT NULL DEFAULT 0,
  `organizer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`organizer`)),
  `cto_url` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'URL for Call To Action' CHECK (json_valid(`cto_url`)),
  `facebook_url` text DEFAULT NULL,
  `main_image_focal_point` varchar(20) DEFAULT NULL,
  `is_draft` tinyint(1) NOT NULL DEFAULT 0,
  `is_all_day` tinyint(1) NOT NULL DEFAULT 0,
  `is_international` tinyint(1) NOT NULL DEFAULT 0,
  `hero_style` varchar(20) NOT NULL DEFAULT 'card',
  `date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `event_type_id` bigint(20) unsigned DEFAULT NULL,
  `tenant_id` int(10) unsigned NOT NULL DEFAULT 16,
  `meeting_id` char(26) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `registration_form_id` bigint(20) unsigned DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calendar_padalinys_id_foreign` (`tenant_id`),
  KEY `calendar_meeting_id_index` (`meeting_id`),
  KEY `calendar_event_type_id_foreign` (`event_type_id`),
  CONSTRAINT `calendar_event_type_id_foreign` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_meeting_id_foreign` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `calendar_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `comment_poll_votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comment_poll_votes` (
  `id` char(26) NOT NULL,
  `comment_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `option_id` varchar(125) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `comment_poll_votes_comment_id_user_id_option_id_unique` (`comment_id`,`user_id`,`option_id`),
  KEY `comment_poll_votes_comment_id_option_id_index` (`comment_id`,`option_id`),
  KEY `comment_poll_votes_user_id_foreign` (`user_id`),
  CONSTRAINT `comment_poll_votes_comment_id_foreign` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comment_poll_votes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `comment_reactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comment_reactions` (
  `id` char(26) NOT NULL,
  `comment_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `emoji` varchar(125) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `comment_reactions_comment_id_user_id_emoji_unique` (`comment_id`,`user_id`,`emoji`),
  KEY `comment_reactions_comment_id_emoji_index` (`comment_id`,`emoji`),
  KEY `comment_reactions_user_id_foreign` (`user_id`),
  CONSTRAINT `comment_reactions_comment_id_foreign` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comment_reactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` char(26) NOT NULL,
  `parent_id` char(26) DEFAULT NULL,
  `thread_root_id` char(26) DEFAULT NULL,
  `commentable_type` varchar(125) NOT NULL,
  `commentable_id` char(36) NOT NULL,
  `user_id` char(26) DEFAULT NULL,
  `kind` varchar(125) NOT NULL DEFAULT 'comment',
  `title` varchar(160) DEFAULT NULL,
  `body` text NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `mentioned_user_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`mentioned_user_ids`)),
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_by` char(26) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `erased_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `author_dutiable_id` char(26) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_commentable_type_commentable_id_created_at_index` (`commentable_type`,`commentable_id`,`created_at`),
  KEY `comments_thread_root_id_index` (`thread_root_id`),
  KEY `comments_parent_id_index` (`parent_id`),
  KEY `comments_user_id_index` (`user_id`),
  KEY `comments_resolved_at_index` (`resolved_at`),
  KEY `comments_resolved_by_foreign` (`resolved_by`),
  KEY `comments_author_dutiable_id_foreign` (`author_dutiable_id`),
  KEY `comments_commentable_type_commentable_id_kind_index` (`commentable_type`,`commentable_id`,`kind`),
  CONSTRAINT `comments_author_dutiable_id_foreign` FOREIGN KEY (`author_dutiable_id`) REFERENCES `dutiables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `comments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `comments_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_editor_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_editor_drafts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(26) NOT NULL,
  `kind` varchar(8) NOT NULL,
  `identity` varchar(48) NOT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot`)),
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `content_editor_draft_identity` (`user_id`,`kind`,`identity`),
  KEY `content_editor_drafts_updated_at_index` (`updated_at`),
  CONSTRAINT `content_editor_drafts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_parts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `content_parts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `content_id` bigint(20) unsigned NOT NULL,
  `type` varchar(125) NOT NULL,
  `json_content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`json_content`)),
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `content_parts_content_id_foreign` (`content_id`),
  CONSTRAINT `content_parts_content_id_foreign` FOREIGN KEY (`content_id`) REFERENCES `contents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `daily_device_metrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `daily_device_metrics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `phone_logins` int(10) unsigned NOT NULL DEFAULT 0,
  `tablet_logins` int(10) unsigned NOT NULL DEFAULT 0,
  `desktop_logins` int(10) unsigned NOT NULL DEFAULT 0,
  `pwa_launches` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `daily_device_metrics_date_unique` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(500) NOT NULL,
  `title` varchar(500) NOT NULL,
  `sharepoint_id` varchar(50) NOT NULL,
  `eTag` varchar(125) DEFAULT NULL,
  `document_date` date DEFAULT NULL,
  `institution_id` char(26) DEFAULT NULL,
  `meeting_id` char(26) DEFAULT NULL,
  `content_type` varchar(125) DEFAULT NULL,
  `language` varchar(125) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `anonymous_url` text DEFAULT NULL,
  `link_url` text DEFAULT NULL,
  `sharepoint_permission_id` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `removed_from_sharepoint_at` timestamp NULL DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` char(26) DEFAULT NULL,
  `sharepoint_site_id` varchar(50) NOT NULL,
  `sharepoint_list_id` varchar(50) NOT NULL,
  `sharepoint_drive_item_id` varchar(100) DEFAULT NULL,
  `sharepoint_path` varchar(1000) DEFAULT NULL,
  `sharepoint_web_url` text DEFAULT NULL,
  `sharepoint_modified_at` timestamp NULL DEFAULT NULL,
  `sharepoint_institution_label` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `checked_at` timestamp NULL DEFAULT NULL,
  `sync_status` varchar(125) NOT NULL DEFAULT 'pending' COMMENT 'Status of SharePoint sync: pending, syncing, success, failed',
  `sync_error_message` text DEFAULT NULL COMMENT 'Error message from failed sync attempts',
  `sync_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT 'Number of sync attempts made',
  `last_sync_attempt_at` timestamp NULL DEFAULT NULL COMMENT 'Timestamp of last sync attempt',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `effective_date` date DEFAULT NULL,
  `expiration_date` date DEFAULT NULL,
  `thumbnail_path` varchar(125) DEFAULT NULL,
  `thumbnail_etag` varchar(125) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `documents_sharepoint_id_unique` (`sharepoint_id`),
  KEY `documents_institution_id_foreign` (`institution_id`),
  KEY `documents_content_type_index` (`content_type`),
  KEY `documents_language_index` (`language`),
  KEY `documents_meeting_id_index` (`meeting_id`),
  KEY `documents_published_by_foreign` (`published_by`),
  KEY `documents_status_index` (`status`),
  KEY `documents_sharepoint_drive_item_id_index` (`sharepoint_drive_item_id`),
  CONSTRAINT `documents_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `documents_meeting_id_foreign` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `documents_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dutiable_study_program`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dutiable_study_program` (
  `dutiable_id` char(26) NOT NULL,
  `study_program_id` char(26) NOT NULL,
  `position` smallint(5) unsigned NOT NULL,
  PRIMARY KEY (`dutiable_id`,`study_program_id`),
  KEY `dutiable_study_program_study_program_id_index` (`study_program_id`),
  CONSTRAINT `dutiable_study_program_dutiable_id_foreign` FOREIGN KEY (`dutiable_id`) REFERENCES `dutiables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dutiable_study_program_study_program_id_foreign` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dutiables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dutiables` (
  `id` char(26) NOT NULL,
  `via_dutiable_id` char(26) DEFAULT NULL,
  `duty_id` char(26) NOT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `dutiable_id` char(26) NOT NULL,
  `dutiable_type` varchar(125) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `study_program_note` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`study_program_note`)),
  `additional_email` varchar(125) DEFAULT NULL,
  `additional_photo` varchar(125) DEFAULT NULL,
  `additional_photo_focal_point` varchar(20) DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `use_original_duty_name` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ended_by_institution_deactivation` tinyint(1) NOT NULL DEFAULT 0,
  `assignment_origin` varchar(20) NOT NULL DEFAULT 'unknown',
  `languages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`languages`)),
  `study_degrees` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`study_degrees`)),
  PRIMARY KEY (`id`),
  KEY `duties_users_duty_id_foreign` (`duty_id`),
  KEY `duties_users_user_id_foreign` (`dutiable_id`),
  KEY `dutiables_via_dutiable_id_foreign` (`via_dutiable_id`),
  KEY `dutiables_tenant_id_foreign` (`tenant_id`),
  KEY `dutiables_type_id_end_idx` (`dutiable_type`,`dutiable_id`,`end_date`),
  KEY `dutiables_duty_type_end_idx` (`duty_id`,`dutiable_type`,`end_date`),
  KEY `dutiables_end_date_index` (`end_date`),
  CONSTRAINT `dutiables_duty_id_foreign` FOREIGN KEY (`duty_id`) REFERENCES `duties` (`id`),
  CONSTRAINT `dutiables_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dutiables_via_dutiable_id_foreign` FOREIGN KEY (`via_dutiable_id`) REFERENCES `dutiables` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duties` (
  `id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `institution_id` char(26) NOT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Order of duty in institution',
  `email` varchar(255) DEFAULT NULL COMMENT 'Commonly the @vusa.lt email address, which is used as the OAuth login. Personal mail is stored in users.email.',
  `contacts_grouping` varchar(125) NOT NULL DEFAULT 'none',
  `places_to_occupy` int(10) unsigned DEFAULT NULL COMMENT 'Manually maintained informational seat count',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `duties_institution_id_foreign` (`institution_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duty_duty_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duty_duty_type` (
  `duty_id` char(26) NOT NULL,
  `duty_type_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`duty_id`,`duty_type_id`),
  KEY `duty_duty_type_duty_type_id_foreign` (`duty_type_id`),
  CONSTRAINT `duty_duty_type_duty_id_foreign` FOREIGN KEY (`duty_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `duty_duty_type_duty_type_id_foreign` FOREIGN KEY (`duty_type_id`) REFERENCES `duty_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duty_names`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duty_names` (
  `id` char(26) NOT NULL,
  `duty_id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `used_until` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `duty_names_duty_id_used_until_index` (`duty_id`,`used_until`),
  CONSTRAINT `duty_names_duty_id_foreign` FOREIGN KEY (`duty_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duty_successions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duty_successions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `predecessor_id` char(26) NOT NULL,
  `successor_id` char(26) NOT NULL,
  `effective_on` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `duty_successions_link_unique` (`predecessor_id`,`successor_id`,`effective_on`),
  KEY `duty_successions_successor_id_foreign` (`successor_id`),
  CONSTRAINT `duty_successions_predecessor_id_foreign` FOREIGN KEY (`predecessor_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `duty_successions_successor_id_foreign` FOREIGN KEY (`successor_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duty_tenant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duty_tenant` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `duty_id` char(26) NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `quota` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `duty_tenant_duty_id_tenant_id_unique` (`duty_id`,`tenant_id`),
  KEY `duty_tenant_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `duty_tenant_duty_id_foreign` FOREIGN KEY (`duty_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `duty_tenant_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `duty_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `duty_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `extra_attributes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra_attributes`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `duty_types_parent_id_foreign` (`parent_id`),
  CONSTRAINT `duty_types_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `duty_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `emblems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `emblems` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alias` varchar(125) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`description`)),
  `hung_line` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`hung_line`)),
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `used_from` smallint(5) unsigned DEFAULT NULL,
  `used_until` smallint(5) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emblems_alias_unique` (`alias`),
  KEY `emblems_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `emblems_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `event_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `slug` varchar(125) NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_types_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ex_officio_duties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ex_officio_duties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_duty_id` char(26) NOT NULL,
  `target_duty_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ex_officio_duties_source_duty_id_target_duty_id_unique` (`source_duty_id`,`target_duty_id`),
  KEY `ex_officio_duties_target_duty_id_foreign` (`target_duty_id`),
  CONSTRAINT `ex_officio_duties_source_duty_id_foreign` FOREIGN KEY (`source_duty_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ex_officio_duties_target_duty_id_foreign` FOREIGN KEY (`target_duty_id`) REFERENCES `duties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `field_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `field_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` bigint(20) unsigned NOT NULL,
  `form_field_id` bigint(20) unsigned NOT NULL,
  `response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`response`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `field_responses_registration_id_foreign` (`registration_id`),
  KEY `field_responses_form_field_id_foreign` (`form_field_id`),
  CONSTRAINT `field_responses_form_field_id_foreign` FOREIGN KEY (`form_field_id`) REFERENCES `form_fields` (`id`) ON DELETE CASCADE,
  CONSTRAINT `field_responses_registration_id_foreign` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fileable_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fileable_files` (
  `id` char(26) NOT NULL,
  `fileable_type` varchar(125) NOT NULL,
  `fileable_id` char(26) NOT NULL,
  `sharepoint_id` varchar(125) NOT NULL COMMENT 'SharePoint drive item ID',
  `sharepoint_path` text DEFAULT NULL COMMENT 'Canonical path in SharePoint',
  `name` varchar(125) NOT NULL COMMENT 'Original filename',
  `file_type` varchar(125) DEFAULT NULL COMMENT 'Semantic type: protokolas, ataskaita, etc.',
  `mime_type` varchar(125) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned DEFAULT NULL,
  `file_date` timestamp NULL DEFAULT NULL COMMENT 'Document date (not upload date)',
  `description` text DEFAULT NULL,
  `public_link` varchar(125) DEFAULT NULL COMMENT 'SharePoint anonymous sharing link',
  `public_link_permission_id` varchar(125) DEFAULT NULL COMMENT 'SharePoint permission behind public_link, deleted to revoke it',
  `public_link_expires_at` timestamp NULL DEFAULT NULL,
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `deleted_externally_at` timestamp NULL DEFAULT NULL COMMENT 'Set when file deleted in SharePoint',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fileable_files_fileable_type_fileable_id_index` (`fileable_type`,`fileable_id`),
  KEY `fileable_files_sharepoint_id_index` (`sharepoint_id`),
  KEY `fileable_files_file_type_index` (`file_type`),
  KEY `fileable_files_deleted_externally_at_index` (`deleted_externally_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `form_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_fields` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` char(26) NOT NULL,
  `label` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`label`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `type` varchar(125) NOT NULL,
  `subtype` varchar(125) DEFAULT NULL,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `order` int(11) NOT NULL DEFAULT 0,
  `default_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`default_value`)),
  `placeholder` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`placeholder`)),
  `use_model_options` tinyint(1) NOT NULL DEFAULT 0,
  `option_source` varchar(125) DEFAULT NULL,
  `options_model` varchar(125) DEFAULT NULL,
  `options_model_field` varchar(125) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `form_fields_form_id_order_index` (`form_id`,`order`),
  CONSTRAINT `form_fields_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `forms` (
  `id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `tenant_id` int(10) unsigned NOT NULL,
  `path` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'URL path for visible forms' CHECK (json_valid(`path`)),
  `publish_time` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `forms_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `forms_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `goal_problem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `goal_problem` (
  `goal_id` char(26) NOT NULL,
  `problem_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`goal_id`,`problem_id`),
  KEY `goal_problem_problem_id_foreign` (`problem_id`),
  CONSTRAINT `goal_problem_goal_id_foreign` FOREIGN KEY (`goal_id`) REFERENCES `goals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `goal_problem_problem_id_foreign` FOREIGN KEY (`problem_id`) REFERENCES `problems` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `goals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `goals` (
  `id` char(26) NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `cadence_id` char(26) DEFAULT NULL,
  `responsible_duty_id` char(26) DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `expected_result` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`expected_result`)),
  `evaluation` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evaluation`)),
  `status` varchar(125) NOT NULL DEFAULT 'planned',
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `goals_tenant_id_foreign` (`tenant_id`),
  KEY `goals_cadence_id_foreign` (`cadence_id`),
  KEY `goals_responsible_duty_id_foreign` (`responsible_duty_id`),
  KEY `goals_created_by_foreign` (`created_by`),
  KEY `goals_status_index` (`status`),
  CONSTRAINT `goals_cadence_id_foreign` FOREIGN KEY (`cadence_id`) REFERENCES `cadences` (`id`) ON DELETE SET NULL,
  CONSTRAINT `goals_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `goals_responsible_duty_id_foreign` FOREIGN KEY (`responsible_duty_id`) REFERENCES `duties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `goals_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_activity_request_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_activity_request_results` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` char(26) NOT NULL,
  `meeting_id` char(26) DEFAULT NULL,
  `check_in_id` char(26) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `institution_activity_request_results_request_id_foreign` (`request_id`),
  KEY `institution_activity_request_results_meeting_id_foreign` (`meeting_id`),
  KEY `institution_activity_request_results_check_in_id_foreign` (`check_in_id`),
  CONSTRAINT `institution_activity_request_results_check_in_id_foreign` FOREIGN KEY (`check_in_id`) REFERENCES `institution_check_ins` (`id`) ON DELETE SET NULL,
  CONSTRAINT `institution_activity_request_results_meeting_id_foreign` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `institution_activity_request_results_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `institution_activity_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_activity_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_activity_requests` (
  `id` char(26) NOT NULL,
  `send_id` char(26) NOT NULL,
  `institution_id` char(26) NOT NULL,
  `recipient_id` char(26) NOT NULL,
  `requested_by_id` char(26) DEFAULT NULL,
  `task_id` char(26) DEFAULT NULL,
  `period_start` date NOT NULL,
  `note` text DEFAULT NULL,
  `answer` varchar(125) DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `meeting_id` char(26) DEFAULT NULL,
  `check_in_id` char(26) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `campaign_type` varchar(125) NOT NULL DEFAULT 'activity_confirmation',
  `period_end` date DEFAULT NULL,
  `locale` varchar(5) DEFAULT NULL,
  `resolution_source` varchar(125) DEFAULT NULL,
  `resolved_by_request_id` char(26) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `institution_activity_requests_recipient_id_foreign` (`recipient_id`),
  KEY `institution_activity_requests_requested_by_id_foreign` (`requested_by_id`),
  KEY `institution_activity_requests_task_id_foreign` (`task_id`),
  KEY `institution_activity_requests_meeting_id_foreign` (`meeting_id`),
  KEY `institution_activity_requests_check_in_id_foreign` (`check_in_id`),
  KEY `institution_activity_requests_institution_id_resolved_at_index` (`institution_id`,`resolved_at`),
  KEY `institution_activity_requests_send_id_index` (`send_id`),
  KEY `institution_activity_requests_resolved_by_request_id_foreign` (`resolved_by_request_id`),
  KEY `activity_request_audience_index` (`institution_id`,`recipient_id`,`campaign_type`),
  CONSTRAINT `institution_activity_requests_check_in_id_foreign` FOREIGN KEY (`check_in_id`) REFERENCES `institution_check_ins` (`id`) ON DELETE SET NULL,
  CONSTRAINT `institution_activity_requests_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_activity_requests_meeting_id_foreign` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `institution_activity_requests_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_activity_requests_requested_by_id_foreign` FOREIGN KEY (`requested_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `institution_activity_requests_resolved_by_request_id_foreign` FOREIGN KEY (`resolved_by_request_id`) REFERENCES `institution_activity_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `institution_activity_requests_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_check_ins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_check_ins` (
  `id` char(26) NOT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `institution_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `institution_check_ins_tenant_id_foreign` (`tenant_id`),
  KEY `institution_check_ins_user_id_foreign` (`user_id`),
  KEY `institution_check_ins_institution_id_end_date_index` (`institution_id`,`end_date`),
  KEY `institution_check_ins_start_date_index` (`start_date`),
  CONSTRAINT `institution_check_ins_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`),
  CONSTRAINT `institution_check_ins_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `institution_check_ins_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_follows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_follows` (
  `id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `institution_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `institution_follows_user_id_institution_id_unique` (`user_id`,`institution_id`),
  KEY `institution_follows_institution_id_foreign` (`institution_id`),
  CONSTRAINT `institution_follows_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_follows_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_institution_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_institution_type` (
  `institution_id` char(26) NOT NULL,
  `institution_type_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`institution_id`,`institution_type_id`),
  KEY `institution_institution_type_institution_type_id_foreign` (`institution_type_id`),
  CONSTRAINT `institution_institution_type_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_institution_type_institution_type_id_foreign` FOREIGN KEY (`institution_type_id`) REFERENCES `institution_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_institution_id` char(26) NOT NULL,
  `target_institution_id` char(26) NOT NULL,
  `kind` varchar(125) NOT NULL DEFAULT 'related',
  `mutual` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `passes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`passes`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `institution_links_pair_unique` (`source_institution_id`,`target_institution_id`),
  KEY `institution_links_target_institution_id_foreign` (`target_institution_id`),
  CONSTRAINT `institution_links_source_institution_id_foreign` FOREIGN KEY (`source_institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_links_target_institution_id_foreign` FOREIGN KEY (`target_institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_meeting`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_meeting` (
  `institution_id` char(26) NOT NULL,
  `meeting_id` char(26) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`institution_id`,`meeting_id`),
  KEY `institution_meeting_meeting_id_foreign` (`meeting_id`),
  CONSTRAINT `institution_meeting_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`),
  CONSTRAINT `institution_meeting_meeting_id_foreign` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_problem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_problem` (
  `institution_id` char(26) NOT NULL,
  `problem_id` char(26) NOT NULL,
  PRIMARY KEY (`institution_id`,`problem_id`),
  KEY `institution_problem_problem_id_foreign` (`problem_id`),
  CONSTRAINT `institution_problem_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_problem_problem_id_foreign` FOREIGN KEY (`problem_id`) REFERENCES `problems` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_secretaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_secretaries` (
  `id` char(26) NOT NULL,
  `institution_id` char(26) NOT NULL,
  `cadence_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `institution_administrators_unique` (`institution_id`,`cadence_id`,`user_id`),
  KEY `institution_administrators_cadence_id_foreign` (`cadence_id`),
  KEY `institution_administrators_user_id_foreign` (`user_id`),
  CONSTRAINT `institution_administrators_cadence_id_foreign` FOREIGN KEY (`cadence_id`) REFERENCES `cadences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_administrators_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_administrators_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_status_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_status_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `taken_on` date NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `all` smallint(5) unsigned NOT NULL,
  `needs_attention` smallint(5) unsigned NOT NULL,
  `overdue` smallint(5) unsigned NOT NULL,
  `approaching` smallint(5) unsigned NOT NULL,
  `no_activity` smallint(5) unsigned NOT NULL,
  `recent_check_in` smallint(5) unsigned NOT NULL,
  `current` smallint(5) unsigned NOT NULL,
  `meetings_held` smallint(5) unsigned NOT NULL,
  `meetings_registered` smallint(5) unsigned NOT NULL,
  `check_ins_registered` smallint(5) unsigned NOT NULL,
  `entered_attention` smallint(5) unsigned NOT NULL,
  `left_attention` smallint(5) unsigned NOT NULL,
  `is_reconstructed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `institution_statuses` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`institution_statuses`)),
  `meeting_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`meeting_ids`)),
  `population_added` smallint(5) unsigned NOT NULL DEFAULT 0,
  `population_removed` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `institution_status_snapshots_taken_on_tenant_id_unique` (`taken_on`,`tenant_id`),
  KEY `institution_status_snapshots_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `institution_status_snapshots_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_study_program`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_study_program` (
  `institution_id` char(26) NOT NULL,
  `study_program_id` char(26) NOT NULL,
  PRIMARY KEY (`institution_id`,`study_program_id`),
  KEY `institution_study_program_study_program_id_index` (`study_program_id`),
  CONSTRAINT `institution_study_program_institution_id_foreign` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_study_program_study_program_id_foreign` FOREIGN KEY (`study_program_id`) REFERENCES `study_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_type_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_type_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_type_id` bigint(20) unsigned NOT NULL,
  `target_type_id` bigint(20) unsigned NOT NULL,
  `kind` varchar(125) NOT NULL DEFAULT 'related',
  `mutual` tinyint(1) NOT NULL DEFAULT 0,
  `scope` varchar(125) NOT NULL DEFAULT 'same_tenant',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `passes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`passes`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `institution_type_links_scope_unique` (`source_type_id`,`target_type_id`,`scope`),
  KEY `institution_type_links_target_type_id_foreign` (`target_type_id`),
  CONSTRAINT `institution_type_links_source_type_id_foreign` FOREIGN KEY (`source_type_id`) REFERENCES `institution_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `institution_type_links_target_type_id_foreign` FOREIGN KEY (`target_type_id`) REFERENCES `institution_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institution_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institution_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `short_name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`short_name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `slug` varchar(125) DEFAULT NULL,
  `extra_attributes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`extra_attributes`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `institution_types_parent_id_foreign` (`parent_id`),
  KEY `institution_types_slug_index` (`slug`),
  CONSTRAINT `institution_types_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `institution_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `institutions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institutions` (
  `id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`name`)),
  `short_name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`short_name`)),
  `alias` varchar(255) NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `address` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`address`)),
  `phone` varchar(125) DEFAULT NULL,
  `email` varchar(125) DEFAULT NULL,
  `working_hours` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`working_hours`)),
  `website` varchar(125) DEFAULT NULL,
  `logo_url` varchar(125) DEFAULT NULL,
  `facebook_url` varchar(125) DEFAULT NULL,
  `instagram_url` varchar(125) DEFAULT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `meeting_periodicity_days` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `institutions_alias_unique` (`alias`),
  KEY `duties_institutions_padalinys_id_foreign` (`tenant_id`),
  CONSTRAINT `institutions_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(125) NOT NULL,
  `name` varchar(125) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(125) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `knowledge_item_sources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `knowledge_item_sources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `knowledge_item_id` char(26) NOT NULL,
  `locale` varchar(2) NOT NULL,
  `document_id` bigint(20) unsigned DEFAULT NULL,
  `url` varchar(2048) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `checked_at` timestamp NULL DEFAULT NULL,
  `check_status` smallint(5) unsigned DEFAULT NULL,
  `check_failures` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `content_version` varchar(255) DEFAULT NULL,
  `thumbnail_path` varchar(125) DEFAULT NULL,
  `thumbnail_version` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `knowledge_item_sources_knowledge_item_id_locale_unique` (`knowledge_item_id`,`locale`),
  KEY `knowledge_item_sources_document_id_foreign` (`document_id`),
  CONSTRAINT `knowledge_item_sources_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `knowledge_item_sources_knowledge_item_id_foreign` FOREIGN KEY (`knowledge_item_id`) REFERENCES `knowledge_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `knowledge_item_structure_nodes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `knowledge_item_structure_nodes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `knowledge_item_id` char(26) NOT NULL,
  `graph` varchar(40) NOT NULL,
  `node` varchar(100) DEFAULT NULL,
  `order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `knowledge_item_structure_nodes_knowledge_item_id_graph_unique` (`knowledge_item_id`,`graph`),
  UNIQUE KEY `knowledge_item_structure_nodes_graph_node_unique` (`graph`,`node`),
  CONSTRAINT `knowledge_item_structure_nodes_knowledge_item_id_foreign` FOREIGN KEY (`knowledge_item_id`) REFERENCES `knowledge_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `knowledge_item_subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `knowledge_item_subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `knowledge_item_id` char(26) NOT NULL,
  `subject_type` varchar(125) NOT NULL,
  `subject_id` varchar(26) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `knowledge_item_subjects_unique` (`knowledge_item_id`,`subject_type`,`subject_id`),
  KEY `knowledge_item_subjects_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  CONSTRAINT `knowledge_item_subjects_knowledge_item_id_foreign` FOREIGN KEY (`knowledge_item_id`) REFERENCES `knowledge_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `knowledge_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `knowledge_items` (
  `id` char(26) NOT NULL,
  `key` varchar(125) DEFAULT NULL,
  `kind` varchar(125) NOT NULL DEFAULT 'term',
  `knowledge_section_id` char(26) DEFAULT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`title`)),
  `abbreviation` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`abbreviation`)),
  `summary` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`summary`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `counts_in_progress` tinyint(1) NOT NULL DEFAULT 1,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `knowledge_items_key_unique` (`key`),
  KEY `knowledge_items_knowledge_section_id_foreign` (`knowledge_section_id`),
  KEY `knowledge_items_tenant_id_foreign` (`tenant_id`),
  KEY `knowledge_items_created_by_foreign` (`created_by`),
  CONSTRAINT `knowledge_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `knowledge_items_knowledge_section_id_foreign` FOREIGN KEY (`knowledge_section_id`) REFERENCES `knowledge_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `knowledge_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `knowledge_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `knowledge_links` (
  `from_item_id` char(26) NOT NULL,
  `to_item_id` char(26) NOT NULL,
  PRIMARY KEY (`from_item_id`,`to_item_id`),
  KEY `knowledge_links_to_item_id_foreign` (`to_item_id`),
  CONSTRAINT `knowledge_links_from_item_id_foreign` FOREIGN KEY (`from_item_id`) REFERENCES `knowledge_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `knowledge_links_to_item_id_foreign` FOREIGN KEY (`to_item_id`) REFERENCES `knowledge_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `knowledge_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `knowledge_sections` (
  `id` char(26) NOT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `kind` varchar(125) NOT NULL DEFAULT 'topic',
  `date` date DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `knowledge_sections_tenant_id_foreign` (`tenant_id`),
  KEY `knowledge_sections_created_by_foreign` (`created_by`),
  CONSTRAINT `knowledge_sections_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `knowledge_sections_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `learning_audiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `learning_audiences` (
  `id` char(26) NOT NULL,
  `audienceable_type` varchar(125) NOT NULL,
  `audienceable_id` char(26) NOT NULL,
  `type` varchar(125) NOT NULL,
  `source_id` varchar(26) DEFAULT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `importance` varchar(125) NOT NULL,
  `stage` varchar(125) DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `learning_audiences_audienceable_type_audienceable_id_index` (`audienceable_type`,`audienceable_id`),
  KEY `learning_audiences_tenant_id_foreign` (`tenant_id`),
  KEY `learning_audiences_type_source_id_index` (`type`,`source_id`),
  CONSTRAINT `learning_audiences_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `learning_progress`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `learning_progress` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `progressable_type` varchar(125) NOT NULL,
  `progressable_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `status` varchar(125) NOT NULL,
  `completed_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `learning_progress_user_unique` (`progressable_type`,`progressable_id`,`user_id`),
  KEY `learning_progress_progressable_type_progressable_id_index` (`progressable_type`,`progressable_id`),
  KEY `learning_progress_user_id_foreign` (`user_id`),
  CONSTRAINT `learning_progress_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `learning_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `learning_steps` (
  `id` char(26) NOT NULL,
  `key` varchar(125) DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `kind` varchar(125) NOT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `action_label` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`action_label`)),
  `action_url` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`action_url`)),
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `learning_steps_key_unique` (`key`),
  KEY `learning_steps_created_by_foreign` (`created_by`),
  CONSTRAINT `learning_steps_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `lecturer_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lecturer_reviews` (
  `id` char(26) NOT NULL,
  `study_set_course_id` char(26) NOT NULL,
  `lecturer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`lecturer`)),
  `comment` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`comment`)),
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `lecturer_reviews_study_set_course_id_foreign` (`study_set_course_id`),
  CONSTRAINT `lecturer_reviews_study_set_course_id_foreign` FOREIGN KEY (`study_set_course_id`) REFERENCES `study_set_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mailing_list_exclusions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mailing_list_exclusions` (
  `id` char(26) NOT NULL,
  `mailing_list_id` char(26) NOT NULL,
  `user_id` char(26) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mailing_list_exclusions_mailing_list_id_email_unique` (`mailing_list_id`,`email`),
  KEY `mailing_list_exclusions_created_by_foreign` (`created_by`),
  KEY `mailing_list_exclusions_user_id_foreign` (`user_id`),
  CONSTRAINT `mailing_list_exclusions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mailing_list_exclusions_mailing_list_id_foreign` FOREIGN KEY (`mailing_list_id`) REFERENCES `mailing_lists` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mailing_list_exclusions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mailing_list_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mailing_list_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `mailing_list_id` char(26) NOT NULL,
  `email` varchar(255) NOT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `user_id` char(26) DEFAULT NULL,
  `reasons` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`reasons`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mailing_list_members_mailing_list_id_email_unique` (`mailing_list_id`,`email`),
  KEY `mailing_list_members_user_id_foreign` (`user_id`),
  KEY `mailing_list_members_email_index` (`email`),
  CONSTRAINT `mailing_list_members_mailing_list_id_foreign` FOREIGN KEY (`mailing_list_id`) REFERENCES `mailing_lists` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mailing_list_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mailing_list_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mailing_list_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `mailing_list_id` char(26) NOT NULL,
  `message_id_hash` varchar(125) NOT NULL,
  `thread_id` varchar(125) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `sender_name` varchar(255) DEFAULT NULL,
  `sender_email` varchar(255) DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `body_text` longtext DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `url` varchar(2048) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mailing_list_messages_mailing_list_id_message_id_hash_unique` (`mailing_list_id`,`message_id_hash`),
  KEY `mailing_list_messages_mailing_list_id_sent_at_index` (`mailing_list_id`,`sent_at`),
  CONSTRAINT `mailing_list_messages_mailing_list_id_foreign` FOREIGN KEY (`mailing_list_id`) REFERENCES `mailing_lists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mailing_list_sources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mailing_list_sources` (
  `id` char(26) NOT NULL,
  `mailing_list_id` char(26) NOT NULL,
  `type` varchar(125) NOT NULL,
  `source_id` varchar(26) DEFAULT NULL,
  `filters` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`filters`)),
  `address_mode` varchar(125) NOT NULL DEFAULT 'holder',
  `email` varchar(255) DEFAULT NULL,
  `display_name` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `expires_on` date DEFAULT NULL,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mailing_list_sources_mailing_list_id_foreign` (`mailing_list_id`),
  KEY `mailing_list_sources_created_by_foreign` (`created_by`),
  KEY `mailing_list_sources_type_source_id_index` (`type`,`source_id`),
  CONSTRAINT `mailing_list_sources_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mailing_list_sources_mailing_list_id_foreign` FOREIGN KEY (`mailing_list_id`) REFERENCES `mailing_lists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mailing_lists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mailing_lists` (
  `id` char(26) NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `address` varchar(125) NOT NULL,
  `mailman_list_id` varchar(125) DEFAULT NULL,
  `display_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `mode` varchar(125) NOT NULL DEFAULT 'unmanaged',
  `archive_policy` varchar(125) DEFAULT NULL,
  `member_count` int(10) unsigned NOT NULL DEFAULT 0,
  `posts_last_year` int(10) unsigned NOT NULL DEFAULT 0,
  `last_post_at` timestamp NULL DEFAULT NULL,
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `last_sync_status` varchar(125) DEFAULT NULL,
  `last_sync_error` text DEFAULT NULL,
  `archive_fetched_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `archive_head_hash` varchar(125) DEFAULT NULL,
  `archive_backfill_offset` int(10) unsigned NOT NULL DEFAULT 0,
  `archive_backfill_total` int(10) unsigned NOT NULL DEFAULT 0,
  `archive_backfilled_at` timestamp NULL DEFAULT NULL,
  `pending_delivery_settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`pending_delivery_settings`)),
  `archive_pending_messages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`archive_pending_messages`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `mailing_lists_address_unique` (`address`),
  UNIQUE KEY `mailing_lists_mailman_list_id_unique` (`mailman_list_id`),
  KEY `mailing_lists_tenant_id_foreign` (`tenant_id`),
  KEY `mailing_lists_mode_index` (`mode`),
  CONSTRAINT `mailing_lists_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `media` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) NOT NULL,
  `model_id` varchar(26) NOT NULL,
  `uuid` char(36) DEFAULT NULL,
  `collection_name` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `disk` varchar(255) NOT NULL,
  `conversions_disk` varchar(255) DEFAULT NULL,
  `size` bigint(20) unsigned NOT NULL,
  `manipulations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`manipulations`)),
  `custom_properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`custom_properties`)),
  `generated_conversions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`generated_conversions`)),
  `responsive_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`responsive_images`)),
  `order_column` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `media_uuid_unique` (`uuid`),
  KEY `media_model_type_model_id_index` (`model_type`,`model_id`),
  KEY `media_order_column_index` (`order_column`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `meetings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `meetings` (
  `id` char(26) NOT NULL,
  `title` varchar(125) NOT NULL,
  `type` varchar(125) DEFAULT NULL,
  `meeting_kind` varchar(20) DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  PRIMARY KEY (`id`),
  KEY `meetings_start_time_index` (`start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` char(26) NOT NULL,
  `model_type` varchar(125) NOT NULL,
  `model_id` char(26) NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` char(26) NOT NULL,
  `model_type` varchar(125) NOT NULL,
  `model_id` char(26) NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `navigation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `navigation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL DEFAULT 0,
  `padalinys_id` int(10) unsigned NOT NULL DEFAULT 16,
  `name` varchar(100) NOT NULL,
  `lang` varchar(2) NOT NULL DEFAULT 'lt',
  `url` text NOT NULL,
  `order` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `extra_attributes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'column, icon, image, style' CHECK (json_valid(`extra_attributes`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `navigation_padalinys_id_foreign` (`padalinys_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `permalink` varchar(255) DEFAULT NULL,
  `short` mediumtext NOT NULL,
  `lang` varchar(2) NOT NULL DEFAULT 'lt',
  `other_lang_id` int(10) unsigned DEFAULT NULL,
  `content_id` bigint(20) unsigned NOT NULL,
  `important` tinyint(1) NOT NULL DEFAULT 0,
  `tenant_id` int(10) unsigned NOT NULL,
  `publish_time` timestamp NULL DEFAULT NULL,
  `main_points` mediumtext DEFAULT NULL,
  `highlights` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`highlights`)),
  `show_breadcrumbs` tinyint(1) NOT NULL DEFAULT 1,
  `read_more` varchar(100) DEFAULT NULL,
  `draft` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_edited_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_permalink_padalinys_id_unique` (`permalink`,`tenant_id`),
  UNIQUE KEY `news_other_lang_id_unique` (`other_lang_id`),
  KEY `news_other_lang_id_index` (`other_lang_id`),
  KEY `news_padalinys_id_foreign` (`tenant_id`),
  KEY `news_content_id_foreign` (`content_id`),
  CONSTRAINT `news_content_id_foreign` FOREIGN KEY (`content_id`) REFERENCES `contents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `news_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification_deliveries` (
  `delivery_key` varchar(191) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`delivery_key`),
  KEY `notification_deliveries_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notification_digest_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification_digest_queue` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(26) NOT NULL,
  `notification_id` char(36) DEFAULT NULL,
  `notification_class` varchar(125) NOT NULL,
  `category` varchar(125) NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`data`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_digest_recipient_unique` (`notification_id`,`user_id`),
  KEY `notification_digest_queue_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `notification_digest_queue_notification_id_index` (`notification_id`),
  CONSTRAINT `notification_digest_queue_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(125) NOT NULL,
  `notifiable_type` varchar(125) NOT NULL,
  `notifiable_id` char(26) NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `permalink` varchar(255) DEFAULT NULL,
  `lang` varchar(2) NOT NULL DEFAULT 'lt',
  `other_lang_id` int(10) unsigned DEFAULT NULL,
  `content_id` bigint(20) unsigned NOT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `highlights` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`highlights`)),
  `layout` varchar(20) NOT NULL DEFAULT 'default',
  `show_table_of_contents` tinyint(1) NOT NULL DEFAULT 1,
  `show_title` tinyint(1) NOT NULL DEFAULT 1,
  `show_breadcrumbs` tinyint(1) NOT NULL DEFAULT 1,
  `meta_description` text DEFAULT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_edited_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_permalink_padalinys_id_unique` (`permalink`,`tenant_id`),
  UNIQUE KEY `pages_other_lang_id_unique` (`other_lang_id`),
  KEY `pages_other_lang_id_index` (`other_lang_id`),
  KEY `pages_padalinys_id_foreign` (`tenant_id`),
  KEY `pages_content_id_foreign` (`content_id`),
  KEY `pages_parent_id_foreign` (`parent_id`),
  CONSTRAINT `pages_content_id_foreign` FOREIGN KEY (`content_id`) REFERENCES `contents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pages_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `pages_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `pages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pending_uploads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pending_uploads` (
  `id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pending_uploads_user_id_foreign` (`user_id`),
  CONSTRAINT `pending_uploads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` char(26) NOT NULL,
  `name` varchar(125) NOT NULL,
  `guard_name` varchar(125) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `problem_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `problem_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `slug` varchar(125) NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `problem_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `problem_problem_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `problem_problem_category` (
  `problem_id` char(26) NOT NULL,
  `problem_category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`problem_id`,`problem_category_id`),
  KEY `problem_problem_category_problem_category_id_foreign` (`problem_category_id`),
  CONSTRAINT `problem_problem_category_problem_category_id_foreign` FOREIGN KEY (`problem_category_id`) REFERENCES `problem_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `problem_problem_category_problem_id_foreign` FOREIGN KEY (`problem_id`) REFERENCES `problems` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `problems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `problems` (
  `id` char(26) NOT NULL,
  `title` text NOT NULL,
  `description` text NOT NULL,
  `solution` text DEFAULT NULL,
  `steps_taken` text DEFAULT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `created_by` char(26) NOT NULL,
  `responsible_user_id` char(26) DEFAULT NULL,
  `occurred_at` date NOT NULL,
  `resolved_at` date DEFAULT NULL,
  `status` varchar(125) NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `problems_tenant_id_foreign` (`tenant_id`),
  KEY `problems_created_by_foreign` (`created_by`),
  KEY `problems_responsible_user_id_foreign` (`responsible_user_id`),
  KEY `problems_status_index` (`status`),
  CONSTRAINT `problems_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `problems_responsible_user_id_foreign` FOREIGN KEY (`responsible_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `problems_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `public_urls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `public_urls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `urlable_type` varchar(125) NOT NULL,
  `urlable_id` varchar(36) NOT NULL,
  `locale` varchar(2) NOT NULL,
  `url` varchar(512) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `public_urls_url_unique` (`url`),
  KEY `public_urls_urlable_type_urlable_id_index` (`urlable_type`,`urlable_id`),
  KEY `public_urls_urlable_type_urlable_id_locale_index` (`urlable_type`,`urlable_id`,`locale`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `push_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `push_subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subscribable_type` varchar(125) NOT NULL,
  `subscribable_id` char(26) NOT NULL,
  `endpoint` varchar(1024) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `public_key` varchar(125) DEFAULT NULL,
  `auth_token` varchar(125) DEFAULT NULL,
  `content_encoding` varchar(125) DEFAULT NULL,
  `device_name` varchar(125) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `push_subscriptions_endpoint_unique` (`endpoint`),
  KEY `push_subscriptions_subscribable_morph_idx` (`subscribable_type`,`subscribable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quick_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quick_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `link` varchar(255) DEFAULT NULL,
  `text` text DEFAULT NULL,
  `icon` varchar(125) DEFAULT NULL,
  `order` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_important` tinyint(1) NOT NULL DEFAULT 0,
  `tenant_id` int(10) unsigned NOT NULL,
  `lang` varchar(2) DEFAULT 'lt',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `main_page_padalinys_id_foreign` (`tenant_id`),
  CONSTRAINT `main_page_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(26) DEFAULT NULL,
  `form_id` char(26) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `registrations_user_id_foreign` (`user_id`),
  KEY `registrations_form_id_foreign` (`form_id`),
  CONSTRAINT `registrations_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `registrations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rep_metric_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rep_metric_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `taken_on` date NOT NULL,
  `window_days` smallint(5) unsigned NOT NULL,
  `metrics` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`metrics`)),
  `is_baseline` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `scope_key` varchar(40) NOT NULL DEFAULT 'global',
  `definition_version` smallint(5) unsigned NOT NULL DEFAULT 1,
  `is_reconstructed` tinyint(1) NOT NULL DEFAULT 0,
  `measured_at` timestamp NULL DEFAULT NULL,
  `contributors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`contributors`)),
  `supplementary` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`supplementary`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `rep_metrics_scope_day_unique` (`taken_on`,`scope_key`,`window_days`,`definition_version`),
  KEY `rep_metric_snapshots_is_baseline_index` (`is_baseline`),
  KEY `rep_metric_snapshots_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `rep_metric_snapshots_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_draft_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation_draft_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reservation_draft_id` bigint(20) unsigned NOT NULL,
  `resource_id` char(26) NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservation_draft_items_reservation_draft_id_resource_id_unique` (`reservation_draft_id`,`resource_id`),
  KEY `reservation_draft_items_resource_id_foreign` (`resource_id`),
  CONSTRAINT `reservation_draft_items_reservation_draft_id_foreign` FOREIGN KEY (`reservation_draft_id`) REFERENCES `reservation_drafts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservation_draft_items_resource_id_foreign` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation_drafts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(26) NOT NULL,
  `name` varchar(125) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservation_drafts_user_id_unique` (`user_id`),
  CONSTRAINT `reservation_drafts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_merge_redirects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation_merge_redirects` (
  `source_reservation_id` char(26) NOT NULL,
  `target_reservation_id` char(26) NOT NULL,
  PRIMARY KEY (`source_reservation_id`),
  KEY `reservation_merge_redirects_target_reservation_id_foreign` (`target_reservation_id`),
  CONSTRAINT `reservation_merge_redirects_target_reservation_id_foreign` FOREIGN KEY (`target_reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_resource`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation_resource` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reservation_id` char(26) NOT NULL,
  `resource_id` char(26) NOT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `state` varchar(125) NOT NULL DEFAULT 'created',
  `returned_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `reservation_resource_reservation_id_foreign` (`reservation_id`),
  KEY `reservation_resource_resource_id_foreign` (`resource_id`),
  CONSTRAINT `reservation_resource_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`),
  CONSTRAINT `reservation_resource_resource_id_foreign` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservation_user` (
  `reservation_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`reservation_id`,`user_id`),
  KEY `reservation_user_user_id_foreign` (`user_id`),
  CONSTRAINT `reservation_user_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservation_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservations` (
  `id` char(26) NOT NULL,
  `name` varchar(125) NOT NULL,
  `description` text DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `resource_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resource_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `icon` varchar(125) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resources` (
  `id` char(26) NOT NULL,
  `identifier` varchar(125) DEFAULT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `resource_category_id` bigint(20) unsigned DEFAULT NULL,
  `location` varchar(125) DEFAULT NULL,
  `capacity` int(10) unsigned NOT NULL DEFAULT 1,
  `tenant_id` int(10) unsigned NOT NULL,
  `is_reservable` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `resources_padalinys_id_foreign` (`tenant_id`),
  KEY `resources_resource_category_id_foreign` (`resource_category_id`),
  CONSTRAINT `resources_padalinys_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  CONSTRAINT `resources_resource_category_id_foreign` FOREIGN KEY (`resource_category_id`) REFERENCES `resource_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `responsibility_grants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `responsibility_grants` (
  `id` char(26) NOT NULL,
  `role_id` char(26) NOT NULL,
  `grantee_type` varchar(125) NOT NULL,
  `grantee_id` varchar(26) NOT NULL,
  `scope_type` varchar(125) DEFAULT NULL,
  `scope_id` varchar(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `responsibility_grants_unique` (`role_id`,`grantee_type`,`grantee_id`,`scope_type`,`scope_id`),
  KEY `responsibility_grants_grantee` (`grantee_type`,`grantee_id`),
  KEY `responsibility_grants_scope` (`scope_type`,`scope_id`),
  CONSTRAINT `responsibility_grants_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_can_attach_duty_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_can_attach_duty_types` (
  `role_id` char(26) NOT NULL,
  `duty_type_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`role_id`,`duty_type_id`),
  KEY `role_can_attach_duty_types_duty_type_id_foreign` (`duty_type_id`),
  CONSTRAINT `role_can_attach_duty_types_duty_type_id_foreign` FOREIGN KEY (`duty_type_id`) REFERENCES `duty_types` (`id`),
  CONSTRAINT `role_can_attach_duty_types_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` char(26) NOT NULL,
  `role_id` char(26) NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  KEY `role_has_permissions_permission_id_foreign` (`permission_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_support_request`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_support_request` (
  `support_request_id` char(26) NOT NULL,
  `role_id` char(26) NOT NULL,
  PRIMARY KEY (`support_request_id`,`role_id`),
  KEY `role_support_request_role_id_foreign` (`role_id`),
  CONSTRAINT `role_support_request_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_support_request_support_request_id_foreign` FOREIGN KEY (`support_request_id`) REFERENCES `support_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` char(26) NOT NULL,
  `name` varchar(125) NOT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `purpose` varchar(125) DEFAULT NULL,
  `guard_name` varchar(125) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`),
  UNIQUE KEY `roles_purpose_unique` (`purpose`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `season_unlocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `season_unlocks` (
  `id` char(26) NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `user_id` char(26) NOT NULL,
  `tier` varchar(16) NOT NULL,
  `tenant_id` int(10) unsigned DEFAULT NULL,
  `unlocked_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `season_unlocks_year_user_id_tier_unique` (`year`,`user_id`,`tier`),
  KEY `season_unlocks_user_id_foreign` (`user_id`),
  KEY `season_unlocks_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `season_unlocks_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `season_unlocks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci NOT NULL,
  `user_id` char(26) DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci DEFAULT NULL,
  `payload` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci NOT NULL,
  `last_activity` int(11) NOT NULL,
  UNIQUE KEY `sessions_id_unique` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(125) NOT NULL,
  `name` varchar(125) NOT NULL,
  `locked` tinyint(1) NOT NULL DEFAULT 0,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_group_name_unique` (`group`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sharepoint_folders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sharepoint_folders` (
  `drive_item_id` varchar(100) NOT NULL,
  `parent_id` varchar(100) DEFAULT NULL,
  `name` varchar(400) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`drive_item_id`),
  KEY `sharepoint_folders_parent_id_index` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `step_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `step_user` (
  `step_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  PRIMARY KEY (`step_id`,`user_id`),
  KEY `step_user_user_id_foreign` (`user_id`),
  CONSTRAINT `step_user_step_id_foreign` FOREIGN KEY (`step_id`) REFERENCES `steps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `step_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `steps` (
  `id` char(26) NOT NULL,
  `goal_id` char(26) DEFAULT NULL,
  `problem_id` char(26) DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`title`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `happened_on` date NOT NULL,
  `agenda_item_id` char(26) DEFAULT NULL,
  `document_id` bigint(20) unsigned DEFAULT NULL,
  `url` varchar(2048) DEFAULT NULL,
  `created_by` char(26) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `steps_agenda_item_id_foreign` (`agenda_item_id`),
  KEY `steps_document_id_foreign` (`document_id`),
  KEY `steps_created_by_foreign` (`created_by`),
  KEY `steps_goal_id_happened_on_index` (`goal_id`,`happened_on`),
  KEY `steps_problem_id_happened_on_index` (`problem_id`,`happened_on`),
  CONSTRAINT `steps_agenda_item_id_foreign` FOREIGN KEY (`agenda_item_id`) REFERENCES `agenda_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `steps_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `steps_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `steps_goal_id_foreign` FOREIGN KEY (`goal_id`) REFERENCES `goals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `steps_problem_id_foreign` FOREIGN KEY (`problem_id`) REFERENCES `problems` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `study_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `study_programs` (
  `id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `degree` varchar(125) NOT NULL,
  `tenant_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `languages` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`languages`)),
  `state_code` varchar(20) DEFAULT NULL,
  `retired_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `study_programs_state_code_unique` (`state_code`),
  KEY `study_programs_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `study_programs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `study_set_courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `study_set_courses` (
  `id` char(26) NOT NULL,
  `study_set_id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `semester` varchar(125) NOT NULL,
  `credits` int(10) unsigned NOT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `study_set_courses_study_set_id_foreign` (`study_set_id`),
  CONSTRAINT `study_set_courses_study_set_id_foreign` FOREIGN KEY (`study_set_id`) REFERENCES `study_sets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `study_sets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `study_sets` (
  `id` char(26) NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `tenant_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `study_sets_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `study_sets_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_request_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_request_areas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `support_service_id` bigint(20) unsigned NOT NULL,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `slug` varchar(125) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_request_areas_support_service_id_slug_unique` (`support_service_id`,`slug`),
  CONSTRAINT `support_request_areas_support_service_id_foreign` FOREIGN KEY (`support_service_id`) REFERENCES `support_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_request_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_request_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `slug` varchar(125) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_request_types_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_request_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_request_user` (
  `support_request_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`support_request_id`,`user_id`),
  KEY `support_request_user_user_id_foreign` (`user_id`),
  CONSTRAINT `support_request_user_support_request_id_foreign` FOREIGN KEY (`support_request_id`) REFERENCES `support_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_request_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_requests` (
  `id` char(26) NOT NULL,
  `created_by` char(26) DEFAULT NULL,
  `assigned_to` char(26) DEFAULT NULL,
  `support_service_id` bigint(20) unsigned NOT NULL,
  `support_request_type_id` bigint(20) unsigned NOT NULL,
  `support_request_area_id` bigint(20) unsigned NOT NULL,
  `reporter_name` varchar(125) DEFAULT NULL,
  `reporter_email` varchar(125) DEFAULT NULL,
  `visibility` varchar(125) NOT NULL DEFAULT 'private',
  `status` varchar(125) NOT NULL DEFAULT 'new',
  `title` varchar(125) NOT NULL,
  `description` text NOT NULL,
  `context_url` text DEFAULT NULL,
  `context` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`context`)),
  `selected_text` text DEFAULT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'lt',
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_requests_support_service_id_foreign` (`support_service_id`),
  KEY `support_requests_support_request_type_id_foreign` (`support_request_type_id`),
  KEY `support_requests_support_request_area_id_foreign` (`support_request_area_id`),
  KEY `support_requests_created_by_created_at_index` (`created_by`,`created_at`),
  KEY `support_requests_assigned_to_status_index` (`assigned_to`,`status`),
  KEY `support_requests_visibility_status_created_at_index` (`visibility`,`status`,`created_at`),
  CONSTRAINT `support_requests_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_requests_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_requests_support_request_area_id_foreign` FOREIGN KEY (`support_request_area_id`) REFERENCES `support_request_areas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_requests_support_request_type_id_foreign` FOREIGN KEY (`support_request_type_id`) REFERENCES `support_request_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_requests_support_service_id_foreign` FOREIGN KEY (`support_service_id`) REFERENCES `support_services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `support_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`name`)),
  `slug` varchar(125) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_services_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `taggables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `taggables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tag_id` int(10) unsigned NOT NULL,
  `taggable_type` varchar(125) NOT NULL,
  `taggable_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `taggables_tag_id_taggable_type_taggable_id_unique` (`tag_id`,`taggable_type`,`taggable_id`),
  KEY `taggables_taggable_type_taggable_id_index` (`taggable_type`,`taggable_id`),
  CONSTRAINT `taggables_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `alias` varchar(255) NOT NULL,
  `is_topic` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `name` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`name`)),
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`description`)),
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_alias_unique` (`alias`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `task_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `task_user_user_id_foreign` (`user_id`),
  KEY `task_user_task_id_foreign` (`task_id`),
  CONSTRAINT `task_user_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `id` char(26) NOT NULL,
  `name` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `action_type` varchar(125) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `due_date` date DEFAULT NULL,
  `taskable_type` varchar(125) NOT NULL,
  `taskable_id` char(26) NOT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tasks_taskable_type_taskable_id_index` (`taskable_type`,`taskable_id`),
  KEY `tasks_action_type_index` (`action_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries` (
  `sequence` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `batch_id` char(36) NOT NULL,
  `family_hash` varchar(255) DEFAULT NULL,
  `should_display_on_index` tinyint(1) NOT NULL DEFAULT 1,
  `type` varchar(20) NOT NULL,
  `content` longtext NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`sequence`),
  UNIQUE KEY `telescope_entries_uuid_unique` (`uuid`),
  KEY `telescope_entries_batch_id_index` (`batch_id`),
  KEY `telescope_entries_family_hash_index` (`family_hash`),
  KEY `telescope_entries_created_at_index` (`created_at`),
  KEY `telescope_entries_type_should_display_on_index_index` (`type`,`should_display_on_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_entries_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_entries_tags` (
  `entry_uuid` char(36) NOT NULL,
  `tag` varchar(255) NOT NULL,
  KEY `telescope_entries_tags_entry_uuid_tag_index` (`entry_uuid`,`tag`),
  KEY `telescope_entries_tags_tag_index` (`tag`),
  CONSTRAINT `telescope_entries_tags_entry_uuid_foreign` FOREIGN KEY (`entry_uuid`) REFERENCES `telescope_entries` (`uuid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `telescope_monitoring`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `telescope_monitoring` (
  `tag` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tenant_homepage_contents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenant_homepage_contents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int(10) unsigned NOT NULL,
  `content_id` bigint(20) unsigned NOT NULL,
  `locale` varchar(2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_homepage_contents_tenant_id_locale_unique` (`tenant_id`,`locale`),
  UNIQUE KEY `tenant_homepage_contents_content_id_unique` (`content_id`),
  CONSTRAINT `tenant_homepage_contents_content_id_foreign` FOREIGN KEY (`content_id`) REFERENCES `contents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tenant_homepage_contents_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) DEFAULT 'padalinys',
  `fullname` varchar(100) NOT NULL,
  `shortname` varchar(100) NOT NULL,
  `alias` varchar(20) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `shortname_vu` varchar(125) DEFAULT NULL,
  `primary_institution_id` varchar(26) DEFAULT NULL,
  `goals_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `padaliniai_shortname_unique` (`shortname`),
  KEY `padaliniai_primary_institution_id_foreign` (`primary_institution_id`),
  CONSTRAINT `padaliniai_primary_institution_id_foreign` FOREIGN KEY (`primary_institution_id`) REFERENCES `institutions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `text_box_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `text_box_submissions` (
  `id` char(26) NOT NULL,
  `content_part_id` bigint(20) unsigned NOT NULL,
  `text` text NOT NULL,
  `user_id` char(26) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `text_box_submissions_user_id_foreign` (`user_id`),
  KEY `text_box_submissions_content_part_id_index` (`content_part_id`),
  CONSTRAINT `text_box_submissions_content_part_id_foreign` FOREIGN KEY (`content_part_id`) REFERENCES `content_parts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `text_box_submissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tree_ornament_hearts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tree_ornament_hearts` (
  `id` char(26) NOT NULL,
  `tree_ornament_id` char(26) NOT NULL,
  `user_id` char(26) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tree_ornament_hearts_tree_ornament_id_user_id_unique` (`tree_ornament_id`,`user_id`),
  KEY `tree_ornament_hearts_user_id_foreign` (`user_id`),
  CONSTRAINT `tree_ornament_hearts_tree_ornament_id_foreign` FOREIGN KEY (`tree_ornament_id`) REFERENCES `tree_ornaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tree_ornament_hearts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tree_ornaments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tree_ornaments` (
  `id` char(26) NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `user_id` char(26) NOT NULL,
  `kind` varchar(32) NOT NULL,
  `color` varchar(7) DEFAULT NULL,
  `second_color` varchar(7) DEFAULT NULL,
  `finish` varchar(16) NOT NULL DEFAULT 'plywood',
  `cord` varchar(16) NOT NULL DEFAULT 'twine',
  `border` varchar(16) NOT NULL DEFAULT 'straw',
  `string_length` smallint(5) unsigned NOT NULL,
  `x` decimal(6,5) NOT NULL,
  `y` decimal(6,5) NOT NULL,
  `greeting` varchar(140) DEFAULT NULL,
  `greeting_hidden_at` timestamp NULL DEFAULT NULL,
  `hung_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tree_ornaments_year_user_id_unique` (`year`,`user_id`),
  KEY `tree_ornaments_user_id_foreign` (`user_id`),
  CONSTRAINT `tree_ornaments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `type_assignment_orphans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `type_assignment_orphans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`assignment`)),
  `reason` varchar(125) NOT NULL,
  `archived_at` timestamp NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_microsoft_identities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_microsoft_identities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(26) NOT NULL,
  `microsoft_tenant_id` char(36) NOT NULL,
  `microsoft_object_id` varchar(125) NOT NULL,
  `principal_name` varchar(125) NOT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_microsoft_identities_account_unique` (`microsoft_tenant_id`,`microsoft_object_id`),
  KEY `user_microsoft_identities_user_id_foreign` (`user_id`),
  CONSTRAINT `user_microsoft_identities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` char(26) NOT NULL,
  `email` varchar(125) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `facebook_url` varchar(125) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `pronouns` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`pronouns`)),
  `show_pronouns` tinyint(1) NOT NULL DEFAULT 0,
  `password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(60) CHARACTER SET utf8mb3 COLLATE utf8mb3_lithuanian_ci DEFAULT NULL,
  `last_action` timestamp NULL DEFAULT NULL,
  `tutorial_progress` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tutorial_progress`)),
  `notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`notification_preferences`)),
  `ui_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ui_preferences`)),
  `microsoft_token` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_photo_path` varchar(2048) DEFAULT NULL,
  `profile_photo_focal_point` varchar(20) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `votes` (
  `id` char(26) NOT NULL,
  `agenda_item_id` char(26) NOT NULL,
  `is_main` tinyint(1) NOT NULL DEFAULT 0,
  `is_consensus` tinyint(1) NOT NULL DEFAULT 0,
  `student_vote` varchar(125) DEFAULT NULL,
  `decision` varchar(125) DEFAULT NULL,
  `student_benefit` varchar(125) DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`title`)),
  `note` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`note`)),
  PRIMARY KEY (`id`),
  KEY `votes_agenda_item_id_is_main_index` (`agenda_item_id`,`is_main`),
  CONSTRAINT `votes_agenda_item_id_foreign` FOREIGN KEY (`agenda_item_id`) REFERENCES `agenda_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `websockets_statistics_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `websockets_statistics_entries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `app_id` varchar(125) NOT NULL,
  `peak_connection_count` int(11) NOT NULL,
  `websocket_message_count` int(11) NOT NULL,
  `api_message_count` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2016_03_20_213911_sessions',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2021_07_18_202817_agenda',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2021_07_18_204151_calendar',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2021_07_18_205259_contacts',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2021_07_18_214617_mainpage',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2021_07_18_215755_menu',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2021_07_18_221240_news',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2021_07_27_000000_users',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2021_07_27_173208_news_cats',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2021_07_27_173405_padaliniai',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2021_07_27_173517_page',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2021_07_27_180125_page_cats',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2021_07_27_180251_saziningai',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2021_07_27_181006_saziningai_people',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2021_07_27_181545_sidebar',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2021_07_27_183748_users_groups',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2018_08_08_100000_create_telescope_entries_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2022_02_11_221228_add_phone_to_saziningai',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2014_10_12_100000_create_password_resets_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2019_08_19_000000_create_failed_jobs_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2019_12_14_000001_create_personal_access_tokens_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2021_12_31_000000_seed_with_old_structure_records',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2021_12_31_083656_add_email_to_users',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2021_12_31_093035_run_jetstream_migrations',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2022_01_01_134132_refactor_saziningai',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2022_01_01_142502_create_saziningai_exam_flows_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2022_01_02_203706_refactor_users',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2022_01_02_231537_refactor_calendar',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2022_01_03_002947_refactor_banners',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2022_01_03_005450_refactor_main_page',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2022_01_03_011405_refactor_posts',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2022_01_04_001102_refactor_contacts',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2022_01_04_020632_refactor_menu',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2022_01_04_185357_contact_rearrangement',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2022_01_05_132952_refactor_roles_and_padaliniai',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2022_05_06_143246_create_page_views_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2022_06_14_125808_create_vusa_tables',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2022_06_14_130000_seed_with_records',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2022_07_25_031738_create_freshmen_camps',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2022_07_25_035609_create_media_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2022_07_30_020755_create_registration_forms_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2022_07_30_023740_create_registrations_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2022_08_26_021134_add_order_column_to_duties',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2022_08_27_195256_add_end_date_to_calendar',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2022_09_09_115120_create_jobs_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2022_09_16_202545_create_permission_tables',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2022_09_25_193504_create_notifications_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2022_09_27_002343_cleanup_unneeded_columns',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2022_09_28_181019_create_doing_types_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2022_09_28_181105_create_question_groups_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2022_09_28_183537_create_questions_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2022_09_28_185446_create_doings_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2022_09_29_191803_create_activity_log_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2022_09_29_191804_add_event_column_to_activity_log_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2022_09_29_191805_add_batch_uuid_column_to_activity_log_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2022_10_01_220648_create_model_types',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2022_10_01_230056_create_model_has_content_types',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2022_10_01_231743_migrate_types',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2022_10_02_140310_remove_unneeded_type_tables_columns',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2022_10_02_163206_create_sharepoint_documents_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2022_10_03_180438_create_tasks_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2022_10_03_211559_create_comments_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2022_10_06_023413_create_doing_question_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2022_12_01_140437_add_student_rep_coordinator_permissions',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2022_12_11_195445_create_relationships_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2022_12_13_151830_table_adjustments',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2022_12_15_133833_uuids_for_sharepoint_documents',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2022_12_24_160945_index_doing_statuses',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2022_12_29_002330_attributes_for_doings',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2023_01_02_170828_add_duty_time_periods',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2023_01_03_001033_restructurize_visak',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2023_01_03_144546_more_cleanup',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2023_01_05_043216_make_goal_groups_optional',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2023_01_05_200056_institutions_questions_many_to_many',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2023_01_05_211431_create_doing_user_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2023_01_08_013753_update_tasks_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2023_01_08_220824_make_meetings_have_many_institutions',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2023_01_09_085210_changes_roles_n_permissions_to_ulid',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2023_01_12_000000_create_websockets_statistics_entries_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2023_01_12_003850_add_padalinys_to_goals',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (83,'2023_01_13_075927_make_agenda_item_matter_nullable',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (84,'2023_01_13_143413_make_comment_commentable_varchar',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (85,'2023_01_14_115031_extra_attributes_for_contacts',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (86,'2023_01_14_200524_user_last_action_time_logger',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (87,'2023_01_18_110344_multiple_sharepoint_files_per_model',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (88,'2023_01_21_105827_add_folder_drive_item_columns_to_models',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (89,'2023_01_23_105853_update_status_column_in_doings',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (90,'2023_01_24_123740_add_decision_field_to_comments',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (91,'2023_02_18_022134_create_changelog_items_table',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (92,'2023_02_20_002150_change_title_to_text_in_agenda_items',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (93,'2023_03_20_212910_add_start_date_to_primary_key_dutiable',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (94,'2023_07_11_024138_create_vusa_lt_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (95,'2023_07_11_115124_create_vusa_lt_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (96,'2023_06_08_173009_create_vusa_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (97,'2023_06_13_192337_create_reservations_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (98,'2023_06_13_192344_create_resources_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (99,'2023_06_13_194037_create_reservation_resource',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (100,'2023_06_13_194040_create_reservation_user',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (101,'2023_07_09_151931_change_media_table_model_id_column_to_char26',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (102,'2023_08_25_233800_add_id_to_dutiables',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (103,'2023_08_31_151138_add_soft_deletion_columns',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (104,'2023_08_31_155056_create_role_type_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (105,'2023_09_01_122520_create_role_can_attach_types',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (106,'2024_02_20_165308_create_content_tables',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (107,'2022_12_14_083707_create_settings_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (108,'2023_06_07_000001_create_pulse_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (109,'2024_04_28_132425_add_extra_attributes_to_navigation',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (110,'2024_06_30_210653_update_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (111,'2024_07_06_003125_remove_saziningai_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (112,'2024_07_07_143628_update_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (113,'2024_07_07_204507_create_resource_categories_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (114,'2024_07_20_123109_rename_padaliniai_to_tenants',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (115,'2024_07_21_113925_update_institutions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (116,'2024_07_23_204808_create_seo_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2024_07_25_194851_update_types_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2024_07_26_174311_create_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2024_09_08_210708_update_duties_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2024_09_09_224428_update_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2024_09_23_155437_update_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2024_10_17_174150_update_mainpage_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2024_10_31_170938_update_dutiables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2024_11_26_182850_create_forms_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2024_11_26_183656_create_form_fields_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2024_11_26_190438_create_registrations_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (127,'2024_11_26_190824_create_field_responses_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (128,'2024_11_30_230813_update_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2024_12_01_215242_create_memberships_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2024_12_03_171611_remove_contact_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2024_12_03_185609_fix_category_relations',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (132,'2024_12_03_203511_create_trainings_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2024_12_06_194322_create_programmes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (134,'2024_12_10_000001_add_highlights_and_layout_to_news_and_pages',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2024_12_23_155256_update_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2025_01_19_125232_update_navigation_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (138,'2025_01_25_192240_update_tenant_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2025_02_01_193501_rename_main_pages',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2025_06_28_204950_add_contacts_layout_to_institutions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2025_06_29_132001_add_contacts_grouping_to_duties_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2025_06_30_110933_update_tags_table_for_translations',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2025_07_04_115212_add_missing_aliases_to_tags',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2025_07_18_181050_drop_pulse_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2025_08_04_122953_add_sync_status_columns_to_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (146,'2025_08_05_111557_remove_matter_related_tables_and_columns',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (147,'2025_08_05_125407_update_documents_summary_column_to_text',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (148,'2025_08_05_132222_remove_doing_related_tables_and_columns',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (149,'2025_08_06_163308_drop_goal_related_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (150,'2025_08_06_220000_update_categories_table_for_translations',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (151,'2025_08_08_000000_create_institution_check_ins_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (152,'2025_08_08_015222_remove_state_change_notification_records',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (153,'2025_08_09_215917_add_order_to_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (154,'2025_11_05_192559_create_problems_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (155,'2025_11_05_192608_create_problem_categories_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (156,'2025_11_05_192629_create_problem_problem_category_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (157,'2025_11_17_200039_add_steps_taken_to_problems_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (158,'2025_11_17_202133_create_institution_problem_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (161,'2025_12_07_062639_add_start_time_index_to_meetings_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (163,'2025_12_09_152637_add_extra_attributes_and_periodicity_columns',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (164,'2025_12_09_180000_add_tutorial_progress_and_remove_changelog',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (165,'2025_12_10_045517_remove_tasks_with_doing_taskable_type',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (166,'2025_12_10_214007_add_scope_to_relationshipables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (167,'2025_12_13_035346_create_fileable_files_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (168,'2025_12_20_010658_add_bidirectional_to_relationshipables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (169,'2025_12_20_120000_add_brought_by_students_to_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (171,'2026_01_11_220145_add_main_image_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (172,'2026_01_11_220233_backfill_main_image_from_media_in_calendar',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (173,'2026_01_13_231102_create_push_subscriptions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (174,'2026_01_14_204005_add_notification_preferences_to_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (175,'2026_01_14_204027_create_notification_digest_queue_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (176,'2026_01_14_210838_clear_legacy_notifications_for_fresh_start',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (177,'2026_01_15_102031_add_device_name_to_push_subscriptions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (178,'2026_01_15_154825_create_approvals_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (179,'2026_01_15_155011_add_action_type_to_tasks_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (180,'2026_01_15_160000_migrate_comment_decisions_to_approvals',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (181,'2026_01_15_184453_add_metadata_to_tasks_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (183,'2026_01_18_160043_create_institution_follows_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (184,'2026_01_18_160052_create_institution_notification_mutes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (185,'2026_01_18_181644_delete_all_tasks_for_repopulation',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (187,'2026_01_21_224626_add_type_column_to_meetings_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (188,'2026_01_23_221704_create_votes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (189,'2026_01_23_221713_add_vote_fields_to_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (190,'2026_01_23_221734_migrate_agenda_item_votes_to_votes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (191,'2026_01_23_221740_remove_vote_columns_from_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (192,'2026_01_28_122320_add_is_consensus_to_votes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (193,'2026_02_13_074733_add_sharepoint_permission_id_to_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (194,'2026_03_10_203441_create_text_box_submissions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (195,'2026_03_12_190319_create_study_sets_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (196,'2026_04_06_014907_change_problems_title_to_text',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (197,'2026_05_06_215948_add_profile_photo_focal_point_to_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (198,'2026_05_06_215950_add_additional_photo_focal_point_to_dutiables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (199,'2026_05_12_203258_add_via_dutiable_id_to_dutiables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (200,'2026_05_12_203258_create_duty_tenant_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (201,'2026_05_12_203258_create_ex_officio_duties_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (202,'2026_05_13_120000_add_tenant_id_to_dutiables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (203,'2026_05_19_000000_add_ui_preferences_to_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (204,'2026_06_01_171912_create_agenda_item_notes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (205,'2026_06_02_000001_reshape_comments_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (206,'2026_06_02_000002_create_comment_reactions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (207,'2026_06_02_000003_create_comment_poll_votes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (208,'2026_06_07_000001_add_appointment_fields_to_institutions_and_duties',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (209,'2026_07_14_030052_increase_votes_title_length',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (210,'2026_07_26_193617_cleanup_forms_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (211,'2026_07_26_213454_remove_contacts_layout_from_institutions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (212,'2026_07_27_005816_add_soft_deletes_to_content_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (213,'2026_07_27_005817_remove_soft_deletes_from_internal_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (214,'2026_07_27_033414_repair_dangling_other_lang_pointers',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (215,'2026_07_28_054446_add_show_table_of_contents_to_pages',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (216,'2026_07_28_124437_add_show_title_to_pages',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (217,'2026_07_28_140004_add_show_breadcrumbs_to_pages_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (218,'2026_07_28_140201_add_show_breadcrumbs_to_news_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (219,'2026_07_28_221836_add_link_url_to_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (220,'2026_07_28_223349_drop_global_unique_index_from_news_permalink',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (221,'2026_08_01_190000_upgrade_activity_log_table_to_v5',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (222,'2026_08_02_090000_add_root_subject_to_activity_log',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (223,'2026_08_04_120000_activate_orphaned_inactive_navigation_links',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (224,'2026_08_07_144007_collapse_duplicate_active_dutiables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (225,'2026_08_07_195243_drop_appointment_columns_from_duties_and_institutions',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (226,'2026_08_14_143351_drop_training_programme_and_membership_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (227,'2026_08_14_211019_drop_seo_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (229,'2026_08_17_090000_store_morph_aliases_instead_of_class_names',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (232,'2026_08_19_150318_create_cadences_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (233,'2026_08_20_113036_add_hero_style_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (234,'2026_08_20_150000_seed_governance_scope_on_institution_types',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (235,'2026_08_20_151000_add_meeting_id_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (236,'2026_08_20_152000_add_meeting_id_to_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (237,'2026_08_20_160000_add_end_time_to_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (238,'2026_08_21_100000_add_is_remote_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (239,'2026_08_21_145935_add_study_program_note_to_dutiables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (240,'2026_08_21_150500_add_meeting_anchors_to_cadences_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (241,'2026_08_29_100000_create_institution_administrators_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (242,'2026_08_30_202714_clear_blank_agenda_item_note_html',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (243,'2026_09_02_100000_make_meeting_content_translatable',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (244,'2026_09_03_095408_drop_superseded_presentation_settings',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (245,'2026_09_03_104936_collapse_block_link_navigation_type',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (246,'2026_09_03_151450_drop_news_layout_column',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (247,'2026_09_04_005000_make_banner_image_url_nullable',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (248,'2026_09_04_130000_collapse_section_chrome_into_band_presentation',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (249,'2026_09_05_161301_add_main_image_focal_point_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (250,'2026_09_06_113321_add_institution_list_to_pkp_pages',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (252,'2026_09_06_220756_add_image_focal_point_to_institutions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (253,'2026_09_07_012424_increase_push_subscriptions_endpoint_length',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (254,'2026_09_07_025225_add_working_hours_to_institutions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (255,'2026_09_07_031433_create_tenant_homepage_contents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (256,'2026_09_08_184035_create_public_urls_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (257,'2026_09_08_184036_add_option_source_to_form_fields_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (258,'2026_09_08_200000_add_permalink_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (259,'2026_09_09_124357_widen_news_and_pages_permalink_columns',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (260,'2026_09_10_135620_create_support_services_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (261,'2026_09_10_135622_create_support_request_types_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (262,'2026_09_10_135624_create_support_request_areas_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (263,'2026_09_10_135627_create_support_requests_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (264,'2026_09_10_135630_seed_support_request_taxonomy',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (265,'2026_09_14_231826_drop_main_image_from_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (266,'2026_09_15_090000_add_topic_flag_to_tags_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (267,'2026_09_15_090100_create_taggables_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (268,'2026_09_15_090200_seed_topic_tags',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (269,'2026_09_15_100000_create_event_types_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (270,'2026_09_15_100100_add_event_type_id_to_calendar_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (271,'2026_09_15_100200_seed_event_types',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (272,'2026_09_15_120000_add_hierarchy_to_pages_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (273,'2026_09_15_130000_retire_categories_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (274,'2026_09_18_100000_repair_recently_visited_admin_routes',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (275,'2026_09_18_100100_rename_institution_administrators_to_secretaries',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (276,'2026_09_18_100200_rename_resource_manager_roles',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (277,'2026_09_18_164415_add_reversion_fields_to_approvals_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (278,'2026_09_19_141056_add_context_to_support_requests_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (279,'2026_09_19_150000_create_daily_device_metrics_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (280,'2026_09_23_200120_drop_publish_time_from_pages_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (281,'2026_09_24_151159_create_reservation_drafts_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (282,'2026_09_25_212828_move_calendar_video_url_into_description',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (283,'2026_09_25_214723_add_notification_id_to_notification_digest_queue_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (284,'2026_09_27_111500_drop_deleted_at_from_reservations_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (285,'2026_09_27_231632_create_agenda_item_problem_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (286,'2026_09_28_090000_create_duty_responsibilities_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (288,'2026_09_28_160000_replace_comment_soft_deletes_with_erasure',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (289,'2026_09_28_170000_create_goals_experiment_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (290,'2026_09_30_114423_add_goals_enabled_to_tenants_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (291,'2026_10_01_023902_create_content_editor_drafts_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (292,'2026_10_01_223412_split_institution_and_duty_types',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (293,'2026_10_03_120000_add_privacy_to_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (294,'2026_10_03_164500_add_public_link_permission_id_to_fileable_files_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (295,'2026_10_03_164501_drop_legacy_sharepoint_files',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (296,'2026_10_03_184230_create_institution_activity_requests_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (297,'2026_10_03_190000_add_campaigns_to_institution_activity_requests',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (299,'2026_10_06_192745_create_support_request_user_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (300,'2026_10_06_220103_add_publication_status_to_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (302,'2026_10_06_235052_create_sharepoint_folders_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (304,'2026_10_07_170600_remove_institution_notification_mutes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (305,'2026_10_07_200000_replace_relationships_with_institution_links',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (306,'2026_10_08_100000_create_pending_uploads_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (307,'2026_10_08_100050_drop_news_image_default',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (308,'2026_10_15_012143_make_users_email_nullable',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (309,'2026_10_15_012144_add_is_active_to_duties_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (310,'2026_10_15_012145_create_duty_names_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (311,'2026_10_15_012146_create_duty_successions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (312,'2026_10_16_133332_create_mailing_lists_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (313,'2026_10_16_162000_harden_mailing_list_archives_and_permissions',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (314,'2026_10_16_173412_add_ended_by_institution_deactivation_to_dutiables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (315,'2026_10_17_183330_create_job_batches_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (316,'2026_10_18_120000_create_rep_metric_snapshots_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (317,'2026_10_18_170919_drop_name_was_changed_from_users_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (318,'2026_10_18_183729_replace_cross_tenant_with_scope_on_institution_type_links',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (319,'2026_10_19_145810_widen_public_urls_urlable_id_for_ulid_owners',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (320,'2026_10_19_145812_add_unique_index_to_institutions_alias',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (321,'2026_10_19_192000_drop_legacy_image_columns',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (322,'2026_10_19_200000_create_missing_catalog_permissions',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (323,'2026_10_19_200100_drop_unheld_orphan_permissions',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (324,'2026_10_19_210000_create_responsibility_grants_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (328,'2026_10_20_120000_create_institution_status_snapshots_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (329,'2026_10_20_130000_scope_rep_statistics_snapshots',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (332,'2026_10_25_153106_make_duty_places_to_occupy_informational',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (333,'2026_10_27_120000_add_effective_on_to_duty_successions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (334,'2026_10_27_193000_drop_slug_from_duty_types_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (335,'2026_10_27_211849_add_timestamps_to_tenants_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (336,'2026_10_27_233932_add_cancelled_at_to_tasks_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (338,'2026_10_28_190000_add_assignment_origin_to_dutiables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (339,'2026_11_03_014052_add_meeting_kind_to_institutions_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (340,'2026_11_03_014304_refresh_generated_meeting_titles',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (341,'2026_11_05_000000_reset_successful_document_sync_attempts',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (342,'2026_11_06_000000_sanitize_content_part_html_fields',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (343,'2026_11_06_120000_move_meeting_kind_to_meetings',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (344,'2026_11_06_163631_create_user_microsoft_identities_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (345,'2026_11_08_150416_add_version_to_agenda_item_notes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (346,'2026_11_09_100000_create_learning_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (347,'2026_11_09_100100_seed_learning_system_steps',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (348,'2026_11_11_120000_add_topics_and_author_duty_to_comments_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (349,'2026_11_11_130000_add_thumbnail_columns_to_documents_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (352,'2026_11_12_120000_create_tree_ornaments_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (353,'2026_11_13_120000_create_advent_calendar_tables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (354,'2026_11_13_211018_remove_preference_noise_from_user_activity_log',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (355,'2026_11_13_211019_stop_users_updated_at_following_logins',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (356,'2026_11_13_220000_add_url_checks_to_knowledge_item_sources',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (357,'2026_11_14_120000_create_knowledge_item_structure_nodes_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (358,'2026_11_21_000000_add_performance_indexes',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (359,'2026_11_21_000000_sanitize_tag_descriptions',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (360,'2026_11_24_000000_create_emblems_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (361,'2026_11_24_000100_seed_season_emblems',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (362,'2026_11_30_003103_backfill_missing_news_publish_times',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (363,'2026_11_30_190000_rename_mf_emblem',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (365,'2026_12_03_120000_create_reservation_merge_redirects',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (366,'2026_12_04_014502_add_short_name_to_institution_types_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (367,'2026_12_07_120000_add_template_to_agenda_items_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (368,'2026_12_07_120100_seed_agenda_templates_on_institution_types',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (369,'2026_12_11_000001_unique_notification_digest_recipients',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (370,'2026_12_11_000002_create_notification_deliveries_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (371,'2026_12_11_120000_add_sync_recovery_to_mailing_lists_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (372,'2026_12_14_000000_index_dutiables_end_date',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (374,'2026_12_22_000100_add_languages_to_study_programs_and_dutiables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (375,'2026_12_22_000200_merge_mentor_duty_type',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (376,'2026_12_22_000300_add_import_fields_to_study_programs',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (378,'2026_12_22_000500_add_programmes_and_levels_to_dutiables',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (379,'2026_12_22_000600_preserve_approvals_after_user_deletion',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (381,'2026_12_23_000000_create_institution_study_program_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (382,'2026_12_23_000100_add_user_id_to_mailing_list_exclusions',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (383,'2026_12_24_000000_merge_navigation_item_types',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (384,'2026_12_24_000100_escape_plain_text_highlights',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (385,'2026_12_24_000200_replace_focused_page_layout',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (386,'2026_12_25_000000_replace_seasonal_weather_preference',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (387,'2026_12_25_000100_add_passes_to_institution_links',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (388,'2026_12_25_000200_seed_staff_evaluation_passes',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (389,'2026_12_25_000300_create_agenda_item_handoffs_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (390,'2026_12_25_000400_add_confirmation_to_agenda_items',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (391,'2026_12_26_000000_drop_legacy_type_and_responsibility_tables',17);
