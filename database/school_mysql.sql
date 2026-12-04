-- MySQL-compatible SQL dump generated from database/database.sqlite
-- Compatible with MySQL 8.0+ and MariaDB 10.2+ (Hostinger Shared Hosting)

SET NAMES utf8mb4;
SET TIME_ZONE = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- --------------------------------------------------------
-- Table structure for `academic_sessions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `academic_sessions`;
CREATE TABLE `academic_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `is_current` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `fees_locked_at` DATETIME NULL,
  `fees_locked_by` BIGINT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_sessions_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_academic_sessions_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `academic_sessions` (`id`, `school_id`, `name`, `start_date`, `end_date`, `is_current`, `created_at`, `updated_at`, `fees_locked_at`, `fees_locked_by`) VALUES
(1, 1, '2026-2027', '2026-04-01', '2027-03-31', 1, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL, NULL),
(2, 1, '2026-2027 (26-27)', '2026-04-01', '2027-03-25', 0, '2026-11-05 05:16:42', '2026-11-05 05:17:15', NULL, NULL),
(3, 1, '2025-2026 (25-26)', '2025-04-01', '2026-03-25', 0, '2026-11-05 05:16:42', '2026-11-05 05:17:15', NULL, NULL),
(4, 1, '2027-2028 (27-28)', '2027-04-01', '2028-03-25', 0, '2026-11-05 05:16:42', '2026-11-05 05:17:15', NULL, NULL),
(5, 1, '2028-2029 (28-29)', '2028-04-01', '2029-03-31', 0, '2026-11-05 05:31:40', '2026-11-05 05:31:40', NULL, NULL);

-- --------------------------------------------------------
-- Table structure for `admission_enquiries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `admission_enquiries`;
CREATE TABLE `admission_enquiries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NULL,
  `class_applying_for` VARCHAR(255) NULL,
  `source` VARCHAR(255) NOT NULL DEFAULT 'Walk-in',
  `status` VARCHAR(255) NOT NULL DEFAULT 'New',
  `next_follow_up` DATE NULL,
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `parent_name` VARCHAR(255) NULL,
  `school_class_id` BIGINT NULL,
  `assigned_to` BIGINT NULL,
  `enquiry_date` DATE NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_admission_enquiries_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `admission_sequences`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `admission_sequences`;
CREATE TABLE `admission_sequences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prefix` VARCHAR(255) NOT NULL,
  `year` VARCHAR(255) NOT NULL,
  `last_number` BIGINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admission_sequences_prefix_year_unique` (`prefix`, `year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `ai_chat_conversations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ai_chat_conversations`;
CREATE TABLE `ai_chat_conversations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `last_message` LONGTEXT NULL,
  `messages_json` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `alumni`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `alumni`;
CREATE TABLE `alumni` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NULL DEFAULT 1,
  `student_id` BIGINT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `gender` VARCHAR(255) NULL,
  `admission_no` VARCHAR(255) NULL,
  `batch_year` BIGINT NULL,
  `batch_label` VARCHAR(255) NULL,
  `last_class_name` VARCHAR(255) NULL,
  `last_section_name` VARCHAR(255) NULL,
  `date_of_birth` DATE NULL,
  `phone` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `city` VARCHAR(255) NULL,
  `state` VARCHAR(255) NULL,
  `country` VARCHAR(255) NULL,
  `address` LONGTEXT NULL,
  `occupation` VARCHAR(255) NULL,
  `organisation` VARCHAR(255) NULL,
  `designation` VARCHAR(255) NULL,
  `industry` VARCHAR(255) NULL,
  `higher_education` LONGTEXT NULL,
  `social_links` LONGTEXT NULL,
  `photo` VARCHAR(255) NULL,
  `consent_contact` TINYINT(1) NOT NULL DEFAULT 1,
  `consent_directory` TINYINT(1) NOT NULL DEFAULT 0,
  `consent_showcase` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` LONGTEXT NULL,
  `source` VARCHAR(255) NOT NULL DEFAULT 'graduated',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `contact_is_parent` TINYINT(1) NOT NULL DEFAULT 0,
  `passed_out_at` DATE NULL,
  `left_at` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `alumni_admission_no_index` (`admission_no`),
  KEY `alumni_batch_year_index` (`batch_year`),
  KEY `alumni_email_index` (`email`),
  KEY `alumni_organisation_index` (`organisation`),
  KEY `alumni_phone_index` (`phone`),
  KEY `alumni_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `alumni_event_rsvps`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `alumni_event_rsvps`;
CREATE TABLE `alumni_event_rsvps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alumni_event_id` BIGINT NOT NULL,
  `alumnus_id` BIGINT NULL,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `batch_year` BIGINT NULL,
  `response` VARCHAR(255) NOT NULL DEFAULT 'going',
  `guests` BIGINT NOT NULL DEFAULT 0,
  `note` VARCHAR(255) NULL,
  `pass_code` VARCHAR(255) NULL,
  `checked_in_at` DATETIME NULL,
  `source` VARCHAR(255) NOT NULL DEFAULT 'public',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `alumni_event_rsvps_alumni_event_id_index` (`alumni_event_id`),
  KEY `alumni_event_rsvps_alumnus_id_index` (`alumnus_id`),
  UNIQUE KEY `alumni_event_rsvps_pass_code_unique` (`pass_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `alumni_events`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `alumni_events`;
CREATE TABLE `alumni_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NULL DEFAULT 1,
  `title` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'meet',
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NULL,
  `venue` VARCHAR(255) NULL,
  `map_url` VARCHAR(255) NULL,
  `online_url` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `audience_batches` VARCHAR(255) NULL,
  `capacity` BIGINT NULL,
  `rsvp_deadline` DATE NULL,
  `max_guests` BIGINT NOT NULL DEFAULT 2,
  `allow_guests` TINYINT(1) NOT NULL DEFAULT 1,
  `contribution_note` VARCHAR(255) NULL,
  `cover_image` VARCHAR(255) NULL,
  `show_on_website` TINYINT(1) NOT NULL DEFAULT 1,
  `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
  `public_token` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alumni_events_public_token_unique` (`public_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `alumni_members`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `alumni_members`;
CREATE TABLE `alumni_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `batch_year` VARCHAR(255) NOT NULL,
  `current_job` VARCHAR(255) NULL,
  `company` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `phone` VARCHAR(255) NULL,
  `city` VARCHAR(255) NULL,
  `avatar` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `alumni_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `alumni_settings`;
CREATE TABLE `alumni_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NULL DEFAULT 1,
  `include_leavers` TINYINT(1) NOT NULL DEFAULT 0,
  `last_synced_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `alumni_settings` (`id`, `school_id`, `include_leavers`, `last_synced_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-11-09 16:44:28', '2026-11-06 10:34:19', '2026-11-09 16:44:28');

-- --------------------------------------------------------
-- Table structure for `assessment_occurrences`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `assessment_occurrences`;
CREATE TABLE `assessment_occurrences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assessment_id` BIGINT UNSIGNED NOT NULL,
  `sitting_date` DATE NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Grading',
  `marks_entered_count` BIGINT NOT NULL DEFAULT 0,
  `published_at` DATETIME NULL,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_assessment_occurrences_assessment_id` FOREIGN KEY (`assessment_id`) REFERENCES `classroom_assessments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `assessment_student_marks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `assessment_student_marks`;
CREATE TABLE `assessment_student_marks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `occurrence_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `marks_obtained` DECIMAL(16,4) NULL,
  `is_absent` TINYINT(1) NOT NULL DEFAULT 0,
  `feedback` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_assessment_student_marks_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assessment_student_marks_occurrence_id` FOREIGN KEY (`occurrence_id`) REFERENCES `assessment_occurrences` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_assignments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_assignments`;
CREATE TABLE `asset_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `assignable_type` VARCHAR(255) NOT NULL DEFAULT 'Staff',
  `assignable_id` BIGINT NULL,
  `holder_name` VARCHAR(255) NOT NULL,
  `assigned_date` DATE NOT NULL,
  `expected_return_date` DATE NULL,
  `returned_date` DATE NULL,
  `condition_on_assign` VARCHAR(255) NOT NULL DEFAULT 'Good',
  `condition_on_return` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_assignments_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_audit_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_audit_items`;
CREATE TABLE `asset_audit_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_audit_id` BIGINT UNSIGNED NOT NULL,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `expected_location` VARCHAR(255) NULL,
  `expected_holder` VARCHAR(255) NULL,
  `result` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `found_location` VARCHAR(255) NULL,
  `remarks` LONGTEXT NULL,
  `verified_by` VARCHAR(255) NULL,
  `verified_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_audit_items_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_asset_audit_items_asset_audit_id` FOREIGN KEY (`asset_audit_id`) REFERENCES `asset_audits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_audits`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_audits`;
CREATE TABLE `asset_audits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `scope` VARCHAR(255) NOT NULL DEFAULT 'All',
  `total_assets` BIGINT NOT NULL DEFAULT 0,
  `verified_count` BIGINT NOT NULL DEFAULT 0,
  `present_count` BIGINT NOT NULL DEFAULT 0,
  `missing_count` BIGINT NOT NULL DEFAULT 0,
  `damaged_count` BIGINT NOT NULL DEFAULT 0,
  `moved_count` BIGINT NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Open',
  `conducted_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `started_at` DATETIME NOT NULL,
  `completed_at` DATETIME NULL,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_categories`;
CREATE TABLE `asset_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `default_depreciation_method` VARCHAR(255) NOT NULL DEFAULT 'Straight Line',
  `default_useful_life_months` BIGINT NULL,
  `default_salvage_value_pct` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `default_depreciation_rate` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `description` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `asset_categories` (`id`, `name`, `code`, `default_depreciation_method`, `default_useful_life_months`, `default_salvage_value_pct`, `default_depreciation_rate`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'IT Equipment', 'IT', 'Written Down Value (WDV)', 36, 5, 40, 'Desktops, laptops, monitors, servers and networking gear.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(2, 'Furniture & Fixtures', 'FURN', 'Straight Line', 120, 10, 10, 'Classroom desks, benches, office chairs, almirahs and cupboards.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(3, 'AV Equipment', 'AV', 'Straight Line', 60, 5, 20, 'Projectors, smart boards, speakers and audio-visual setups.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(4, 'Lab Apparatus', 'LAB', 'Straight Line', 60, 5, 20, 'Physics, chemistry, biology equipment and microscopes.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(5, 'Sports Equipment', 'SPORT', 'Straight Line', 36, 0, 33.3, 'Court equipment, fitness gear, kits and outdoor posts.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(6, 'Vehicles', 'VEH', 'Written Down Value (WDV)', 96, 15, 15, 'School buses, vans and maintenance utility vehicles.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(7, 'Musical Instruments', 'MUSIC', 'Straight Line', 60, 10, 20, 'Guitars, keyboards, drums, tablas and audio accessories.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(8, 'Kitchen Equipment', 'KTCH', 'Straight Line', 60, 5, 20, 'Commercial stoves, refrigerators and cafeteria ovens.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(9, 'Monitor', 'MON', 'Declining Balance', 48, 5, 25, 'External displays and computer screens.', 1, '2026-11-06 11:24:12', '2026-11-06 11:24:12'),
(10, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 06:05:37', '2026-11-06 06:05:37'),
(11, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 06:08:52', '2026-11-06 06:08:52'),
(12, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 06:37:10', '2026-11-06 06:37:10'),
(13, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 06:48:12', '2026-11-06 06:48:12'),
(14, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 07:10:48', '2026-11-06 07:10:48'),
(15, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 10:39:29', '2026-11-06 10:39:29'),
(16, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 11:11:47', '2026-11-06 11:11:47'),
(17, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 12:05:36', '2026-11-06 12:05:36'),
(18, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 12:10:02', '2026-11-06 12:10:02'),
(19, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 12:14:05', '2026-11-06 12:14:05'),
(20, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 12:53:08', '2026-11-06 12:53:08'),
(21, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 12:58:15', '2026-11-06 12:58:15'),
(22, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 13:12:00', '2026-11-06 13:12:00'),
(23, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-06 13:17:21', '2026-11-06 13:17:21'),
(24, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-08 12:57:03', '2026-11-08 12:57:03'),
(25, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-08 13:19:42', '2026-11-08 13:19:42'),
(26, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-08 13:49:50', '2026-11-08 13:49:50'),
(27, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-08 15:47:49', '2026-11-08 15:47:49'),
(28, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-09 16:20:59', '2026-11-09 16:20:59'),
(29, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-09 16:24:21', '2026-11-09 16:24:21'),
(30, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-09 16:29:10', '2026-11-09 16:29:10'),
(31, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-09 16:37:46', '2026-11-09 16:37:46'),
(32, 'Test Robotics Kits', 'ROBO', 'Straight Line', 36, 0, 33.3, 'Robotics micro-controllers and sensors', 1, '2026-11-09 16:44:04', '2026-11-09 16:44:04');

-- --------------------------------------------------------
-- Table structure for `asset_depreciations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_depreciations`;
CREATE TABLE `asset_depreciations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `period_name` VARCHAR(255) NOT NULL,
  `fiscal_year` VARCHAR(255) NOT NULL,
  `depreciation_date` DATE NOT NULL,
  `method` VARCHAR(255) NOT NULL,
  `opening_value` DECIMAL(16,4) NOT NULL,
  `depreciation_amount` DECIMAL(16,4) NOT NULL,
  `accumulated_depreciation` DECIMAL(16,4) NOT NULL,
  `closing_value` DECIMAL(16,4) NOT NULL,
  `posted_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_depreciations_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_disposals`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_disposals`;
CREATE TABLE `asset_disposals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `disposal_method` VARCHAR(255) NOT NULL DEFAULT 'Sold',
  `disposal_date` DATE NOT NULL,
  `realised_value` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `book_value_at_disposal` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `gain_loss` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `recipient` VARCHAR(255) NULL,
  `reason` LONGTEXT NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Completed',
  `requested_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `document_path` VARCHAR(255) NULL,
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_disposals_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_items`;
CREATE TABLE `asset_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `asset_code` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NOT NULL DEFAULT 'IT & Electronics',
  `purchase_date` DATE NOT NULL,
  `cost_price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `current_value` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `location` VARCHAR(255) NULL,
  `condition` VARCHAR(255) NOT NULL DEFAULT 'Good',
  `assigned_to` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `asset_items_asset_code_unique` (`asset_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_maintenance_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_maintenance_logs`;
CREATE TABLE `asset_maintenance_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `schedule_id` BIGINT NULL,
  `maintenance_type` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'reported',
  `problem_description` LONGTEXT NULL,
  `reported_date` DATE NOT NULL,
  `completed_date` DATE NULL,
  `cost` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `performed_by` VARCHAR(255) NULL,
  `vendor_name` VARCHAR(255) NULL,
  `action_taken` LONGTEXT NULL,
  `external_provider` VARCHAR(255) NULL,
  `document_path` VARCHAR(255) NULL,
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_maintenance_logs_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_maintenance_schedules`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_maintenance_schedules`;
CREATE TABLE `asset_maintenance_schedules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `maintenance_type` VARCHAR(255) NOT NULL DEFAULT 'Routine Service',
  `frequency` VARCHAR(255) NOT NULL DEFAULT 'Monthly',
  `interval_days` BIGINT NOT NULL DEFAULT 30,
  `next_due_date` DATE NOT NULL,
  `assigned_to` VARCHAR(255) NULL,
  `vendor_id` BIGINT NULL,
  `vendor_name` VARCHAR(255) NULL,
  `estimated_cost` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `reminder_days_before` BIGINT NOT NULL DEFAULT 7,
  `notes` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_maintenance_schedules_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `asset_movements`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `asset_movements`;
CREATE TABLE `asset_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `asset_id` BIGINT UNSIGNED NOT NULL,
  `event_type` VARCHAR(255) NOT NULL,
  `event_date` DATE NOT NULL,
  `details` LONGTEXT NOT NULL,
  `actor` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_asset_movements_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `school_assets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `attendances`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `attendances`;
CREATE TABLE `attendances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NULL,
  `staff_id` BIGINT UNSIGNED NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `date` DATE NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'present',
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_attendances_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attendances_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attendances_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `audit_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT NULL,
  `user_name` VARCHAR(255) NULL,
  `event` VARCHAR(255) NOT NULL,
  `auditable_type` VARCHAR(255) NOT NULL,
  `auditable_id` BIGINT NOT NULL,
  `old_values` LONGTEXT NULL,
  `new_values` LONGTEXT NULL,
  `url` VARCHAR(255) NULL,
  `ip_address` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`, `auditable_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `audit_logs_user_id_index` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `event`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `url`, `ip_address`, `created_at`) VALUES
(1, 1, 'School Admin', 'created', 'App\\Models\\FeeGroup', 1, NULL, '{"school_id":1,"session_id":5,"name":"Tution Fees","description":null,"id":1}', 'POST school/fee-groups', '127.0.0.1', '2026-11-23 14:59:00'),
(2, 1, 'School Admin', 'created', 'App\\Models\\FeeMaster', 1, NULL, '{"school_id":1,"session_id":5,"fee_type_id":1,"class_id":4,"amount":200,"due_date":"2026-12-23","fine_amount":0,"id":1}', 'POST school/fee-groups', '127.0.0.1', '2026-11-23 14:59:00'),
(3, NULL, NULL, 'created', 'App\\Models\\PermissionPreset', 1, NULL, '{"slug":"class_teacher","name":"Class Teacher","description":"Owns a section: students, attendance, marks, homework and parent contact.","modules":"{\\"students\\":[\\"view\\",\\"edit\\"],\\"academics\\":[\\"view\\"],\\"exams\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"assessment\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"hpc\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"study_center\\":\\"*\\",\\"lesson_planner\\":\\"*\\",\\"qr_attendance\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"ptm\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"live_classes\\":\\"*\\",\\"library\\":[\\"view\\"],\\"help_center\\":\\"*\\",\\"apps_center\\":[\\"view\\"]}","is_system":true,"id":1}', 'console', NULL, '2026-12-02 07:36:35'),
(4, NULL, NULL, 'created', 'App\\Models\\PermissionPreset', 2, NULL, '{"slug":"subject_teacher","name":"Subject Teacher","description":"Teaches a subject across sections: planning, marks and material only.","modules":"{\\"students\\":[\\"view\\"],\\"academics\\":[\\"view\\"],\\"exams\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"assessment\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"study_center\\":\\"*\\",\\"lesson_planner\\":\\"*\\",\\"live_classes\\":\\"*\\",\\"help_center\\":[\\"view\\",\\"create\\"],\\"apps_center\\":[\\"view\\"]}","is_system":true,"id":2}', 'console', NULL, '2026-12-02 07:36:35'),
(5, NULL, NULL, 'created', 'App\\Models\\PermissionPreset', 3, NULL, '{"slug":"exam_coordinator","name":"Exam Coordinator","description":"Runs the exam cycle end to end, including on-screen marking.","modules":"{\\"students\\":[\\"view\\"],\\"academics\\":[\\"view\\"],\\"exams\\":\\"*\\",\\"online_exams\\":\\"*\\",\\"osm\\":\\"*\\",\\"assessment\\":\\"*\\",\\"cbc\\":[\\"view\\",\\"edit\\"],\\"hpc\\":[\\"view\\",\\"edit\\"],\\"certificates\\":[\\"view\\",\\"create\\"],\\"help_center\\":[\\"view\\"]}","is_system":true,"id":3}', 'console', NULL, '2026-12-02 07:36:35'),
(6, NULL, NULL, 'created', 'App\\Models\\PermissionPreset', 4, NULL, '{"slug":"head_of_department","name":"Head of Department","description":"Subject teaching plus oversight of planning, PTM and lab resources.","modules":"{\\"students\\":[\\"view\\"],\\"academics\\":[\\"view\\",\\"edit\\"],\\"exams\\":\\"*\\",\\"assessment\\":\\"*\\",\\"cbc\\":\\"*\\",\\"hpc\\":\\"*\\",\\"lesson_planner\\":\\"*\\",\\"study_center\\":\\"*\\",\\"online_exams\\":\\"*\\",\\"ptm\\":\\"*\\",\\"labs\\":\\"*\\",\\"library\\":[\\"view\\",\\"create\\",\\"edit\\"],\\"surveys\\":[\\"view\\"],\\"live_classes\\":\\"*\\",\\"help_center\\":\\"*\\",\\"apps_center\\":[\\"view\\"]}","is_system":true,"id":4}', 'console', NULL, '2026-12-02 07:36:35'),
(7, NULL, NULL, 'created', 'App\\Models\\PermissionPreset', 5, NULL, '{"slug":"read_only","name":"Read Only (Observer)","description":"Can look at academic data but change nothing.","modules":"{\\"students\\":[\\"view\\"],\\"academics\\":[\\"view\\"],\\"exams\\":[\\"view\\"],\\"assessment\\":[\\"view\\"],\\"hpc\\":[\\"view\\"],\\"cbc\\":[\\"view\\"],\\"study_center\\":[\\"view\\"],\\"lesson_planner\\":[\\"view\\"],\\"apps_center\\":[\\"view\\"]}","is_system":true,"id":5}', 'console', NULL, '2026-12-02 07:36:35'),
(8, NULL, NULL, 'created', 'App\\Models\\PermissionPreset', 6, NULL, '{"slug":"no_access","name":"No Access","description":"Dashboard only. Use when onboarding or offboarding someone.","modules":"[]","is_system":true,"id":6}', 'console', NULL, '2026-12-02 07:36:35');

-- --------------------------------------------------------
-- Table structure for `bank_accounts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `bank_accounts`;
CREATE TABLE `bank_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `bank_name` VARCHAR(255) NOT NULL,
  `account_name` VARCHAR(255) NOT NULL,
  `account_number` VARCHAR(255) NOT NULL,
  `ifsc_code` VARCHAR(255) NULL,
  `branch` VARCHAR(255) NULL,
  `current_balance` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `account_type` VARCHAR(255) NOT NULL DEFAULT 'Current',
  `opening_balance` DECIMAL(16,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bank_accounts_school_account_unique` (`school_id`, `account_number`),
  CONSTRAINT `fk_bank_accounts_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `biometric_device_commands`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `biometric_device_commands`;
CREATE TABLE `biometric_device_commands` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` BIGINT UNSIGNED NOT NULL,
  `command` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `response` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_biometric_device_commands_device_id` FOREIGN KEY (`device_id`) REFERENCES `biometric_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `biometric_devices`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `biometric_devices`;
CREATE TABLE `biometric_devices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `serial_number` VARCHAR(255) NULL,
  `brand` VARCHAR(255) NOT NULL DEFAULT 'ZKTeco',
  `push_mode` VARCHAR(255) NOT NULL DEFAULT 'agent',
  `ip_address` VARCHAR(255) NULL,
  `port` BIGINT NOT NULL DEFAULT 4370,
  `direction` VARCHAR(255) NOT NULL DEFAULT 'auto',
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `online_status` VARCHAR(255) NOT NULL DEFAULT 'offline',
  `is_attendance` TINYINT(1) NOT NULL DEFAULT 1,
  `is_monitoring` TINYINT(1) NOT NULL DEFAULT 0,
  `last_sync_at` DATETIME NULL,
  `last_heartbeat_at` DATETIME NULL,
  `firmware_version` VARCHAR(255) NULL,
  `user_count` BIGINT NOT NULL DEFAULT 0,
  `fingerprint_count` BIGINT NOT NULL DEFAULT 0,
  `face_count` BIGINT NOT NULL DEFAULT 0,
  `log_count` BIGINT NOT NULL DEFAULT 0,
  `device_info` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `biometric_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `biometric_logs`;
CREATE TABLE `biometric_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `device_id` BIGINT UNSIGNED NULL,
  `person_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `person_id` BIGINT NULL,
  `user_device_pin` VARCHAR(255) NULL,
  `punch_time` DATETIME NOT NULL,
  `direction` VARCHAR(255) NOT NULL DEFAULT 'Check-IN',
  `method` VARCHAR(255) NOT NULL DEFAULT 'Fingerprint',
  `processed` TINYINT(1) NOT NULL DEFAULT 1,
  `status` VARCHAR(255) NOT NULL DEFAULT 'synced',
  `raw_data` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_biometric_logs_device_id` FOREIGN KEY (`device_id`) REFERENCES `biometric_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `biometric_monitoring_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `biometric_monitoring_logs`;
CREATE TABLE `biometric_monitoring_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `device_id` BIGINT UNSIGNED NULL,
  `person_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `person_id` BIGINT NULL,
  `person_name` VARCHAR(255) NOT NULL DEFAULT 'Unknown / Visitor',
  `snapshot_url` VARCHAR(255) NULL,
  `camera_name` VARCHAR(255) NOT NULL DEFAULT 'Main Gate AI Camera',
  `detection_type` VARCHAR(255) NOT NULL DEFAULT 'Face',
  `confidence` DECIMAL(16,4) NOT NULL DEFAULT 98.5,
  `liveness` VARCHAR(255) NOT NULL DEFAULT 'Verified',
  `detected_at` DATETIME NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_biometric_monitoring_logs_device_id` FOREIGN KEY (`device_id`) REFERENCES `biometric_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `biometric_system_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `biometric_system_logs`;
CREATE TABLE `biometric_system_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `device_id` BIGINT NULL,
  `level` VARCHAR(255) NOT NULL DEFAULT 'INFO',
  `message` LONGTEXT NOT NULL,
  `logged_at` DATETIME NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `book_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `book_categories`;
CREATE TABLE `book_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `book_categories` (`id`, `name`, `code`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Science & Mathematics', 'SCI-MATH', 'Textbooks and reference material for STEM', '2026-11-05 12:45:29', '2026-11-05 12:45:29'),
(2, 'Literature & Languages', 'LIT-LANG', 'English, Hindi, and Regional literature classics', '2026-11-05 12:45:29', '2026-11-05 12:45:29'),
(3, 'Science & Mathematics', 'SCI-MATH', 'Textbooks and reference material for STEM', '2026-11-05 12:45:42', '2026-11-05 12:45:42'),
(4, 'Literature & Languages', 'LIT-LANG', 'English, Hindi, and Regional literature classics', '2026-11-05 12:45:42', '2026-11-05 12:45:42');

-- --------------------------------------------------------
-- Table structure for `book_issues`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `book_issues`;
CREATE TABLE `book_issues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `book_id` BIGINT NOT NULL,
  `member_type` VARCHAR(255) NOT NULL DEFAULT 'Student',
  `member_id` BIGINT NOT NULL,
  `member_name` VARCHAR(255) NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE NULL,
  `fine_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Issued',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `branches`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `branches`;
CREATE TABLE `branches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `city` VARCHAR(255) NULL,
  `phone` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_branches_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `branches` (`id`, `school_id`, `name`, `code`, `city`, `phone`, `created_at`, `updated_at`) VALUES
(1, 1, 'Main Campus', 'YIS-MAIN', 'New Delhi', '+91 98765 43210', '2026-11-04 16:55:14', '2026-11-04 16:55:14'),
(2, 1, 'North City Branch', 'YIS-NORTH', 'North Delhi', '+91 98765 43211', '2026-11-04 16:55:14', '2026-11-04 16:55:14');

-- --------------------------------------------------------
-- Table structure for `broadcast_messages`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `broadcast_messages`;
CREATE TABLE `broadcast_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NULL,
  `subject` VARCHAR(255) NOT NULL,
  `body` LONGTEXT NULL,
  `channels` LONGTEXT NULL,
  `recipient_group` VARCHAR(255) NOT NULL DEFAULT 'All Parents',
  `class_ids` LONGTEXT NULL,
  `student_ids` LONGTEXT NULL,
  `recipients_count` BIGINT NOT NULL DEFAULT 0,
  `sent_count` BIGINT NOT NULL DEFAULT 0,
  `delivered_count` BIGINT NOT NULL DEFAULT 0,
  `opened_count` BIGINT NOT NULL DEFAULT 0,
  `failed_count` BIGINT NOT NULL DEFAULT 0,
  `estimated_cost` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Completed',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_broadcast_messages_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `broadcast_templates`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `broadcast_templates`;
CREATE TABLE `broadcast_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NULL,
  `channel` VARCHAR(255) NOT NULL DEFAULT 'SMS',
  `name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NOT NULL DEFAULT 'General Notice',
  `dlt_template_id` VARCHAR(255) NULL,
  `body` LONGTEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_broadcast_templates_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `broadcast_templates` (`id`, `school_id`, `channel`, `name`, `category`, `dlt_template_id`, `body`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'sms', 'School Holiday Notice', 'General Notice', '1107161234567890101', 'Dear Parent, school will remain closed on {{date_text}} due to {{reason}}. Classes resume on {{resume_date}}. - {{school_name}}', 1, '2026-11-06 02:42:58', '2026-11-06 02:42:58'),
(2, 1, 'sms', 'Student Absentee Alert', 'Attendance Alert', '1107161234567890102', 'Dear Parent, your ward {{student_name}} of Class {{class_name}} is marked ABSENT today ({{date_text}}). Contact office for queries. - {{school_name}}', 1, '2026-11-06 02:42:58', '2026-11-06 02:42:58'),
(3, 1, 'sms', 'Pending Fee Reminder', 'Fee Reminder', '1107161234567890103', 'Dear Parent, pending tuition fee of Rs. {{due_amount}} for {{student_name}} is due by {{due_date}}. Kindly pay online or at gate counter. - {{school_name}}', 1, '2026-11-06 02:42:58', '2026-11-06 02:42:58'),
(4, 1, 'sms', 'PTM Meeting Invite', 'General Notice', '1107161234567890104', 'Dear Parent, Parent-Teacher Meeting (PTM) for {{class_name}} is scheduled on {{date_text}} from {{time_slot}}. Your presence is requested. - {{school_name}}', 1, '2026-11-06 02:42:58', '2026-11-06 02:42:58'),
(5, 1, 'whatsapp', 'Fee Due Reminder (WhatsApp Pro)', 'Fee Reminder', '', 'Hello {{parent_name}}, this is a friendly reminder from {{school_name}} regarding tuition fee of Rs. {{due_amount}} for {{student_name}} (Adm No: {{admission_no}}). Please clear before {{due_date}} to avoid late fee.', 1, '2026-11-06 02:42:58', '2026-11-06 02:42:58'),
(6, 1, 'whatsapp', 'Exam Schedule Notification', 'Exam Schedule', '', 'Greetings from {{school_name}}! The date-sheet for {{exam_name}} has been published. Exams begin on {{start_date}}. Check student diary or parent portal for details.', 1, '2026-11-06 02:42:58', '2026-11-06 02:42:58'),
(7, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 02:56:01', '2026-11-06 02:56:01'),
(8, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 02:58:07', '2026-11-06 02:58:07'),
(9, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 03:00:18', '2026-11-06 03:00:18'),
(10, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 03:33:58', '2026-11-06 03:33:58'),
(11, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 03:54:38', '2026-11-06 03:54:38'),
(12, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 04:16:12', '2026-11-06 04:16:12'),
(13, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 04:25:03', '2026-11-06 04:25:03'),
(14, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 04:48:42', '2026-11-06 04:48:42'),
(15, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 05:03:34', '2026-11-06 05:03:34'),
(16, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 05:16:16', '2026-11-06 05:16:16'),
(17, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 06:08:06', '2026-11-06 06:08:06'),
(18, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 06:36:26', '2026-11-06 06:36:26'),
(19, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 06:47:24', '2026-11-06 06:47:24'),
(20, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 07:09:58', '2026-11-06 07:09:58'),
(21, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 10:38:48', '2026-11-06 10:38:48'),
(22, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 11:11:05', '2026-11-06 11:11:05'),
(23, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 12:04:47', '2026-11-06 12:04:47'),
(24, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 12:09:18', '2026-11-06 12:09:18'),
(25, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 12:13:22', '2026-11-06 12:13:22'),
(26, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 12:52:23', '2026-11-06 12:52:23'),
(27, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 12:57:31', '2026-11-06 12:57:31'),
(28, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 13:11:17', '2026-11-06 13:11:17'),
(29, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-06 13:16:39', '2026-11-06 13:16:39'),
(30, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-08 12:56:11', '2026-11-08 12:56:11'),
(31, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-08 13:18:56', '2026-11-08 13:18:56'),
(32, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-08 13:49:05', '2026-11-08 13:49:05'),
(33, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-08 15:47:04', '2026-11-08 15:47:04'),
(34, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-09 16:15:02', '2026-11-09 16:15:02'),
(35, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-09 16:23:25', '2026-11-09 16:23:25'),
(36, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-09 16:28:22', '2026-11-09 16:28:22'),
(37, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-09 16:37:01', '2026-11-09 16:37:01'),
(38, 1, 'sms', 'Exam Hall Ticket Release', 'Exam Schedule', '1107169999999999999', 'Dear Parent, Hall Ticket for Term 2 exam of {{student_name}} is now available for download. - {{school_name}}', 1, '2026-11-09 16:43:20', '2026-11-09 16:43:20');

-- --------------------------------------------------------
-- Table structure for `buildings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `buildings`;
CREATE TABLE `buildings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `floors` BIGINT NOT NULL DEFAULT 3,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `notes` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_buildings_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `campus_workers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `campus_workers`;
CREATE TABLE `campus_workers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `badge_number` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NULL,
  `category` VARCHAR(255) NOT NULL DEFAULT 'General',
  `agency_name` VARCHAR(255) NULL,
  `agency_contact` VARCHAR(255) NULL,
  `id_proof` VARCHAR(255) NULL,
  `valid_from` DATE NOT NULL,
  `valid_to` DATE NOT NULL,
  `photo` VARCHAR(255) NULL,
  `police_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `police_verified_on` DATE NULL,
  `police_document` VARCHAR(255) NULL,
  `is_on_campus` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campus_workers_badge_number_unique` (`badge_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_categories`;
CREATE TABLE `canteen_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `color` VARCHAR(255) NOT NULL DEFAULT '#ef4444',
  `sort` BIGINT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `canteen_categories` (`id`, `name`, `color`, `sort`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Hot Meals', '#10b981', 1, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(2, 'Snacks', '#ef4444', 2, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(3, 'Bakery', '#f59e0b', 3, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(4, 'Beverages & Tea', '#8b5cf6', 4, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(5, 'Juices & Shakes', '#f97316', 5, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(6, 'Packaged', '#0ea5e9', 6, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(7, 'Stationery', '#64748b', 7, 1, '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(8, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:00:36', '2026-11-06 12:00:36'),
(9, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:02:47', '2026-11-06 12:02:47'),
(10, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:06:33', '2026-11-06 12:06:33'),
(11, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:07:31', '2026-11-06 12:07:31'),
(12, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:11:10', '2026-11-06 12:11:10'),
(13, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:14:59', '2026-11-06 12:14:59'),
(14, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:54:08', '2026-11-06 12:54:08'),
(15, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:55:39', '2026-11-06 12:55:39'),
(16, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 12:59:10', '2026-11-06 12:59:10'),
(17, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 13:12:54', '2026-11-06 13:12:54'),
(18, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-06 13:18:14', '2026-11-06 13:18:14'),
(19, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-08 12:58:08', '2026-11-08 12:58:08'),
(20, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-08 13:20:38', '2026-11-08 13:20:38'),
(21, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-08 13:50:45', '2026-11-08 13:50:45'),
(22, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-08 15:48:50', '2026-11-08 15:48:50'),
(23, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:18:00', '2026-11-09 16:18:00'),
(24, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:25:33', '2026-11-09 16:25:33'),
(25, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:26:14', '2026-11-09 16:26:14'),
(26, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:30:10', '2026-11-09 16:30:10'),
(27, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:31:33', '2026-11-09 16:31:33'),
(28, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:33:14', '2026-11-09 16:33:14'),
(29, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:35:05', '2026-11-09 16:35:05'),
(30, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:38:43', '2026-11-09 16:38:43'),
(31, 'Desserts & Sweets', '#ec4899', 8, 1, '2026-11-09 16:45:08', '2026-11-09 16:45:08');

-- --------------------------------------------------------
-- Table structure for `canteen_counters`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_counters`;
CREATE TABLE `canteen_counters` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `outlet_id` BIGINT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `staff_id` BIGINT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_order_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_order_items`;
CREATE TABLE `canteen_order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT NOT NULL,
  `product_id` BIGINT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `unit_price` DECIMAL(16,4) NOT NULL,
  `qty` BIGINT NOT NULL DEFAULT 1,
  `total` DECIMAL(16,4) NOT NULL,
  `cost_price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_orders`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_orders`;
CREATE TABLE `canteen_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(255) NOT NULL,
  `shift_id` BIGINT NULL,
  `outlet_id` BIGINT NOT NULL,
  `counter_id` BIGINT NULL,
  `cashier_id` BIGINT NULL,
  `wallet_id` BIGINT NULL,
  `payment_method` VARCHAR(255) NOT NULL DEFAULT 'wallet',
  `subtotal` DECIMAL(16,4) NOT NULL,
  `discount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `discount_reason` VARCHAR(255) NULL,
  `tax` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `net_total` DECIMAL(16,4) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'paid',
  `void_reason` VARCHAR(255) NULL,
  `voided_at` DATETIME NULL,
  `voided_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `client_uuid` VARCHAR(255) NULL,
  `wallet_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `cash_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `upi_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `card_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `refunded_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `wallet_refunded` DECIMAL(16,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_orders_client_uuid_unique` (`client_uuid`),
  UNIQUE KEY `canteen_orders_order_no_unique` (`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_outlets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_outlets`;
CREATE TABLE `canteen_outlets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'canteen',
  `operator` VARCHAR(255) NOT NULL DEFAULT 'school',
  `contractor_name` VARCHAR(255) NULL,
  `commission_pct` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_outlets_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_products`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_products`;
CREATE TABLE `canteen_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `category_id` BIGINT NULL,
  `price` DECIMAL(16,4) NOT NULL,
  `cost_price` DECIMAL(16,4) NULL,
  `food_mark` VARCHAR(255) NOT NULL DEFAULT 'veg',
  `tax_rate` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `hsn_sac` VARCHAR(255) NULL,
  `barcode` VARCHAR(255) NULL,
  `unit` VARCHAR(255) NOT NULL DEFAULT 'pc',
  `sort` BIGINT NOT NULL DEFAULT 0,
  `image` VARCHAR(255) NULL,
  `allergens` LONGTEXT NULL,
  `track_stock` TINYINT(1) NOT NULL DEFAULT 0,
  `min_stock` BIGINT NOT NULL DEFAULT 0,
  `inventory_item_id` BIGINT NULL,
  `store_unit_factor` DECIMAL(16,4) NOT NULL DEFAULT 1,
  `outlet_ids` LONGTEXT NULL,
  `is_sold_out` TINYINT(1) NOT NULL DEFAULT 0,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `category` VARCHAR(255) NULL,
  `stock_qty` BIGINT NOT NULL DEFAULT 50,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_refunds`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_refunds`;
CREATE TABLE `canteen_refunds` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `refund_no` VARCHAR(255) NOT NULL,
  `order_id` BIGINT NULL,
  `wallet_id` BIGINT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `refund_to` VARCHAR(255) NOT NULL DEFAULT 'wallet',
  `reason` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'settled',
  `approved_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_refunds_refund_no_unique` (`refund_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_settings`;
CREATE TABLE `canteen_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(255) NOT NULL,
  `value` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `canteen_settings` (`id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'cashless_mandatory', '1', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(2, 'default_daily_limit', '200', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(3, 'enable_cash_at_pos', '1', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(4, 'allow_overdraft', '0', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(5, 'forfeit_leavers_balance', '0', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(6, 'dietary_alerts_enabled', '1', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(7, 'low_balance_threshold', '50', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(8, 'parent_sms_alerts', '1', '2026-11-06 16:55:01', '2026-11-06 16:55:01'),
(9, 'student_daily_limit', '220', '2026-11-06 11:57:31', '2026-11-06 11:57:31'),
(10, 'counter_topups', '1', '2026-11-06 11:57:31', '2026-11-06 11:57:31'),
(11, 'receipt_footer', 'MultiSchool Cashless Campus - Thanks!', '2026-11-06 11:57:31', '2026-11-06 11:57:31');

-- --------------------------------------------------------
-- Table structure for `canteen_settlements`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_settlements`;
CREATE TABLE `canteen_settlements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `settlement_no` VARCHAR(255) NOT NULL,
  `outlet_id` BIGINT NOT NULL,
  `from_date` DATE NOT NULL,
  `to_date` DATE NOT NULL,
  `days_count` BIGINT NOT NULL DEFAULT 1,
  `gross_sales` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `net_sales` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `commission_pct` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `commission_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `payable_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
  `paid_at` DATETIME NULL,
  `payment_reference` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_settlements_settlement_no_unique` (`settlement_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_shifts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_shifts`;
CREATE TABLE `canteen_shifts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shift_no` VARCHAR(255) NOT NULL,
  `outlet_id` BIGINT NOT NULL,
  `counter_id` BIGINT NULL,
  `staff_id` BIGINT NULL,
  `opened_at` DATETIME NOT NULL,
  `closed_at` DATETIME NULL,
  `opening_cash` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `closing_cash` DECIMAL(16,4) NULL,
  `counted_cash` DECIMAL(16,4) NULL,
  `cash_difference` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `wallet_sales` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `cash_sales` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `total_sales` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `orders_count` BIGINT NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'open',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_shifts_shift_no_unique` (`shift_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_stock_levels`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_stock_levels`;
CREATE TABLE `canteen_stock_levels` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT NOT NULL,
  `outlet_id` BIGINT NOT NULL,
  `quantity` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_stock_movements`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_stock_movements`;
CREATE TABLE `canteen_stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `movement_no` VARCHAR(255) NULL,
  `product_id` BIGINT NOT NULL,
  `from_outlet_id` BIGINT NULL,
  `to_outlet_id` BIGINT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'adjustment',
  `qty` DECIMAL(16,4) NOT NULL,
  `reason` VARCHAR(255) NULL,
  `note` LONGTEXT NULL,
  `performed_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_topups`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_topups`;
CREATE TABLE `canteen_topups` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `topup_no` VARCHAR(255) NOT NULL,
  `wallet_id` BIGINT NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `method` VARCHAR(255) NOT NULL DEFAULT 'cash',
  `status` VARCHAR(255) NOT NULL DEFAULT 'completed',
  `gateway_ref` VARCHAR(255) NULL,
  `cashier_id` BIGINT NULL,
  `shift_id` BIGINT NULL,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_topups_topup_no_unique` (`topup_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_transactions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_transactions`;
CREATE TABLE `canteen_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `txn_no` VARCHAR(255) NOT NULL,
  `wallet_id` BIGINT NOT NULL,
  `order_id` BIGINT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'purchase',
  `direction` VARCHAR(255) NOT NULL DEFAULT 'debit',
  `amount` DECIMAL(16,4) NOT NULL,
  `balance_before` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `balance_after` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `method` VARCHAR(255) NOT NULL DEFAULT 'wallet',
  `description` VARCHAR(255) NULL,
  `reference_no` VARCHAR(255) NULL,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_transactions_txn_no_unique` (`txn_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `canteen_wallets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `canteen_wallets`;
CREATE TABLE `canteen_wallets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `wallet_no` VARCHAR(255) NOT NULL,
  `holder_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `holder_id` BIGINT NOT NULL,
  `card_uid` VARCHAR(255) NULL,
  `balance` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `daily_limit` DECIMAL(16,4) NOT NULL DEFAULT 200,
  `parent_daily_limit` DECIMAL(16,4) NULL,
  `parent_txn_limit` DECIMAL(16,4) NULL,
  `pin_mode` VARCHAR(255) NOT NULL DEFAULT 'never',
  `pin` VARCHAR(255) NULL,
  `pin_above_amount` DECIMAL(16,4) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `frozen_reason` VARCHAR(255) NULL,
  `last_used_at` DATETIME NULL,
  `user_type` VARCHAR(255) NULL,
  `user_id` BIGINT NULL,
  `user_name` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `canteen_wallets_wallet_no_unique` (`wallet_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cashier_shifts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cashier_shifts`;
CREATE TABLE `cashier_shifts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `user_id` BIGINT NOT NULL,
  `cashier_name` VARCHAR(100) NOT NULL,
  `opened_at` DATETIME NOT NULL,
  `closed_at` DATETIME NULL,
  `opening_float` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `expected_cash` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `expected_upi` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `expected_card` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `actual_cash` DECIMAL(10,2) NULL,
  `variance` DECIMAL(10,2) NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `expected_cheque` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_other` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_bank` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `closed_by` BIGINT NULL,
  `force_closed` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_assessments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_assessments`;
CREATE TABLE `cbc_assessments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `class_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `subject_id` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `assessment_date` DATE NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Formative',
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `cbc_assessments_school_id_class_id_section_id_subject_id_index` (`school_id`, `class_id`, `section_id`, `subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_competencies`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_competencies`;
CREATE TABLE `cbc_competencies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `indicators` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `cbc_competencies_school_id_index` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_competency_observations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_competency_observations`;
CREATE TABLE `cbc_competency_observations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `cbc_competency_id` BIGINT UNSIGNED NOT NULL,
  `rubric_level` VARCHAR(255) NULL,
  `remark` LONGTEXT NULL,
  `observed_by` BIGINT UNSIGNED NULL,
  `observed_on` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cbc_competency_observations_unique` (`school_id`, `student_id`, `cbc_competency_id`),
  CONSTRAINT `fk_cbc_competency_observations_observed_by` FOREIGN KEY (`observed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cbc_competency_observations_cbc_competency_id` FOREIGN KEY (`cbc_competency_id`) REFERENCES `cbc_competencies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cbc_competency_observations_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_outcomes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_outcomes`;
CREATE TABLE `cbc_outcomes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `cbc_strand_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `cbc_outcomes_cbc_strand_id_index` (`cbc_strand_id`),
  KEY `cbc_outcomes_school_id_index` (`school_id`),
  CONSTRAINT `fk_cbc_outcomes_cbc_strand_id` FOREIGN KEY (`cbc_strand_id`) REFERENCES `cbc_strands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_pathways`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_pathways`;
CREATE TABLE `cbc_pathways` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `icon` VARCHAR(255) NULL DEFAULT 'fa-solid fa-graduation-cap',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `cbc_pathways_school_id_index` (`school_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_report_summaries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_report_summaries`;
CREATE TABLE `cbc_report_summaries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `academic_session_id` BIGINT NULL,
  `summary` LONGTEXT NULL,
  `recommendations` LONGTEXT NULL,
  `authored_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cbc_report_summaries_unique` (`school_id`, `student_id`, `academic_session_id`),
  CONSTRAINT `fk_cbc_report_summaries_authored_by` FOREIGN KEY (`authored_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cbc_report_summaries_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_strands`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_strands`;
CREATE TABLE `cbc_strands` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `subject_id` BIGINT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `cbc_strands_school_id_subject_id_index` (`school_id`, `subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_student_evaluations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_student_evaluations`;
CREATE TABLE `cbc_student_evaluations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL,
  `cbc_assessment_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `cbc_outcome_id` BIGINT UNSIGNED NULL,
  `rubric_level` VARCHAR(255) NULL,
  `teacher_feedback` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cbc_student_evaluations_unique` (`school_id`, `cbc_assessment_id`, `student_id`, `cbc_outcome_id`),
  CONSTRAINT `fk_cbc_student_evaluations_cbc_outcome_id` FOREIGN KEY (`cbc_outcome_id`) REFERENCES `cbc_outcomes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cbc_student_evaluations_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cbc_student_evaluations_cbc_assessment_id` FOREIGN KEY (`cbc_assessment_id`) REFERENCES `cbc_assessments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cbc_tracks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cbc_tracks`;
CREATE TABLE `cbc_tracks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `cbc_pathway_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `compulsory_subjects` LONGTEXT NULL,
  `elective_subjects` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `cbc_tracks_cbc_pathway_id_index` (`cbc_pathway_id`),
  KEY `cbc_tracks_school_id_index` (`school_id`),
  CONSTRAINT `fk_cbc_tracks_cbc_pathway_id` FOREIGN KEY (`cbc_pathway_id`) REFERENCES `cbc_pathways` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cctv_cameras`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cctv_cameras`;
CREATE TABLE `cctv_cameras` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `camera_name` VARCHAR(255) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(255) NULL,
  `stream_url` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Online',
  `resolution` VARCHAR(255) NOT NULL DEFAULT '1080p',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `certificate_templates`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `certificate_templates`;
CREATE TABLE `certificate_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `certificate_type` VARCHAR(255) NOT NULL DEFAULT 'Transfer Certificate',
  `layout` VARCHAR(255) NOT NULL DEFAULT 'Landscape',
  `header_text` LONGTEXT NULL,
  `body_content` LONGTEXT NULL,
  `footer_text` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `certificate_templates` (`id`, `name`, `certificate_type`, `layout`, `header_text`, `body_content`, `footer_text`, `created_at`, `updated_at`) VALUES
(1, 'Official School Transfer Certificate (TC)', 'Transfer Certificate', 'Portrait', 'DELHI PUBLIC ACADEMY - AFFILIATION NO. 213009', 'This is to certify that {student_name}, son/daughter of {father_name}, was a student of Class {class}.', 'Verified by Principal & Examination Controller', '2026-11-05 12:45:42', '2026-11-05 12:45:42');

-- --------------------------------------------------------
-- Table structure for `class_subjects`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `class_subjects`;
CREATE TABLE `class_subjects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `teacher_id` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `section_id` BIGINT NULL,
  `school_id` BIGINT NULL,
  `is_elective` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_class_subjects_subject_id` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_class_subjects_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=215 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `class_subjects` (`id`, `class_id`, `subject_id`, `teacher_id`, `created_at`, `updated_at`, `section_id`, `school_id`, `is_elective`) VALUES
(1, 13, 1, NULL, NULL, NULL, NULL, NULL, 0),
(2, 13, 2, NULL, NULL, NULL, NULL, NULL, 0),
(3, 13, 3, NULL, NULL, NULL, NULL, NULL, 0),
(4, 13, 4, NULL, NULL, NULL, NULL, NULL, 0),
(5, 13, 5, NULL, NULL, NULL, NULL, NULL, 0),
(6, 13, 6, NULL, NULL, NULL, NULL, NULL, 0),
(7, 13, 7, NULL, NULL, NULL, NULL, NULL, 0),
(8, 13, 8, NULL, NULL, NULL, NULL, NULL, 0),
(9, 12, 1, NULL, NULL, NULL, NULL, NULL, 0),
(10, 12, 2, NULL, NULL, NULL, NULL, NULL, 0),
(11, 12, 3, NULL, NULL, NULL, NULL, NULL, 0),
(12, 12, 4, NULL, NULL, NULL, NULL, NULL, 0),
(13, 12, 5, NULL, NULL, NULL, NULL, NULL, 0),
(14, 12, 6, NULL, NULL, NULL, NULL, NULL, 0),
(15, 12, 7, NULL, NULL, NULL, NULL, NULL, 0),
(16, 12, 8, NULL, NULL, NULL, NULL, NULL, 0),
(17, 11, 1, NULL, NULL, NULL, NULL, NULL, 0),
(18, 11, 2, NULL, NULL, NULL, NULL, NULL, 0),
(19, 11, 3, NULL, NULL, NULL, NULL, NULL, 0),
(20, 11, 4, NULL, NULL, NULL, NULL, NULL, 0),
(21, 11, 5, NULL, NULL, NULL, NULL, NULL, 0),
(22, 11, 6, NULL, NULL, NULL, NULL, NULL, 0),
(23, 11, 7, NULL, NULL, NULL, NULL, NULL, 0),
(24, 11, 8, NULL, NULL, NULL, NULL, NULL, 0),
(25, 13, 1, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(26, 13, 2, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(27, 13, 3, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(28, 13, 4, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(29, 13, 5, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(30, 13, 6, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(31, 13, 7, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(32, 13, 8, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(33, 13, 9, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(34, 13, 10, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(35, 13, 11, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 1),
(36, 13, 12, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(37, 13, 13, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(38, 13, 14, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(39, 13, 15, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(40, 13, 16, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(41, 13, 17, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(42, 13, 18, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 1),
(43, 13, 19, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 0),
(44, 13, 20, NULL, '2026-11-05 05:17:15', '2026-11-05 05:17:15', 25, 1, 1),
(45, 1, 20, NULL, '2026-11-08 15:22:07', '2026-11-08 15:22:07', 1, 1, 1),
(46, 1, 20, NULL, '2026-11-08 15:22:07', '2026-11-08 15:22:07', 2, 1, 1),
(47, 1, 20, NULL, '2026-11-08 15:22:07', '2026-11-08 15:22:07', 27, 1, 1),
(48, 1, 20, NULL, '2026-11-08 15:22:07', '2026-11-08 15:22:07', 28, 1, 1),
(49, 1, 20, NULL, '2026-11-08 15:22:07', '2026-11-08 15:22:07', 58, 1, 1),
(99, 1, 8, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 1, 1, 0),
(100, 1, 8, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 2, 1, 0),
(101, 1, 8, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 27, 1, 0),
(102, 1, 8, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 28, 1, 0),
(103, 1, 8, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 58, 1, 0),
(153, 1, 6, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 1, 1, 0),
(154, 1, 6, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 2, 1, 0),
(155, 1, 6, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 27, 1, 0),
(156, 1, 6, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 28, 1, 0),
(157, 1, 6, NULL, '2026-11-08 15:22:08', '2026-11-08 15:22:08', 58, 1, 0),
(207, 4, 20, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 7, 1, 1),
(208, 4, 20, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 8, 1, 1),
(209, 4, 6, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 7, 1, 0),
(210, 4, 6, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 8, 1, 0),
(211, 4, 3, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 7, 1, 0),
(212, 4, 3, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 8, 1, 0),
(213, 4, 12, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 7, 1, 0),
(214, 4, 12, NULL, '2026-11-17 15:21:46', '2026-11-17 15:21:46', 8, 1, 0);

-- --------------------------------------------------------
-- Table structure for `classes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `classes`;
CREATE TABLE `classes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `numeric_level` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `coordinator_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_classes_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `classes` (`id`, `school_id`, `name`, `numeric_level`, `created_at`, `updated_at`, `coordinator_id`) VALUES
(1, 1, 'Nursery', 0, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(2, 1, 'LKG', 0, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(3, 1, 'UKG', 0, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(4, 1, 'Class 1', 1, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(5, 1, 'Class 2', 2, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(6, 1, 'Class 3', 3, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(7, 1, 'Class 4', 4, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(8, 1, 'Class 5', 5, '2026-11-04 16:55:14', '2026-11-05 05:16:42', NULL),
(9, 1, 'Class 6', 6, '2026-11-04 16:55:14', '2026-11-05 05:16:43', NULL),
(10, 1, 'Class 7', 7, '2026-11-04 16:55:14', '2026-11-05 05:16:43', NULL),
(11, 1, 'Class 8', 8, '2026-11-04 16:55:14', '2026-11-05 05:16:43', NULL),
(12, 1, 'Class 9', 9, '2026-11-04 16:55:14', '2026-11-05 05:16:43', NULL),
(13, 1, 'Class 10', 10, '2026-11-04 16:55:14', '2026-11-05 05:16:43', NULL),
(14, 1, 'Class 11 (Science)', 11, '2026-11-05 05:16:43', '2026-11-05 05:16:43', NULL),
(15, 1, 'Class 12 (Science)', 12, '2026-11-05 05:16:43', '2026-11-05 05:16:43', NULL),
(24, 1, 'Class 12 Commerce', 12, '2026-11-05 07:20:14', '2026-11-05 07:20:14', NULL);

-- --------------------------------------------------------
-- Table structure for `classroom_assessments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `classroom_assessments`;
CREATE TABLE `classroom_assessments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `academic_session_id` BIGINT NOT NULL DEFAULT 1,
  `title` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Quiz',
  `conducted_via` VARCHAR(255) NOT NULL DEFAULT 'Paper',
  `class_id` BIGINT UNSIGNED NOT NULL,
  `section_id` BIGINT NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `total_marks` DECIMAL(16,4) NOT NULL DEFAULT 30,
  `passing_marks` DECIMAL(16,4) NOT NULL DEFAULT 12,
  `frequency` VARCHAR(255) NOT NULL DEFAULT 'One-off',
  `scheduled_date` DATE NULL,
  `instructions` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Scheduled',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_classroom_assessments_subject_id` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_classroom_assessments_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `classroom_rooms`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `classroom_rooms`;
CREATE TABLE `classroom_rooms` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `building_id` BIGINT UNSIGNED NOT NULL,
  `room_number` VARCHAR(255) NOT NULL,
  `room_type` VARCHAR(255) NOT NULL DEFAULT 'Classroom',
  `capacity` BIGINT NOT NULL DEFAULT 45,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Available',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `name` VARCHAR(255) NULL,
  `floor` BIGINT NOT NULL DEFAULT 1,
  `exam_capacity` BIGINT NULL,
  `facilities_json` LONGTEXT NULL,
  `home_section_id` BIGINT NULL,
  `is_exam_hall` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_classroom_rooms_building_id` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_classroom_rooms_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `cocurricular_areas`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cocurricular_areas`;
CREATE TABLE `cocurricular_areas` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cocurricular_areas_school_id_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_cocurricular_areas_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cocurricular_areas` (`id`, `school_id`, `name`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Work Education (Cookery, Gardening)', 1, 1, '2026-12-02 05:30:17', '2026-12-02 05:30:17'),
(2, 1, 'Art Education (Drawing & Sketching)', 2, 1, '2026-12-02 05:30:17', '2026-12-02 05:30:17'),
(3, 1, 'Health & Physical Education (Sports)', 3, 1, '2026-12-02 05:30:17', '2026-12-02 05:30:17'),
(4, 1, 'Discipline & Moral Ethics', 4, 1, '2026-12-02 05:30:17', '2026-12-02 05:30:17');

-- --------------------------------------------------------
-- Table structure for `cocurricular_grades`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cocurricular_grades`;
CREATE TABLE `cocurricular_grades` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `exam_id` BIGINT NOT NULL,
  `student_id` BIGINT NOT NULL,
  `area_name` VARCHAR(255) NOT NULL,
  `grade` VARCHAR(255) NOT NULL DEFAULT 'A',
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `comms_transactions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `comms_transactions`;
CREATE TABLE `comms_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `wallet_id` BIGINT UNSIGNED NULL,
  `school_id` BIGINT UNSIGNED NULL,
  `transaction_title` VARCHAR(255) NOT NULL,
  `transaction_type` VARCHAR(255) NOT NULL DEFAULT 'Top-up',
  `amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `balance_after` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `payment_gateway` VARCHAR(255) NULL,
  `reference_id` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_comms_transactions_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comms_transactions_wallet_id` FOREIGN KEY (`wallet_id`) REFERENCES `comms_wallets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `comms_wallets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `comms_wallets`;
CREATE TABLE `comms_wallets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NULL,
  `balance` DECIMAL(16,4) NOT NULL DEFAULT 1497.45,
  `currency` VARCHAR(255) NOT NULL DEFAULT 'INR',
  `use_platform_whatsapp` TINYINT(1) NOT NULL DEFAULT 1,
  `use_platform_sms` TINYINT(1) NOT NULL DEFAULT 1,
  `low_balance_threshold` DECIMAL(16,4) NOT NULL DEFAULT 200,
  `auto_block` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_comms_wallets_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `complaints`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `complaints`;
CREATE TABLE `complaints` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `complaint_by` VARCHAR(255) NOT NULL,
  `complaint_type` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NULL,
  `date` DATE NOT NULL,
  `description` LONGTEXT NOT NULL,
  `action_taken` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `assigned_to` BIGINT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_complaints_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `compliance_calendar_events`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `compliance_calendar_events`;
CREATE TABLE `compliance_calendar_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `event_date` DATE NOT NULL,
  `event_type` VARCHAR(255) NOT NULL DEFAULT 'Statutory',
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `reference_id` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `compliance_documents`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `compliance_documents`;
CREATE TABLE `compliance_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `owner_type` VARCHAR(255) NOT NULL DEFAULT 'school',
  `owner_id` BIGINT NULL,
  `category` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `document_number` VARCHAR(255) NULL,
  `issue_date` DATE NULL,
  `expiry_date` DATE NULL,
  `file_path` VARCHAR(255) NULL,
  `file_name` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'valid',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `compliance_inspection_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `compliance_inspection_items`;
CREATE TABLE `compliance_inspection_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `checklist_type` VARCHAR(255) NOT NULL DEFAULT 'cbse_renewal',
  `item_key` VARCHAR(255) NOT NULL,
  `item_title` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `compliance_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `compliance_items`;
CREATE TABLE `compliance_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NOT NULL,
  `issuing_authority` VARCHAR(255) NULL,
  `issue_date` DATE NULL,
  `expiry_date` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Compliant',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_compliance_items_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `compliance_packs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `compliance_packs`;
CREATE TABLE `compliance_packs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pack_key` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `is_installed` TINYINT(1) NOT NULL DEFAULT 0,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `installed_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `compliance_packs_pack_key_unique` (`pack_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `compliance_validation_findings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `compliance_validation_findings`;
CREATE TABLE `compliance_validation_findings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `owner_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `owner_id` BIGINT NOT NULL,
  `severity` VARCHAR(255) NOT NULL DEFAULT 'error',
  `check_key` VARCHAR(255) NOT NULL,
  `check_name` VARCHAR(255) NOT NULL,
  `issue_description` LONGTEXT NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'open',
  `waive_reason` VARCHAR(255) NULL,
  `waived_until` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_categories`;
CREATE TABLE `course_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NULL,
  `sort` BIGINT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `course_categories` (`id`, `name`, `slug`, `sort`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Coding & Technology', 'coding-technology', 1, 1, '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(2, 'Exam Preparation', 'exam-preparation', 2, 1, '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(3, 'Languages', 'languages', 3, 1, '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(4, 'Staff Training', 'staff-training', 4, 1, '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(5, 'Clubs & Activities', 'clubs-activities', 5, 1, '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(6, 'Art & Craft', 'art-craft', 6, 1, '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(7, 'Robotics & Automation Suite', 'robotics-automation-suite', 7, 1, '2026-11-06 12:47:43', '2026-11-06 12:47:43'),
(8, 'Robotics & Automation Suite', 'robotics-automation-suite', 8, 1, '2026-11-06 12:49:24', '2026-11-06 12:49:24'),
(9, 'Robotics & Automation Suite', 'robotics-automation-suite', 9, 1, '2026-11-06 12:50:31', '2026-11-06 12:50:31'),
(10, 'Robotics & Automation Suite', 'robotics-automation-suite', 10, 1, '2026-11-06 12:54:29', '2026-11-06 12:54:29'),
(11, 'Robotics & Automation Suite', 'robotics-automation-suite', 11, 1, '2026-11-06 12:59:31', '2026-11-06 12:59:31'),
(12, 'Robotics & Automation Suite', 'robotics-automation-suite', 12, 1, '2026-11-06 13:13:15', '2026-11-06 13:13:15'),
(13, 'Robotics & Automation Suite', 'robotics-automation-suite', 13, 1, '2026-11-06 13:13:39', '2026-11-06 13:13:39'),
(14, 'Robotics & Automation Suite', 'robotics-automation-suite', 14, 1, '2026-11-06 13:14:58', '2026-11-06 13:14:58'),
(15, 'Robotics & Automation Suite', 'robotics-automation-suite', 15, 1, '2026-11-06 13:18:33', '2026-11-06 13:18:33'),
(16, 'Robotics & Automation Suite', 'robotics-automation-suite', 16, 1, '2026-11-08 12:58:32', '2026-11-08 12:58:32'),
(17, 'Robotics & Automation Suite', 'robotics-automation-suite', 17, 1, '2026-11-08 13:20:59', '2026-11-08 13:20:59'),
(18, 'Robotics & Automation Suite', 'robotics-automation-suite', 18, 1, '2026-11-08 13:51:05', '2026-11-08 13:51:05'),
(19, 'Robotics & Automation Suite', 'robotics-automation-suite', 19, 1, '2026-11-08 15:49:11', '2026-11-08 15:49:11'),
(20, 'Robotics & Automation Suite', 'robotics-automation-suite', 20, 1, '2026-11-09 16:13:46', '2026-11-09 16:13:46'),
(21, 'Robotics & Automation Suite', 'robotics-automation-suite', 21, 1, '2026-11-09 16:18:32', '2026-11-09 16:18:32'),
(22, 'Robotics & Automation Suite', 'robotics-automation-suite', 22, 1, '2026-11-09 16:25:55', '2026-11-09 16:25:55'),
(23, 'Robotics & Automation Suite', 'robotics-automation-suite', 23, 1, '2026-11-09 16:30:31', '2026-11-09 16:30:31'),
(24, 'Robotics & Automation Suite', 'robotics-automation-suite', 24, 1, '2026-11-09 16:39:03', '2026-11-09 16:39:03'),
(25, 'Robotics & Automation Suite', 'robotics-automation-suite', 25, 1, '2026-11-09 16:45:28', '2026-11-09 16:45:28');

-- --------------------------------------------------------
-- Table structure for `course_certificates`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_certificates`;
CREATE TABLE `course_certificates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `certificate_no` VARCHAR(255) NOT NULL,
  `course_id` BIGINT NOT NULL,
  `enrolment_id` BIGINT NULL,
  `user_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `user_id` BIGINT NOT NULL,
  `learner_name` VARCHAR(255) NOT NULL,
  `learner_subtitle` VARCHAR(255) NULL,
  `kind` VARCHAR(255) NOT NULL DEFAULT 'completion',
  `design` VARCHAR(255) NOT NULL DEFAULT 'classic',
  `score` DECIMAL(16,4) NULL,
  `cpd_hours` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'issued',
  `issued_at` DATE NULL,
  `revoked_reason` LONGTEXT NULL,
  `verification_token` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_certificates_certificate_no_unique` (`certificate_no`),
  UNIQUE KEY `course_certificates_verification_token_unique` (`verification_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_coupons`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_coupons`;
CREATE TABLE `course_coupons` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'percent',
  `value` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `course_ids` LONGTEXT NULL,
  `starts_at` DATE NULL,
  `ends_at` DATE NULL,
  `max_uses` BIGINT NOT NULL DEFAULT 100,
  `per_learner_limit` BIGINT NOT NULL DEFAULT 1,
  `times_used` BIGINT NOT NULL DEFAULT 0,
  `min_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `note` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_discussions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_discussions`;
CREATE TABLE `course_discussions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` BIGINT NOT NULL,
  `lesson_id` BIGINT NULL,
  `user_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `user_id` BIGINT NOT NULL,
  `author_name` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'question',
  `title` VARCHAR(255) NULL,
  `body` LONGTEXT NOT NULL,
  `parent_id` BIGINT NULL,
  `rating` BIGINT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `is_hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_enrolments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_enrolments`;
CREATE TABLE `course_enrolments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` BIGINT NOT NULL,
  `user_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `user_id` BIGINT NOT NULL,
  `student_id` BIGINT NULL,
  `staff_id` BIGINT NULL,
  `enrolled_how` VARCHAR(255) NOT NULL DEFAULT 'school',
  `status` VARCHAR(255) NOT NULL DEFAULT 'not_started',
  `progress_pct` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `completed_lessons_count` BIGINT NOT NULL DEFAULT 0,
  `total_lessons_count` BIGINT NOT NULL DEFAULT 0,
  `time_spent_seconds` BIGINT NOT NULL DEFAULT 0,
  `last_lesson_id` BIGINT NULL,
  `last_active_at` DATETIME NULL,
  `due_date` DATE NULL,
  `score` DECIMAL(16,4) NULL,
  `completed_at` DATETIME NULL,
  `paused_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_lesson_progress`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_lesson_progress`;
CREATE TABLE `course_lesson_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enrolment_id` BIGINT NOT NULL,
  `course_id` BIGINT NOT NULL,
  `lesson_id` BIGINT NOT NULL,
  `user_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `user_id` BIGINT NOT NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `completed_at` DATETIME NULL,
  `watch_pct` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `time_spent_seconds` BIGINT NOT NULL DEFAULT 0,
  `score` DECIMAL(16,4) NULL,
  `submitted_at` DATETIME NULL,
  `submission_text` LONGTEXT NULL,
  `submission_file` VARCHAR(255) NULL,
  `teacher_feedback` LONGTEXT NULL,
  `marked_by` BIGINT NULL,
  `marked_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_lessons`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_lessons`;
CREATE TABLE `course_lessons` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` BIGINT NOT NULL,
  `section_id` BIGINT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'article',
  `content` LONGTEXT NULL,
  `video_url` VARCHAR(255) NULL,
  `pdf_url` VARCHAR(255) NULL,
  `audio_url` VARCHAR(255) NULL,
  `embed_url` VARCHAR(255) NULL,
  `live_url` VARCHAR(255) NULL,
  `live_at` DATETIME NULL,
  `duration_minutes` BIGINT NOT NULL DEFAULT 5,
  `sort` BIGINT NOT NULL DEFAULT 0,
  `is_preview` TINYINT(1) NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `pass_score` BIGINT NOT NULL DEFAULT 5,
  `max_score` BIGINT NOT NULL DEFAULT 10,
  `assignment_prompt` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_orders`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_orders`;
CREATE TABLE `course_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(255) NOT NULL,
  `receipt_no` VARCHAR(255) NOT NULL,
  `course_id` BIGINT NOT NULL,
  `user_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `user_id` BIGINT NOT NULL,
  `buyer_name` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `coupon_id` BIGINT NULL,
  `coupon_code` VARCHAR(255) NULL,
  `discount_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `pay_mode` VARCHAR(255) NOT NULL DEFAULT 'cash',
  `payment_channel` VARCHAR(255) NOT NULL DEFAULT 'office',
  `reference_no` VARCHAR(255) NULL,
  `school_bank_account_id` BIGINT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'paid',
  `paid_on` DATE NULL,
  `refunded_on` DATE NULL,
  `refund_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `refund_reason` LONGTEXT NULL,
  `notes` LONGTEXT NULL,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_orders_order_no_unique` (`order_no`),
  UNIQUE KEY `course_orders_receipt_no_unique` (`receipt_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_quizzes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_quizzes`;
CREATE TABLE `course_quizzes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lesson_id` BIGINT NOT NULL,
  `question` LONGTEXT NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'single',
  `options` LONGTEXT NULL,
  `correct_answer` VARCHAR(255) NULL,
  `explanation` LONGTEXT NULL,
  `sort` BIGINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_sections`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_sections`;
CREATE TABLE `course_sections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` BIGINT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `sort` BIGINT NOT NULL DEFAULT 0,
  `drip_mode` VARCHAR(255) NOT NULL DEFAULT 'immediate',
  `drip_days` BIGINT NOT NULL DEFAULT 0,
  `drip_date` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `course_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `course_settings`;
CREATE TABLE `course_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(255) NOT NULL,
  `value` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `course_settings` (`id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'at_risk_days', '7', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(2, 'at_risk_pct', '50', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(3, 'allow_self_enroll', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(4, 'max_upload_mb', '50', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(5, 'sell_at_office', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(6, 'receipt_prefix', 'CRS-RCP-', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(7, 'refund_window_days', '14', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(8, 'record_in_accounts', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(9, 'notify_enrolled', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(10, 'notify_drip_open', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(11, 'notify_marked', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(12, 'notify_cert_issued', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(13, 'notify_inactive_week', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(14, 'allow_questions', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(15, 'allow_reviews', '1', '2026-11-06 17:58:07', '2026-11-06 17:58:07'),
(16, 'watch_pct', '92', '2026-11-06 12:47:43', '2026-11-06 12:47:43'),
(17, 'read_wpm', '220', '2026-11-06 12:47:43', '2026-11-06 12:47:43'),
(18, 'inactive_days', '8', '2026-11-06 12:47:43', '2026-11-06 12:47:43');

-- --------------------------------------------------------
-- Table structure for `courses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `subtitle` VARCHAR(255) NULL,
  `slug` VARCHAR(255) NULL,
  `category_id` BIGINT NULL,
  `category_name` VARCHAR(255) NULL,
  `level` VARCHAR(255) NOT NULL DEFAULT 'beginner',
  `language` VARCHAR(255) NOT NULL DEFAULT 'English',
  `description` LONGTEXT NULL,
  `what_you_will_learn` LONGTEXT NULL,
  `prerequisites` LONGTEXT NULL,
  `cover_image` VARCHAR(255) NULL,
  `promo_video_url` VARCHAR(255) NULL,
  `lead_instructor_id` BIGINT NULL,
  `lead_instructor_name` VARCHAR(255) NULL,
  `instructor_ids` LONGTEXT NULL,
  `pricing_type` VARCHAR(255) NOT NULL DEFAULT 'free',
  `price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `compare_at_price` DECIMAL(16,4) NULL,
  `access_days` BIGINT NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
  `audience_type` VARCHAR(255) NOT NULL DEFAULT 'all',
  `audience_classes` LONGTEXT NULL,
  `video_completion_pct` BIGINT NOT NULL DEFAULT 90,
  `target_pace_days` BIGINT NOT NULL DEFAULT 30,
  `lock_skip` TINYINT(1) NOT NULL DEFAULT 0,
  `linear_progression` TINYINT(1) NOT NULL DEFAULT 0,
  `completion_required_pct` BIGINT NOT NULL DEFAULT 100,
  `min_enrolled_days` BIGINT NOT NULL DEFAULT 0,
  `give_certificate` TINYINT(1) NOT NULL DEFAULT 1,
  `certificate_kind` VARCHAR(255) NOT NULL DEFAULT 'completion',
  `certificate_design` VARCHAR(255) NOT NULL DEFAULT 'classic',
  `distinction_score` DECIMAL(16,4) NOT NULL DEFAULT 85,
  `distinction_design` VARCHAR(255) NOT NULL DEFAULT 'classic',
  `hold_certificates` TINYINT(1) NOT NULL DEFAULT 0,
  `cpd_hours` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `published_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `department_heads`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `department_heads`;
CREATE TABLE `department_heads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `department` VARCHAR(255) NOT NULL,
  `head_staff_id` BIGINT NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `departments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_departments_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `departments` (`id`, `school_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Academics', 'Teaching faculty, subject coordinators and academic planning', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(2, 1, 'Administration', 'School administration, registry, HR and admissions desk', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(3, 1, 'Finance & Accounts', 'Tuition billing, ledger accounting, audits and payroll', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(4, 1, 'Facilities & Transport', 'Campus maintenance, bus fleet logistics and campus security', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(5, 1, 'Science & Computer Labs', 'Laboratory instructors and IT systems administration', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(6, 1, 'Robotics & AI Lab', 'Advanced computational thinking and automation laboratory unit.', '2026-11-05 07:18:34', '2026-11-05 07:18:34');

-- --------------------------------------------------------
-- Table structure for `designations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `designations`;
CREATE TABLE `designations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `designations_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_designations_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `designations` (`id`, `school_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Principal', 'Executive head of institution and academic governance', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(2, 1, 'Vice Principal', 'Senior administrative and curriculum supervisor', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(3, 1, 'Senior PGT Teacher', 'Post-graduate teacher for senior secondary grades', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(4, 1, 'TGT Teacher', 'Trained graduate teacher for middle & secondary school', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(5, 1, 'Chief Accountant', 'Senior accountant in-charge of institutional ledger', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(6, 1, 'Front Office Receptionist', 'Campus enquiry receptionist and gate pass officer', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(7, 1, 'AI Curriculum Specialist', 'Faculty leader for digital technology and STEM programs.', '2026-11-05 07:18:35', '2026-11-05 07:18:35');

-- --------------------------------------------------------
-- Table structure for `engagement_designs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `engagement_designs`;
CREATE TABLE `engagement_designs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NOT NULL DEFAULT 'birthday_card',
  `editor_type` VARCHAR(255) NOT NULL DEFAULT 'canvas',
  `width` BIGINT NOT NULL DEFAULT 1080,
  `height` BIGINT NOT NULL DEFAULT 1080,
  `background_color` VARCHAR(255) NOT NULL DEFAULT '#ffffff',
  `background_gradient` VARCHAR(255) NULL,
  `background_image` VARCHAR(255) NULL,
  `thumbnail_url` LONGTEXT NULL,
  `greeting_title` VARCHAR(255) NULL,
  `greeting_message` LONGTEXT NULL,
  `footer_text` VARCHAR(255) NULL,
  `content_json` LONGTEXT NULL,
  `is_template` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `engagement_dispatches`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `engagement_dispatches`;
CREATE TABLE `engagement_dispatches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Birthday',
  `recipient_type` VARCHAR(255) NOT NULL DEFAULT 'Student',
  `recipient_id` BIGINT NULL,
  `recipient_name` VARCHAR(255) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `design_id` BIGINT UNSIGNED NULL,
  `channels` VARCHAR(255) NOT NULL DEFAULT 'push',
  `dispatched_at` DATETIME NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Sent',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_engagement_dispatches_design_id` FOREIGN KEY (`design_id`) REFERENCES `engagement_designs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `engagement_festivals`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `engagement_festivals`;
CREATE TABLE `engagement_festivals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `festival_date` DATE NOT NULL,
  `region` VARCHAR(255) NOT NULL DEFAULT 'ALL',
  `design_id` BIGINT UNSIGNED NULL,
  `greeting_message` LONGTEXT NULL,
  `auto_send` TINYINT(1) NOT NULL DEFAULT 1,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Upcoming',
  `is_custom` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_engagement_festivals_design_id` FOREIGN KEY (`design_id`) REFERENCES `engagement_designs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `engagement_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `engagement_settings`;
CREATE TABLE `engagement_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `birthday_students_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `birthday_student_design_id` BIGINT UNSIGNED NULL,
  `birthday_staff_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `birthday_staff_design_id` BIGINT UNSIGNED NULL,
  `festivals_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `festival_design_id` BIGINT UNSIGNED NULL,
  `channels` VARCHAR(255) NOT NULL DEFAULT 'push,whatsapp,email,sms',
  `send_time` VARCHAR(255) NOT NULL DEFAULT '09:00',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_engagement_settings_festival_design_id` FOREIGN KEY (`festival_design_id`) REFERENCES `engagement_designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_engagement_settings_birthday_staff_design_id` FOREIGN KEY (`birthday_staff_design_id`) REFERENCES `engagement_designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_engagement_settings_birthday_student_design_id` FOREIGN KEY (`birthday_student_design_id`) REFERENCES `engagement_designs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `engagement_settings` (`id`, `birthday_students_enabled`, `birthday_student_design_id`, `birthday_staff_enabled`, `birthday_staff_design_id`, `festivals_enabled`, `festival_design_id`, `channels`, `send_time`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 1, NULL, 1, NULL, 'push,whatsapp,email,sms', '09:30', '2026-11-06 11:52:04', '2026-11-06 06:34:20');

-- --------------------------------------------------------
-- Table structure for `events`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `events`;
CREATE TABLE `events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `event_date` DATE NOT NULL,
  `location` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'upcoming',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `type` VARCHAR(255) NULL DEFAULT 'Event',
  `applies_to` VARCHAR(255) NULL DEFAULT 'All Staff & Students',
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `audience_type` VARCHAR(255) NULL DEFAULT 'All',
  `class_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_events_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `exam_marks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `exam_marks`;
CREATE TABLE `exam_marks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_schedule_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `marks_obtained` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `grade` VARCHAR(255) NULL,
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `is_absent` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_exam_marks_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exam_marks_exam_schedule_id` FOREIGN KEY (`exam_schedule_id`) REFERENCES `exam_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `exam_schedules`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `exam_schedules`;
CREATE TABLE `exam_schedules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `exam_date` DATE NOT NULL,
  `start_time` TIME NULL,
  `end_time` TIME NULL,
  `room_no` VARCHAR(255) NULL,
  `max_marks` DECIMAL(16,4) NOT NULL DEFAULT 100,
  `pass_marks` DECIMAL(16,4) NOT NULL DEFAULT 35,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_exam_schedules_subject_id` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exam_schedules_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exam_schedules_exam_id` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `exam_types`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `exam_types`;
CREATE TABLE `exam_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `abbreviation` VARCHAR(255) NULL,
  `weightage` VARCHAR(255) NULL DEFAULT '100%',
  `description` LONGTEXT NULL,
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_types_school_name_unique` (`school_id`, `name`)
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `exam_types` (`id`, `school_id`, `name`, `abbreviation`, `weightage`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Theory Examination', 'TH', '80%', 'Written board & term pen-and-paper assessment', 1, 1, '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(2, 1, 'Practical / Lab Experiment', 'PR', '20%', 'Laboratory hands-on practical session and experiment file', 2, 1, '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(3, 1, 'Oral / Viva Voce', 'OR', '10%', 'Interactive verbal communication assessment', 3, 1, '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(4, 1, 'Internal Assessment (Portfolio)', 'IA', '20%', 'Subject enrichment portfolios, notebook submission & assignments', 4, 1, '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(5, 1, 'Periodic Test', 'PT', '10%', 'Fortnightly and monthly syllabus unit tests', 5, 1, '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(6, 1, 'Project Work & Presentation', 'PW', '10%', 'Group and individual interdisciplinary project work', 6, 1, '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(7, 1, 'Listening & Speaking Skills', 'ASL', '10%', 'Assessment of Speaking and Listening in English', 8, 1, '2026-11-05 06:20:07', '2026-11-05 06:20:07');

-- --------------------------------------------------------
-- Table structure for `exams`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `exams`;
CREATE TABLE `exams` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Term Exam',
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `description` LONGTEXT NULL,
  `class_ids` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_exams_session_id` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exams_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `expense_heads`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `expense_heads`;
CREATE TABLE `expense_heads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_expense_heads_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `expense_heads` (`id`, `school_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Staff Salaries & Wages', 'Monthly payroll of teaching and support staff', '2026-11-05 03:14:00', '2026-11-05 03:14:00'),
(2, 1, 'Electricity & Utilities', 'Power, water supply, and municipal bills', '2026-11-05 03:14:00', '2026-11-05 03:14:00'),
(3, 1, 'Laboratory Equipment & Consumables', 'Physics, chemistry, and biology supplies', '2026-11-05 03:14:00', '2026-11-05 03:14:00'),
(4, 1, 'Electricity & Power Utilities', 'Monthly electricity board billing for academic blocks and AC plants', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(5, 1, 'Internet Leased Line & Cloud ERP', 'High speed 200Mbps optical fiber leased line and server infrastructure', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(6, 1, 'Campus Diesel Generator Fuel', 'Diesel procurement for 125 KVA silent backup generator unit', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(7, 1, 'Science Lab Consumables & Reagents', 'Glassware, chemical solutions, microscope slides and biology charts', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(8, 1, 'Building Repairs & Civil Maintenance', 'Plumbing, washroom renovation, classroom masonry and whitewashing', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(9, 1, 'Sports Equipment & Court Maintenance', 'Footballs, basketball court acrylic paint, cricket nets repair', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(10, 1, 'Online Course Refunds', 'Course refunds', '2026-11-06 12:49:22', '2026-11-06 12:49:22');

-- --------------------------------------------------------
-- Table structure for `expenses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NOT NULL DEFAULT 'General',
  `amount` DECIMAL(16,4) NOT NULL,
  `date` DATE NOT NULL,
  `invoice_no` VARCHAR(255) NULL,
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `name` VARCHAR(255) NULL,
  `expense_head_id` BIGINT NULL,
  `school_bank_account_id` BIGINT NULL,
  `invoice_number` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `attachment` VARCHAR(255) NULL,
  `source_type` VARCHAR(255) NULL,
  `source_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expenses_source_unique` (`source_type`, `source_id`),
  CONSTRAINT `fk_expenses_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `failed_jobs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` LONGTEXT NOT NULL,
  `queue` LONGTEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_amount_revisions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_amount_revisions`;
CREATE TABLE `fee_amount_revisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_master_id` BIGINT NOT NULL,
  `old_amount` DECIMAL(16,4) NOT NULL,
  `new_amount` DECIMAL(16,4) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `applied_count` BIGINT NOT NULL DEFAULT 0,
  `skipped_count` BIGINT NOT NULL DEFAULT 0,
  `user_id` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_amount_revisions_fee_master_id_index` (`fee_master_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_bank_deposits`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_bank_deposits`;
CREATE TABLE `fee_bank_deposits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bank_account_id` BIGINT NOT NULL,
  `cashier_shift_id` BIGINT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `deposit_date` DATE NOT NULL,
  `reference` VARCHAR(255) NULL,
  `note` VARCHAR(255) NULL,
  `deposited_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_bank_deposits_bank_account_id_index` (`bank_account_id`),
  KEY `fee_bank_deposits_cashier_shift_id_index` (`cashier_shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_carry_forwards`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_carry_forwards`;
CREATE TABLE `fee_carry_forwards` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_session_id` BIGINT NOT NULL,
  `to_session_id` BIGINT NOT NULL,
  `student_id` BIGINT NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `new_allocation_id` BIGINT NULL,
  `source_allocation_ids` LONGTEXT NULL,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_carry_forwards_from_session_id_index` (`from_session_id`),
  KEY `fee_carry_forwards_student_id_index` (`student_id`),
  KEY `fee_carry_forwards_to_session_id_index` (`to_session_id`),
  UNIQUE KEY `fee_carry_forwards_unique` (`from_session_id`, `to_session_id`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_challans`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_challans`;
CREATE TABLE `fee_challans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_id` BIGINT NOT NULL,
  `challan_no` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `due_date` DATE NOT NULL,
  `challan_type` VARCHAR(255) NOT NULL DEFAULT 'Tuition',
  `bank_name` VARCHAR(255) NOT NULL DEFAULT 'HDFC Bank',
  `account_no` VARCHAR(255) NOT NULL DEFAULT '50200088991122',
  `status` VARCHAR(255) NOT NULL DEFAULT 'Generated',
  `paid_date` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `fee_payment_id` BIGINT NULL,
  `items` LONGTEXT NULL,
  `post_error` LONGTEXT NULL,
  `bank_reference` VARCHAR(255) NULL,
  `generated_by` BIGINT NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `reconciled_at` DATETIME NULL,
  `reconciled_by` BIGINT NULL,
  `reconciled_note` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_challans_challan_no_unique` (`challan_no`),
  KEY `fee_challans_fee_payment_id_index` (`fee_payment_id`),
  CHECK (`status` in ('Generated', 'Paid', 'Expired', 'Cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_concession_requests`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_concession_requests`;
CREATE TABLE `fee_concession_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT NOT NULL,
  `fee_discount_id` BIGINT NOT NULL,
  `allocation_ids` LONGTEXT NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `reason` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `requested_by` BIGINT NULL,
  `decided_by` BIGINT NULL,
  `decided_at` DATETIME NULL,
  `decision_note` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_concession_requests_status_index` (`status`),
  KEY `fee_concession_requests_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_credit_entries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_credit_entries`;
CREATE TABLE `fee_credit_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT NOT NULL,
  `entry_type` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `allocation_id` BIGINT NULL,
  `fee_payment_id` BIGINT NULL,
  `refund_id` BIGINT NULL,
  `batch` VARCHAR(255) NULL,
  `note` VARCHAR(255) NULL,
  `user_id` BIGINT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_credit_entries_allocation_id_index` (`allocation_id`),
  KEY `fee_credit_entries_batch_index` (`batch`),
  KEY `fee_credit_entries_fee_payment_id_index` (`fee_payment_id`),
  KEY `fee_credit_entries_refund_id_index` (`refund_id`),
  KEY `fee_credit_entries_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_discounts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_discounts`;
CREATE TABLE `fee_discounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'fixed',
  `amount` DECIMAL(16,4) NOT NULL,
  `description` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `applies_to_head_ids` LONGTEXT NULL,
  `valid_from` DATE NULL,
  `valid_to` DATE NULL,
  `needs_approval` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_discounts_code_unique` (`code`),
  CHECK (`type` in ('percentage', 'fixed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_due_slips`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_due_slips`;
CREATE TABLE `fee_due_slips` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_id` BIGINT NOT NULL,
  `slip_code` VARCHAR(255) NOT NULL,
  `month` VARCHAR(255) NOT NULL,
  `basis` VARCHAR(255) NOT NULL DEFAULT 'Monthly Assessment',
  `previous_due` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `current_due` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `total_due` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `generated_on` DATE NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `pay_by` DATE NULL,
  `breakdown` LONGTEXT NULL,
  `generated_by` BIGINT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_due_slips_slip_code_unique` (`slip_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_fine_rules`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_fine_rules`;
CREATE TABLE `fee_fine_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `fine_type` VARCHAR(255) NOT NULL DEFAULT 'Daily',
  `grace_days` BIGINT NOT NULL DEFAULT 5,
  `amount` DECIMAL(16,4) NOT NULL DEFAULT 20,
  `description` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `fee_group_id` BIGINT NULL,
  `fee_head_id` BIGINT NULL,
  `max_amount` DECIMAL(16,4) NULL,
  PRIMARY KEY (`id`),
  KEY `fee_fine_rules_fee_group_id_index` (`fee_group_id`),
  KEY `fee_fine_rules_fee_head_id_index` (`fee_head_id`),
  CHECK (`fine_type` in ('Daily', 'Fixed', 'Percentage'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_fine_waivers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_fine_waivers`;
CREATE TABLE `fee_fine_waivers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `allocation_id` BIGINT UNSIGNED NOT NULL,
  `fee_payment_id` BIGINT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `note` LONGTEXT NULL,
  `approved_by` BIGINT NULL,
  `voided_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_fine_waivers_fee_payment_id_index` (`fee_payment_id`),
  CONSTRAINT `fk_fee_fine_waivers_allocation_id` FOREIGN KEY (`allocation_id`) REFERENCES `student_fee_allocations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_groups`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_groups`;
CREATE TABLE `fee_groups` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `session_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_groups_session_id_index` (`session_id`),
  CONSTRAINT `fk_fee_groups_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fee_groups` (`id`, `school_id`, `name`, `description`, `created_at`, `updated_at`, `session_id`) VALUES
(1, 1, 'Tution Fees', NULL, '2026-11-23 14:59:00', '2026-11-23 14:59:00', 5);

-- --------------------------------------------------------
-- Table structure for `fee_heads`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_heads`;
CREATE TABLE `fee_heads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_heads_school_id_name_unique` (`school_id`, `name`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fee_heads` (`id`, `school_id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Quarter 1 Tuition Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(2, 1, 'Quarter 2 Tuition Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(3, 1, 'Annual Development & IT Charges', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(4, 1, 'Computer Lab Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(5, 1, 'Sports & Athletic Fund', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(6, 1, 'Library & Resource Access', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(7, 1, 'Bus Route Transport Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(8, 1, 'Hostel Boarding & Mess Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(9, 1, 'CBSE Examination Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(10, 1, '1st Installment Fees', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(11, 1, '2nd Installment Fees', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(12, 1, '3rd Installment Fees', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(13, 1, '4th Installment Fees', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(14, 1, 'Admission Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(15, 1, 'Jan 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(16, 1, 'Feb 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(17, 1, 'Mar 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(18, 1, 'Apr 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(19, 1, 'May 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(20, 1, 'Jun 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(21, 1, 'Jul 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(22, 1, 'Aug 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(23, 1, 'Sep 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(24, 1, 'Oct 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(25, 1, 'Nov 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(26, 1, 'Dec 2026', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(27, 1, 'Transport Fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(28, 1, 'Van fee', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(29, 1, 'Senior Science Tuition', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08'),
(30, 1, 'Robotics & STEM Lab', NULL, NULL, 1, '2026-11-10 05:21:08', '2026-11-10 05:21:08');

-- --------------------------------------------------------
-- Table structure for `fee_import_results`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_import_results`;
CREATE TABLE `fee_import_results` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `import_id` BIGINT NOT NULL,
  `row_no` BIGINT NOT NULL,
  `student_id` BIGINT NOT NULL,
  `result_type` VARCHAR(255) NOT NULL,
  `result_id` BIGINT NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_import_results_import_id_index` (`import_id`),
  KEY `fee_import_results_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_imports`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_imports`;
CREATE TABLE `fee_imports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(255) NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `file_hash` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'checked',
  `session_id` BIGINT NULL,
  `due_date` DATE NULL,
  `row_count` BIGINT NOT NULL DEFAULT 0,
  `error_count` BIGINT NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `payload` LONGTEXT NOT NULL,
  `report` LONGTEXT NULL,
  `created_by` BIGINT NULL,
  `imported_by` BIGINT NULL,
  `imported_at` DATETIME NULL,
  `rolled_back_by` BIGINT NULL,
  `rolled_back_at` DATETIME NULL,
  `rollback_note` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_imports_file_hash_index` (`file_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_ledger_entries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_ledger_entries`;
CREATE TABLE `fee_ledger_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `allocation_id` BIGINT NOT NULL,
  `student_id` BIGINT NOT NULL,
  `entry_type` VARCHAR(255) NOT NULL,
  `fee_payment_id` BIGINT NULL,
  `reference` VARCHAR(255) NULL,
  `note` VARCHAR(255) NULL,
  `delta_final` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `delta_paid` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `delta_discount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `delta_fine_assessed` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `delta_fine_paid` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `delta_fine_waived` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `user_id` BIGINT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_ledger_entries_allocation_id_index` (`allocation_id`),
  KEY `fee_ledger_entries_fee_payment_id_index` (`fee_payment_id`),
  KEY `fee_ledger_entries_student_id_created_at_index` (`student_id`, `created_at`),
  KEY `fee_ledger_entries_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_masters`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_masters`;
CREATE TABLE `fee_masters` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `fee_type_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `due_date` DATE NULL,
  `fine_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `is_arrears` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_fee_masters_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fee_masters_fee_type_id` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fee_masters_session_id` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fee_masters_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fee_masters` (`id`, `school_id`, `session_id`, `fee_type_id`, `class_id`, `amount`, `due_date`, `fine_amount`, `created_at`, `updated_at`, `is_arrears`) VALUES
(1, 1, 5, 1, 4, 200, '2026-12-23', 0, '2026-11-23 14:59:00', '2026-11-23 14:59:00', 0);

-- --------------------------------------------------------
-- Table structure for `fee_payment_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_payment_items`;
CREATE TABLE `fee_payment_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_payment_id` BIGINT NOT NULL,
  `allocation_id` BIGINT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `fine` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_payment_splits`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_payment_splits`;
CREATE TABLE `fee_payment_splits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_payment_id` BIGINT UNSIGNED NOT NULL,
  `tender_mode` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `target_bank_account_id` BIGINT NULL,
  `reference_no` VARCHAR(100) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_fee_payment_splits_fee_payment_id` FOREIGN KEY (`fee_payment_id`) REFERENCES `fee_payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_payments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_payments`;
CREATE TABLE `fee_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `allocation_id` BIGINT UNSIGNED NULL,
  `invoice_no` VARCHAR(255) NOT NULL,
  `amount_paid` DECIMAL(16,4) NOT NULL,
  `payment_method` VARCHAR(255) NOT NULL DEFAULT 'Cash',
  `transaction_id` VARCHAR(255) NULL,
  `payment_date` DATE NOT NULL,
  `remarks` LONGTEXT NULL,
  `received_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `status` VARCHAR(20) NULL DEFAULT 'active',
  `manual_receipt_no` VARCHAR(100) NULL,
  `voided_at` DATETIME NULL,
  `voided_by` BIGINT NULL,
  `void_reason` VARCHAR(100) NULL,
  `void_note` LONGTEXT NULL,
  `cashier_shift_id` BIGINT NULL,
  `idempotency_key` VARCHAR(255) NULL,
  `print_count` BIGINT NOT NULL DEFAULT 0,
  `accounts_posted_at` DATETIME NULL,
  `accounts_legacy` TINYINT(1) NOT NULL DEFAULT 0,
  `advance_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_payments_idempotency_key_unique` (`idempotency_key`),
  UNIQUE KEY `fee_payments_invoice_no_unique` (`invoice_no`),
  UNIQUE KEY `fee_payments_manual_receipt_no_unique` (`manual_receipt_no`),
  CONSTRAINT `fk_fee_payments_allocation_id` FOREIGN KEY (`allocation_id`) REFERENCES `student_fee_allocations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fee_payments_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_receipt_deliveries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_receipt_deliveries`;
CREATE TABLE `fee_receipt_deliveries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_payment_id` BIGINT UNSIGNED NOT NULL,
  `recipient_phone` VARCHAR(20) NOT NULL,
  `channel` VARCHAR(20) NOT NULL,
  `status` VARCHAR(20) NOT NULL,
  `message_id` VARCHAR(100) NULL,
  `sent_at` DATETIME NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_fee_receipt_deliveries_fee_payment_id` FOREIGN KEY (`fee_payment_id`) REFERENCES `fee_payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_receipt_sequences`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_receipt_sequences`;
CREATE TABLE `fee_receipt_sequences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(255) NOT NULL,
  `last_number` BIGINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_receipt_sequences_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_refunds`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_refunds`;
CREATE TABLE `fee_refunds` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `amount` DECIMAL(16,4) NOT NULL,
  `mode` VARCHAR(255) NOT NULL,
  `reference` VARCHAR(255) NULL,
  `reason` LONGTEXT NOT NULL,
  `cashier_shift_id` BIGINT NULL,
  `requested_by` BIGINT NULL,
  `decided_by` BIGINT NULL,
  `decided_at` DATETIME NULL,
  `decision_note` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_refunds_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_reminders`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_reminders`;
CREATE TABLE `fee_reminders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT NOT NULL,
  `recipient_phone` VARCHAR(255) NOT NULL,
  `channel` VARCHAR(255) NOT NULL DEFAULT 'whatsapp',
  `status` VARCHAR(255) NOT NULL DEFAULT 'queued',
  `amount_due` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `message` LONGTEXT NOT NULL,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_reminders_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_review_marks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_review_marks`;
CREATE TABLE `fee_review_marks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind` VARCHAR(255) NOT NULL,
  `subject_id` BIGINT NOT NULL,
  `note` VARCHAR(255) NOT NULL,
  `user_id` BIGINT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_review_marks_unique` (`kind`, `subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_shift_adjustments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_shift_adjustments`;
CREATE TABLE `fee_shift_adjustments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_payment_id` BIGINT NOT NULL,
  `original_shift_id` BIGINT NOT NULL,
  `applied_shift_id` BIGINT NULL,
  `expected_cash` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_upi` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_card` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_bank` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_cheque` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expected_other` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_shift_adjustments_applied_shift_id_index` (`applied_shift_id`),
  KEY `fee_shift_adjustments_fee_payment_id_index` (`fee_payment_id`),
  KEY `fee_shift_adjustments_original_shift_id_index` (`original_shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `fee_types`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_types`;
CREATE TABLE `fee_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_group_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `fee_head_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_types_fee_head_id_index` (`fee_head_id`),
  UNIQUE KEY `fee_types_group_name_unique` (`fee_group_id`, `name`),
  CONSTRAINT `fk_fee_types_fee_group_id` FOREIGN KEY (`fee_group_id`) REFERENCES `fee_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fee_types` (`id`, `fee_group_id`, `name`, `code`, `created_at`, `updated_at`, `fee_head_id`) VALUES
(1, 1, 'Jul 2026', 'JUL202-1', '2026-11-23 14:59:00', '2026-11-23 14:59:00', 21);

-- --------------------------------------------------------
-- Table structure for `fee_writeoffs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fee_writeoffs`;
CREATE TABLE `fee_writeoffs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `reason_code` VARCHAR(255) NOT NULL,
  `note` LONGTEXT NULL,
  `amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `fine_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `allocation_ids` LONGTEXT NULL,
  `requested_by` BIGINT NULL,
  `decided_by` BIGINT NULL,
  `decided_at` DATETIME NULL,
  `decision_note` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `fee_writeoffs_student_id_index` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `feedback_triage_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `feedback_triage_items`;
CREATE TABLE `feedback_triage_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `survey_id` BIGINT UNSIGNED NULL,
  `response_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(255) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'New',
  `priority` VARCHAR(255) NOT NULL DEFAULT 'Normal',
  `assigned_to` BIGINT NULL,
  `tags` VARCHAR(255) NULL,
  `internal_notes` LONGTEXT NULL,
  `flagged_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `flagged_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_feedback_triage_items_response_id` FOREIGN KEY (`response_id`) REFERENCES `survey_responses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_feedback_triage_items_survey_id` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `gallery_albums`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `gallery_albums`;
CREATE TABLE `gallery_albums` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `cover_image` VARCHAR(255) NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_gallery_albums_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `gallery_photos`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `gallery_photos`;
CREATE TABLE `gallery_photos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `album_id` BIGINT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) NULL,
  `file_size` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_gallery_photos_album_id` FOREIGN KEY (`album_id`) REFERENCES `gallery_albums` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `gate_passes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `gate_passes`;
CREATE TABLE `gate_passes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `pass_number` VARCHAR(255) NOT NULL,
  `visitor_name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NULL,
  `purpose` VARCHAR(255) NOT NULL,
  `person_to_meet` VARCHAR(255) NULL,
  `in_time` DATETIME NOT NULL,
  `out_time` DATETIME NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'inside',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `student_id` BIGINT NULL,
  `reason_text` VARCHAR(255) NULL,
  `escort_name` VARCHAR(255) NULL,
  `escort_relation` VARCHAR(255) NULL,
  `escort_phone` VARCHAR(255) NULL,
  `escort_id_proof` VARCHAR(255) NULL,
  `gate_name` VARCHAR(255) NOT NULL DEFAULT 'Main Gate',
  `is_return_expected` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gate_passes_pass_number_unique` (`pass_number`),
  CONSTRAINT `fk_gate_passes_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `gateway_events`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `gateway_events`;
CREATE TABLE `gateway_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gateway` VARCHAR(255) NOT NULL,
  `event_id` VARCHAR(255) NOT NULL,
  `event` VARCHAR(255) NULL,
  `signature_valid` TINYINT(1) NOT NULL DEFAULT 0,
  `payload` LONGTEXT NOT NULL,
  `result` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gateway_events_gateway_event_id_unique` (`gateway`, `event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `grades`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `grades`;
CREATE TABLE `grades` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `min_percentage` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `max_percentage` DECIMAL(16,4) NOT NULL DEFAULT 100,
  `grade_point` DECIMAL(16,4) NOT NULL DEFAULT 10,
  `description` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `grades_school_name_unique` (`school_id`, `name`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `grades` (`id`, `school_id`, `name`, `min_percentage`, `max_percentage`, `grade_point`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'A1', 91, 100, 10, 'Outstanding Performance', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(2, 1, 'A2', 81, 90.99, 9, 'Excellent Achievement', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(3, 1, 'B1', 71, 80.99, 8, 'Very Good Competency', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(4, 1, 'B2', 61, 70.99, 7, 'Good Proficiency', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(5, 1, 'C1', 51, 60.99, 6, 'Above Average Mastery', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(6, 1, 'C2', 41, 50.99, 5, 'Average Passing Standard', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(7, 1, 'D', 33, 40.99, 4, 'Marginal Passing', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(8, 1, 'E', 21, 32.99, 0, 'Needs Remedial Coaching', '2026-11-05 06:10:37', '2026-11-05 06:10:37'),
(9, 1, 'F', 0, 20.99, 0, 'Substantial Improvement Required', '2026-11-05 06:10:38', '2026-11-05 06:10:38');

-- --------------------------------------------------------
-- Table structure for `guardians`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `guardians`;
CREATE TABLE `guardians` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `father_name` VARCHAR(255) NULL,
  `father_phone` VARCHAR(255) NULL,
  `mother_name` VARCHAR(255) NULL,
  `mother_phone` VARCHAR(255) NULL,
  `emergency_contact` VARCHAR(255) NULL,
  `address` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `parent_account_id` BIGINT NULL,
  `father_middle_name` VARCHAR(255) NULL,
  `father_occupation` VARCHAR(255) NULL,
  `father_qualification` VARCHAR(255) NULL,
  `father_aadhaar` VARCHAR(255) NULL,
  `father_photo` VARCHAR(255) NULL,
  `mother_middle_name` VARCHAR(255) NULL,
  `mother_occupation` VARCHAR(255) NULL,
  `mother_qualification` VARCHAR(255) NULL,
  `mother_aadhaar` VARCHAR(255) NULL,
  `mother_photo` VARCHAR(255) NULL,
  `parent_email` VARCHAR(255) NULL,
  `guardian_is` VARCHAR(255) NOT NULL DEFAULT 'father',
  `guardian_name` VARCHAR(255) NULL,
  `guardian_relation` VARCHAR(255) NULL,
  `guardian_phone` VARCHAR(255) NULL,
  `guardian_occupation` VARCHAR(255) NULL,
  `emergency_contact_name` VARCHAR(255) NULL,
  `emergency_contact_phone` VARCHAR(255) NULL,
  `guardian_address` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_guardians_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hostel_allocations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hostel_allocations`;
CREATE TABLE `hostel_allocations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hostel_room_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `allocated_at` DATETIME NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `room_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_hostel_allocations_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hostel_allocations_hostel_room_id` FOREIGN KEY (`hostel_room_id`) REFERENCES `hostel_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hostel_blocks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hostel_blocks`;
CREATE TABLE `hostel_blocks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Boys',
  `warden_name` VARCHAR(255) NULL,
  `warden_phone` VARCHAR(255) NULL,
  `address` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hostel_room_types`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hostel_room_types`;
CREATE TABLE `hostel_room_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `fare` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `hostel_room_types` (`id`, `name`, `fare`, `description`, `created_at`, `updated_at`) VALUES
(1, 'AC', 5000, 'Air conditioned room with personal wardrobe and study table.', '2026-11-06 09:38:02', '2026-11-06 09:38:02'),
(2, 'Non AC', 2000, 'Spacious natural ventilation room with ceiling fans.', '2026-11-06 09:38:02', '2026-11-06 09:38:02'),
(3, 'Dormitory', 1200, 'Shared dormitory with individual bunk beds and secure lockers.', '2026-11-06 09:38:02', '2026-11-06 09:38:02'),
(4, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 04:13:16', '2026-11-06 04:13:16'),
(5, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 04:14:07', '2026-11-06 04:14:07'),
(6, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 04:16:42', '2026-11-06 04:16:42'),
(7, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 04:23:28', '2026-11-06 04:23:28'),
(8, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 04:25:31', '2026-11-06 04:25:31'),
(9, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 04:49:12', '2026-11-06 04:49:12'),
(10, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 05:04:02', '2026-11-06 05:04:02'),
(11, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 05:16:45', '2026-11-06 05:16:45'),
(12, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 06:08:39', '2026-11-06 06:08:39'),
(13, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 06:36:57', '2026-11-06 06:36:57'),
(14, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 06:47:57', '2026-11-06 06:47:57'),
(15, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 07:10:29', '2026-11-06 07:10:29'),
(16, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 10:39:16', '2026-11-06 10:39:16'),
(17, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 11:11:35', '2026-11-06 11:11:35'),
(18, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 12:05:20', '2026-11-06 12:05:20'),
(19, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 12:09:49', '2026-11-06 12:09:49'),
(20, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 12:13:52', '2026-11-06 12:13:52'),
(21, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 12:52:54', '2026-11-06 12:52:54'),
(22, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 12:58:01', '2026-11-06 12:58:01'),
(23, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 13:11:47', '2026-11-06 13:11:47'),
(24, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-06 13:17:08', '2026-11-06 13:17:08'),
(25, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-08 12:56:46', '2026-11-08 12:56:46'),
(26, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-08 13:19:29', '2026-11-08 13:19:29'),
(27, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-08 13:49:36', '2026-11-08 13:49:36'),
(28, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-08 15:47:34', '2026-11-08 15:47:34'),
(29, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-09 16:15:59', '2026-11-09 16:15:59'),
(30, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-09 16:24:03', '2026-11-09 16:24:03'),
(31, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-09 16:28:54', '2026-11-09 16:28:54'),
(32, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-09 16:37:32', '2026-11-09 16:37:32'),
(33, 'Executive Suite', 8500, 'Private premium suite with balcony', '2026-11-09 16:43:49', '2026-11-09 16:43:49');

-- --------------------------------------------------------
-- Table structure for `hostel_rooms`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hostel_rooms`;
CREATE TABLE `hostel_rooms` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hostel_id` BIGINT UNSIGNED NOT NULL,
  `room_type_id` BIGINT UNSIGNED NOT NULL,
  `room_number` VARCHAR(255) NOT NULL,
  `capacity` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `block_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_hostel_rooms_room_type_id` FOREIGN KEY (`room_type_id`) REFERENCES `hostel_room_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hostel_rooms_hostel_id` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hostels`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hostels`;
CREATE TABLE `hostels` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Boys',
  `address` VARCHAR(255) NULL,
  `note` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hpc_activities`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hpc_activities`;
CREATE TABLE `hpc_activities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `framework_id` BIGINT UNSIGNED NULL,
  `school_class_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `activity_type` VARCHAR(255) NOT NULL DEFAULT 'Learning Activity',
  `domain` VARCHAR(255) NOT NULL,
  `interaction_type` VARCHAR(255) NOT NULL DEFAULT 'Individual',
  `duration_minutes` BIGINT NOT NULL DEFAULT 45,
  `term` VARCHAR(255) NOT NULL DEFAULT 'Term 1',
  `prompt` LONGTEXT NULL,
  `pedagogies_json` LONGTEXT NULL,
  `conducted_date` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_hpc_activities_school_class_id` FOREIGN KEY (`school_class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hpc_activities_framework_id` FOREIGN KEY (`framework_id`) REFERENCES `hpc_frameworks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hpc_activity_marks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hpc_activity_marks`;
CREATE TABLE `hpc_activity_marks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `activity_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `levels_json` LONGTEXT NULL,
  `observations` LONGTEXT NULL,
  `challenges` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hpc_activity_marks_activity_id_student_id_unique` (`activity_id`, `student_id`),
  CONSTRAINT `fk_hpc_activity_marks_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hpc_activity_marks_activity_id` FOREIGN KEY (`activity_id`) REFERENCES `hpc_activities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hpc_card_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hpc_card_settings`;
CREATE TABLE `hpc_card_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `emblem_path` VARCHAR(255) NULL,
  `edition_label` VARCHAR(255) NULL,
  `theme` VARCHAR(255) NOT NULL DEFAULT 'playful',
  `show_radar_chart` TINYINT(1) NOT NULL DEFAULT 1,
  `show_monthly_attendance` TINYINT(1) NOT NULL DEFAULT 1,
  `show_health_metrics` TINYINT(1) NOT NULL DEFAULT 1,
  `principal_name` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `hpc_card_settings` (`id`, `emblem_path`, `edition_label`, `theme`, `show_radar_chart`, `show_monthly_attendance`, `show_health_metrics`, `principal_name`, `created_at`, `updated_at`) VALUES
(1, NULL, 'PARAKH NEP-2020 Validated', 'playful', 1, 1, 1, NULL, '2026-11-05 11:43:18', '2026-11-05 11:43:18');

-- --------------------------------------------------------
-- Table structure for `hpc_cards`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hpc_cards`;
CREATE TABLE `hpc_cards` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `school_class_id` BIGINT UNSIGNED NOT NULL,
  `academic_session_id` BIGINT NULL,
  `framework_id` BIGINT UNSIGNED NULL,
  `stage` VARCHAR(255) NOT NULL DEFAULT 'Foundational',
  `term` VARCHAR(255) NOT NULL DEFAULT 'Full year',
  `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
  `submitted_at` DATETIME NULL,
  `reviewed_at` DATETIME NULL,
  `published_at` DATETIME NULL,
  `return_reason` LONGTEXT NULL,
  `general_info_json` LONGTEXT NULL,
  `attendance_json` LONGTEXT NULL,
  `self_assessment_json` LONGTEXT NULL,
  `peer_assessment_json` LONGTEXT NULL,
  `parent_feedback_json` LONGTEXT NULL,
  `teacher_summary_json` LONGTEXT NULL,
  `domain_scores_json` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_hpc_cards_framework_id` FOREIGN KEY (`framework_id`) REFERENCES `hpc_frameworks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_hpc_cards_school_class_id` FOREIGN KEY (`school_class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hpc_cards_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hpc_framework_classes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hpc_framework_classes`;
CREATE TABLE `hpc_framework_classes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `framework_id` BIGINT UNSIGNED NOT NULL,
  `school_class_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hpc_framework_classes_framework_id_school_class_id_unique` (`framework_id`, `school_class_id`),
  CONSTRAINT `fk_hpc_framework_classes_school_class_id` FOREIGN KEY (`school_class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hpc_framework_classes_framework_id` FOREIGN KEY (`framework_id`) REFERENCES `hpc_frameworks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `hpc_frameworks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `hpc_frameworks`;
CREATE TABLE `hpc_frameworks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NOT NULL,
  `stage` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `levels_json` LONGTEXT NULL,
  `domains_json` LONGTEXT NULL,
  `parts_json` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hpc_frameworks_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `id_card_templates`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `id_card_templates`;
CREATE TABLE `id_card_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `card_type` VARCHAR(255) NOT NULL DEFAULT 'Student',
  `layout` VARCHAR(255) NOT NULL DEFAULT 'Vertical',
  `bg_color` VARCHAR(255) NOT NULL DEFAULT '#1e3c72',
  `fields_json` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `width_mm` DECIMAL(16,4) NOT NULL DEFAULT 54,
  `height_mm` DECIMAL(16,4) NOT NULL DEFAULT 85.6,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_card_templates_title_unique` (`title`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `id_card_templates` (`id`, `title`, `card_type`, `layout`, `bg_color`, `fields_json`, `created_at`, `updated_at`, `width_mm`, `height_mm`, `is_default`) VALUES
(1, 'Classic Portrait ID Card (CR80)', 'Student', 'Vertical', '#1e40af', '["Photo","Student Name","Admission No","Roll No","Class & Section","Blood Group","Father Name","Phone","Barcode"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 54, 85.6, 0),
(2, 'Golden Crest (Canvas) ✨', 'Student', 'Vertical', '#d97706', '["Photo","Student Name","Admission No","Class & Section","DOB","Emergency Contact","QR Code"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 54, 85.6, 1),
(3, 'Professional Landscape ID Card', 'Student', 'Horizontal', '#0f172a', '["Photo","Student Name","Admission No","Class & Section","Roll No","Valid Upto","Barcode"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 85.6, 54, 0),
(4, 'Pastel Kids Primary Badge ✨', 'Student', 'Vertical', '#0284c7', '["Photo","Student Name","Class & Section","Parent Phone","Blood Group","QR Code"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 54, 85.6, 0),
(5, 'Smart RFID Campus Pass', 'Student', 'Vertical', '#059669', '["Photo","Student Name","RFID Chip UID","Library Code","Emergency Contact","Barcode"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 54, 85.6, 0),
(6, 'Corporate Blue Staff ID (V2)', 'Staff', 'Vertical', '#1e3a8a', '["Photo","Staff Name","Employee Code","Department","Designation","Phone","Blood Group","Barcode"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 54, 85.6, 1),
(7, 'Staff Navy Pro (Canvas) ✨', 'Staff', 'Horizontal', '#0f172a', '["Photo","Staff Name","Staff ID","Designation","Department","Emergency Phone","QR Code"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 85.6, 54, 0),
(8, 'Executive Faculty Badge', 'Staff', 'Vertical', '#881337', '["Photo","Staff Name","Designation","Joining Date","Blood Group","Authorized Signature"]', '2026-11-05 15:26:37', '2026-11-05 15:26:37', 54, 85.6, 0),
(9, 'Automated Test Theme Card 2026', 'Student', 'Vertical', '#4f46e5', '["Photo","Name","ID No","Role\\/Class","Blood Group","Barcode"]', '2026-11-05 15:35:16', '2026-11-05 15:35:16', 54, 85.6, 0),
(12, 'Gold Hologram Edition 2026', 'Student', 'Vertical', '#b45309', '["Photo","Name","ID No","Role\\/Class","Blood Group","Barcode"]', '2026-11-05 16:00:40', '2026-11-05 16:00:40', 54, 85.6, 0),
(14, 'Quantum Royal Blue Edition', 'Student', 'Vertical', '#1d4ed8', '["Photo","Name","ID No","Role\\/Class","Blood Group","Barcode"]', '2026-11-05 16:16:33', '2026-11-05 16:16:33', 54, 85.6, 0),
(50, 'Standard Student Smart RFID Card 2026-27', 'Student', 'Vertical', '#1e3c72', '["Photo","Student Name","Admission No","Class & Section","Blood Group","Emergency Contact","Barcode"]', '2026-11-15 14:38:16', '2026-11-15 14:38:16', 54, 85.6, 0);

-- --------------------------------------------------------
-- Table structure for `income_heads`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `income_heads`;
CREATE TABLE `income_heads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_income_heads_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `income_heads` (`id`, `school_id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Academic Fees & Tuition', 'Direct student quarterly collections', '2026-11-05 03:14:00', '2026-11-05 03:14:00'),
(2, 1, 'Transport Facility Charges', 'Bus and van commute fees', '2026-11-05 03:14:00', '2026-11-05 03:14:00'),
(3, 1, 'Bookstore & Uniform Sales', 'Counter sales of textbooks and kits', '2026-11-05 03:14:00', '2026-11-05 03:14:00'),
(4, 1, 'Canteen Monthly Rent', 'Commercial rent received from cafeteria concessionaire vendor', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(5, 1, 'Sports & Annual Day Sponsorship', 'Corporate sponsorships and banners for sports/annual celebrations', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(6, 1, 'Sale of Old Assets & Scraps', 'Auction of obsolete desktop monitors, scrap metal, old newsprint', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(7, 1, 'Admission Prospectus & Kit Fees', 'Sale of new admission application vouchers and prospectus kits', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(8, 1, 'CSR & Alumni Education Grants', 'Philanthropic support from alumni association and CSR programs', '2026-11-05 04:36:09', '2026-11-05 04:36:09'),
(9, 1, 'Online Course Income', 'Course sales', '2026-11-06 12:49:22', '2026-11-06 12:49:22'),
(10, 1, 'Student Fees', 'Fees collected through the Fees module', '2026-11-11 07:03:06', '2026-11-11 07:03:06');

-- --------------------------------------------------------
-- Table structure for `incomes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `incomes`;
CREATE TABLE `incomes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `income_head_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `invoice_no` VARCHAR(255) NULL,
  `date` DATE NOT NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `payment_method` VARCHAR(255) NOT NULL DEFAULT 'Cash',
  `note` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `school_bank_account_id` BIGINT NULL,
  `invoice_number` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `attachment` VARCHAR(255) NULL,
  `source_type` VARCHAR(255) NULL,
  `source_id` BIGINT NULL,
  `source_part` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `incomes_source_unique` (`source_type`, `source_id`, `source_part`),
  CONSTRAINT `fk_incomes_income_head_id` FOREIGN KEY (`income_head_id`) REFERENCES `income_heads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_incomes_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_categories`;
CREATE TABLE `inventory_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Consumable',
  `icon` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory_categories` (`id`, `name`, `description`, `created_at`, `updated_at`, `type`, `icon`, `is_active`) VALUES
(1, 'School Uniforms & Kits', 'Blazers, shirts, skirts, ties, sportswear', '2026-11-05 12:45:42', '2026-11-05 12:45:42', 'Consumable', NULL, 1),
(2, 'Stationery & Notebooks', 'Graph books, ruled notebooks, school diaries', '2026-11-05 12:45:42', '2026-11-05 12:45:42', 'Consumable', NULL, 1),
(3, 'Stationery', 'Pens, markers, chart papers, copier sheets', '2026-11-06 03:21:11', '2026-11-06 03:21:11', 'Consumable', 'fa-pencil-ruler', 1),
(4, 'Lab Supplies', 'Beakers, test tubes, chemicals, glass slides', '2026-11-06 03:21:11', '2026-11-06 03:21:11', 'Consumable', 'fa-flask', 1),
(5, 'Medical / First Aid', 'Bandages, antiseptics, cotton rolls, paracetamol', '2026-11-06 03:21:11', '2026-11-06 03:21:11', 'Consumable', 'fa-briefcase-medical', 1),
(6, 'Sports Equipment', 'Footballs, cricket kits, cones, shuttlecocks', '2026-11-06 03:21:11', '2026-11-06 03:21:11', 'Consumable', 'fa-futbol', 1),
(7, 'Uniforms', 'School trousers, house t-shirts, blazers, belts', '2026-11-06 03:21:11', '2026-11-06 03:21:11', 'Saleable', 'fa-shirt', 1),
(8, 'Books', 'CBSE/State board textbooks, workbooks, diaries', '2026-11-06 03:21:11', '2026-11-06 03:21:11', 'Saleable', 'fa-book', 1),
(9, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 03:32:00', '2026-11-06 03:32:00', 'Consumable', 'fa-microchip', 1),
(10, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 03:34:07', '2026-11-06 03:34:07', 'Consumable', 'fa-microchip', 1),
(11, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 03:54:47', '2026-11-06 03:54:47', 'Consumable', 'fa-microchip', 1),
(12, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 04:16:21', '2026-11-06 04:16:21', 'Consumable', 'fa-microchip', 1),
(13, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 04:25:11', '2026-11-06 04:25:11', 'Consumable', 'fa-microchip', 1),
(14, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 04:48:51', '2026-11-06 04:48:51', 'Consumable', 'fa-microchip', 1),
(15, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 05:03:42', '2026-11-06 05:03:42', 'Consumable', 'fa-microchip', 1),
(16, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 05:16:25', '2026-11-06 05:16:25', 'Consumable', 'fa-microchip', 1),
(17, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 06:08:16', '2026-11-06 06:08:16', 'Consumable', 'fa-microchip', 1),
(18, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 06:36:36', '2026-11-06 06:36:36', 'Consumable', 'fa-microchip', 1),
(19, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 06:47:34', '2026-11-06 06:47:34', 'Consumable', 'fa-microchip', 1),
(20, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 07:10:07', '2026-11-06 07:10:07', 'Consumable', 'fa-microchip', 1),
(21, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 10:38:57', '2026-11-06 10:38:57', 'Consumable', 'fa-microchip', 1),
(22, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 11:11:14', '2026-11-06 11:11:14', 'Consumable', 'fa-microchip', 1),
(23, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 12:04:56', '2026-11-06 12:04:56', 'Consumable', 'fa-microchip', 1),
(24, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 12:09:27', '2026-11-06 12:09:27', 'Consumable', 'fa-microchip', 1),
(25, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 12:13:31', '2026-11-06 12:13:31', 'Consumable', 'fa-microchip', 1),
(26, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 12:52:33', '2026-11-06 12:52:33', 'Consumable', 'fa-microchip', 1),
(27, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 12:57:40', '2026-11-06 12:57:40', 'Consumable', 'fa-microchip', 1),
(28, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 13:11:26', '2026-11-06 13:11:26', 'Consumable', 'fa-microchip', 1),
(29, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-06 13:16:48', '2026-11-06 13:16:48', 'Consumable', 'fa-microchip', 1),
(30, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-08 12:56:21', '2026-11-08 12:56:21', 'Consumable', 'fa-microchip', 1),
(31, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-08 13:19:07', '2026-11-08 13:19:07', 'Consumable', 'fa-microchip', 1),
(32, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-08 13:49:14', '2026-11-08 13:49:14', 'Consumable', 'fa-microchip', 1),
(33, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-08 15:47:13', '2026-11-08 15:47:13', 'Consumable', 'fa-microchip', 1),
(34, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-09 16:15:20', '2026-11-09 16:15:20', 'Consumable', 'fa-microchip', 1),
(35, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-09 16:23:36', '2026-11-09 16:23:36', 'Consumable', 'fa-microchip', 1),
(36, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-09 16:28:32', '2026-11-09 16:28:32', 'Consumable', 'fa-microchip', 1),
(37, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-09 16:37:10', '2026-11-09 16:37:10', 'Consumable', 'fa-microchip', 1),
(38, 'Robotics & Microcontrollers', 'Arduino, sensors, servo motors, breadboards', '2026-11-09 16:43:28', '2026-11-09 16:43:28', 'Consumable', 'fa-microchip', 1);

-- --------------------------------------------------------
-- Table structure for `inventory_goods_receipt_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_goods_receipt_items`;
CREATE TABLE `inventory_goods_receipt_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_goods_receipt_id` BIGINT UNSIGNED NOT NULL,
  `inventory_item_id` BIGINT UNSIGNED NULL,
  `item_name` VARCHAR(255) NULL,
  `received_quantity` BIGINT NOT NULL DEFAULT 0,
  `rejected_quantity` BIGINT NOT NULL DEFAULT 0,
  `rejection_reason` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inventory_goods_receipt_items_inventory_item_id` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inventory_goods_receipt_items_inventory_goods_recei_1` FOREIGN KEY (`inventory_goods_receipt_id`) REFERENCES `inventory_goods_receipts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_goods_receipts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_goods_receipts`;
CREATE TABLE `inventory_goods_receipts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grn_no` VARCHAR(255) NOT NULL,
  `inventory_purchase_order_id` BIGINT UNSIGNED NULL,
  `inventory_supplier_id` BIGINT UNSIGNED NOT NULL,
  `received_date` DATE NOT NULL,
  `received_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_goods_receipts_grn_no_unique` (`grn_no`),
  CONSTRAINT `fk_inventory_goods_receipts_inventory_supplier_id` FOREIGN KEY (`inventory_supplier_id`) REFERENCES `inventory_suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inventory_goods_receipts_inventory_purchase_order_id` FOREIGN KEY (`inventory_purchase_order_id`) REFERENCES `inventory_purchase_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_issued_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_issued_items`;
CREATE TABLE `inventory_issued_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_item_id` BIGINT UNSIGNED NOT NULL,
  `issued_to_type` VARCHAR(255) NOT NULL,
  `issued_to_id` BIGINT NULL,
  `issued_to_name` VARCHAR(255) NOT NULL,
  `quantity` BIGINT NOT NULL DEFAULT 1,
  `issue_date` DATE NOT NULL,
  `return_date` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Issued',
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inventory_issued_items_inventory_item_id` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_items`;
CREATE TABLE `inventory_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `category_id` BIGINT NULL,
  `unit` VARCHAR(255) NOT NULL DEFAULT 'pcs',
  `unit_price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `stock_quantity` BIGINT NOT NULL DEFAULT 0,
  `reorder_level` BIGINT NOT NULL DEFAULT 5,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `sku` VARCHAR(255) NULL,
  `barcode` VARCHAR(255) NULL,
  `item_type` VARCHAR(255) NOT NULL DEFAULT 'Consumable',
  `location` VARCHAR(255) NULL,
  `minimum_stock_level` BIGINT NOT NULL DEFAULT 5,
  `selling_price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `expiry_date` DATE NULL,
  `description` LONGTEXT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_purchase_order_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_purchase_order_items`;
CREATE TABLE `inventory_purchase_order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_purchase_order_id` BIGINT UNSIGNED NOT NULL,
  `inventory_item_id` BIGINT UNSIGNED NULL,
  `item_name` VARCHAR(255) NOT NULL,
  `ordered_quantity` BIGINT NOT NULL DEFAULT 1,
  `received_quantity` BIGINT NOT NULL DEFAULT 0,
  `unit_cost` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `gst_percent` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `line_total` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inventory_purchase_order_items_inventory_item_id` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inventory_purchase_order_items_inventory_purchase_o_1` FOREIGN KEY (`inventory_purchase_order_id`) REFERENCES `inventory_purchase_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_purchase_orders`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_purchase_orders`;
CREATE TABLE `inventory_purchase_orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `po_no` VARCHAR(255) NOT NULL,
  `inventory_supplier_id` BIGINT UNSIGNED NOT NULL,
  `order_date` DATE NOT NULL,
  `expected_delivery_date` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Draft',
  `terms` LONGTEXT NULL,
  `notes` LONGTEXT NULL,
  `subtotal` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `tax_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `approved_by` VARCHAR(255) NULL,
  `approved_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_purchase_orders_po_no_unique` (`po_no`),
  CONSTRAINT `fk_inventory_purchase_orders_inventory_supplier_id` FOREIGN KEY (`inventory_supplier_id`) REFERENCES `inventory_suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_sale_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_sale_items`;
CREATE TABLE `inventory_sale_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_sale_id` BIGINT UNSIGNED NOT NULL,
  `inventory_item_id` BIGINT UNSIGNED NULL,
  `item_name` VARCHAR(255) NOT NULL,
  `quantity` BIGINT NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `discount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `tax_percent` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `line_total` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inventory_sale_items_inventory_item_id` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inventory_sale_items_inventory_sale_id` FOREIGN KEY (`inventory_sale_id`) REFERENCES `inventory_sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_sales`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_sales`;
CREATE TABLE `inventory_sales` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no` VARCHAR(255) NOT NULL,
  `customer_name` VARCHAR(255) NOT NULL,
  `customer_type` VARCHAR(255) NOT NULL DEFAULT 'Student',
  `sale_date` DATE NOT NULL,
  `total_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `payment_method` VARCHAR(255) NOT NULL DEFAULT 'Cash',
  `status` VARCHAR(255) NOT NULL DEFAULT 'Completed',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `billing_mode` VARCHAR(255) NOT NULL DEFAULT 'school',
  `vendor_id` BIGINT NULL,
  `buyer_type` VARCHAR(255) NOT NULL DEFAULT 'Student',
  `buyer_id` BIGINT NULL,
  `buyer_name` VARCHAR(255) NULL,
  `subtotal` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `discount_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `tax_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `net_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `payment_mode` VARCHAR(255) NOT NULL DEFAULT 'CASH',
  `payment_reference` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_sales_invoice_no_unique` (`invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_stock_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_stock_logs`;
CREATE TABLE `inventory_stock_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_item_id` BIGINT UNSIGNED NOT NULL,
  `inventory_supplier_id` BIGINT UNSIGNED NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'purchase',
  `quantity` DECIMAL(16,4) NOT NULL,
  `unit_cost` DECIMAL(16,4) NULL,
  `total_cost` DECIMAL(16,4) NULL,
  `date` DATE NOT NULL,
  `performed_by` VARCHAR(255) NOT NULL DEFAULT 'Admin',
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inventory_stock_logs_inventory_supplier_id` FOREIGN KEY (`inventory_supplier_id`) REFERENCES `inventory_suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inventory_stock_logs_inventory_item_id` FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_supplier_payments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_supplier_payments`;
CREATE TABLE `inventory_supplier_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_supplier_id` BIGINT UNSIGNED NOT NULL,
  `inventory_purchase_order_id` BIGINT UNSIGNED NULL,
  `amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `payment_date` DATE NOT NULL,
  `payment_mode` VARCHAR(255) NOT NULL DEFAULT 'Cash',
  `reference_number` VARCHAR(255) NULL,
  `notes` LONGTEXT NULL,
  `created_by` VARCHAR(255) NOT NULL DEFAULT 'school admin',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inventory_supplier_payments_inventory_purchase_order_id` FOREIGN KEY (`inventory_purchase_order_id`) REFERENCES `inventory_purchase_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inventory_supplier_payments_inventory_supplier_id` FOREIGN KEY (`inventory_supplier_id`) REFERENCES `inventory_suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `inventory_suppliers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_suppliers`;
CREATE TABLE `inventory_suppliers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `address` VARCHAR(255) NULL,
  `contact_person` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `supplier_type` VARCHAR(255) NOT NULL DEFAULT 'General',
  `gstin` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `kb_articles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `kb_articles`;
CREATE TABLE `kb_articles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` BIGINT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NULL,
  `content` LONGTEXT NOT NULL,
  `views_count` BIGINT NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `excerpt` LONGTEXT NULL,
  `attachments` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Published',
  `visibility` VARCHAR(255) NOT NULL DEFAULT 'Public',
  `tags` VARCHAR(255) NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `helpful_count` BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `kb_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `kb_categories`;
CREATE TABLE `kb_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `icon` VARCHAR(255) NOT NULL DEFAULT 'fa-folder',
  `order_index` BIGINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `parent_id` BIGINT NULL,
  `description` LONGTEXT NULL,
  `visibility` VARCHAR(255) NOT NULL DEFAULT 'Public',
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kb_categories` (`id`, `name`, `icon`, `order_index`, `created_at`, `updated_at`, `parent_id`, `description`, `visibility`, `sort_order`, `is_active`) VALUES
(1, 'Getting Started', 'fa-compass', 0, '2026-11-06 10:01:24', '2026-11-06 10:01:24', NULL, 'Platform overview, user accounts, and first-time navigation setup guide.', 'Public', 1, 1),
(2, 'Academics & Timetable', 'fa-graduation-cap', 0, '2026-11-06 10:01:24', '2026-11-06 10:01:24', NULL, 'Classes, sections, subjects, periods, and weekly timetable rules.', 'Public', 2, 1),
(3, 'Admissions & Fee Payments', 'fa-credit-card', 0, '2026-11-06 10:01:24', '2026-11-06 10:01:24', NULL, 'Student admission forms, fee structures, offline challans, and online payments.', 'Public', 3, 1),
(4, 'Student Attendance & Leave', 'fa-calendar-check', 0, '2026-11-06 10:01:24', '2026-11-06 10:01:24', NULL, 'Daily student attendance, QR scans, biometric sync, and parent leave requests.', 'Public', 4, 1),
(5, 'Examinations & Report Cards', 'fa-file-alt', 0, '2026-11-06 10:01:24', '2026-11-06 10:01:24', NULL, 'Offline exam setup, marks entry, grading systems, and report card generation.', 'Public', 5, 1),
(6, 'Hostel & Transport Fleet', 'fa-bus', 0, '2026-11-06 10:01:24', '2026-11-06 10:01:24', NULL, 'Fleet tracking, routes, stops, boarding registers, and dorm room allocations.', 'Public', 6, 1),
(7, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:43:53', '2026-11-06 04:43:53', NULL, 'Category created during automated test validation', 'public', 10, 1),
(8, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:44:16', '2026-11-06 04:44:16', NULL, 'Category created during automated test validation', 'public', 10, 1),
(9, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:44:57', '2026-11-06 04:44:57', NULL, 'Category created during automated test validation', 'public', 10, 1),
(10, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:45:43', '2026-11-06 04:45:43', NULL, 'Category created during automated test validation', 'public', 10, 1),
(11, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:46:52', '2026-11-06 04:46:52', NULL, 'Category created during automated test validation', 'public', 10, 1),
(12, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:49:17', '2026-11-06 04:49:17', NULL, 'Category created during automated test validation', 'public', 10, 1),
(13, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 04:59:56', '2026-11-06 04:59:56', NULL, 'Category created during automated test validation', 'public', 10, 1),
(14, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 05:00:12', '2026-11-06 05:00:12', NULL, 'Category created during automated test validation', 'public', 10, 1),
(15, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 05:04:07', '2026-11-06 05:04:07', NULL, 'Category created during automated test validation', 'public', 10, 1),
(16, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 05:14:40', '2026-11-06 05:14:40', NULL, 'Category created during automated test validation', 'public', 10, 1),
(17, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 05:16:50', '2026-11-06 05:16:50', NULL, 'Category created during automated test validation', 'public', 10, 1),
(18, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 06:08:45', '2026-11-06 06:08:45', NULL, 'Category created during automated test validation', 'public', 10, 1),
(19, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 06:37:03', '2026-11-06 06:37:03', NULL, 'Category created during automated test validation', 'public', 10, 1),
(20, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 06:48:04', '2026-11-06 06:48:04', NULL, 'Category created during automated test validation', 'public', 10, 1),
(21, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 07:10:36', '2026-11-06 07:10:36', NULL, 'Category created during automated test validation', 'public', 10, 1),
(22, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 10:39:22', '2026-11-06 10:39:22', NULL, 'Category created during automated test validation', 'public', 10, 1),
(23, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 11:11:41', '2026-11-06 11:11:41', NULL, 'Category created during automated test validation', 'public', 10, 1),
(24, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 12:05:30', '2026-11-06 12:05:30', NULL, 'Category created during automated test validation', 'public', 10, 1),
(25, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 12:09:55', '2026-11-06 12:09:55', NULL, 'Category created during automated test validation', 'public', 10, 1),
(26, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 12:13:58', '2026-11-06 12:13:58', NULL, 'Category created during automated test validation', 'public', 10, 1),
(27, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 12:53:00', '2026-11-06 12:53:00', NULL, 'Category created during automated test validation', 'public', 10, 1),
(28, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 12:58:08', '2026-11-06 12:58:08', NULL, 'Category created during automated test validation', 'public', 10, 1),
(29, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 13:11:53', '2026-11-06 13:11:53', NULL, 'Category created during automated test validation', 'public', 10, 1),
(30, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-06 13:17:14', '2026-11-06 13:17:14', NULL, 'Category created during automated test validation', 'public', 10, 1),
(31, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-08 12:56:54', '2026-11-08 12:56:54', NULL, 'Category created during automated test validation', 'public', 10, 1),
(32, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-08 13:19:35', '2026-11-08 13:19:35', NULL, 'Category created during automated test validation', 'public', 10, 1),
(33, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-08 13:49:43', '2026-11-08 13:49:43', NULL, 'Category created during automated test validation', 'public', 10, 1),
(34, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-08 15:47:41', '2026-11-08 15:47:41', NULL, 'Category created during automated test validation', 'public', 10, 1),
(35, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-09 16:16:39', '2026-11-09 16:16:39', NULL, 'Category created during automated test validation', 'public', 10, 1),
(36, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-09 16:24:12', '2026-11-09 16:24:12', NULL, 'Category created during automated test validation', 'public', 10, 1),
(37, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-09 16:29:02', '2026-11-09 16:29:02', NULL, 'Category created during automated test validation', 'public', 10, 1),
(38, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-09 16:37:39', '2026-11-09 16:37:39', NULL, 'Category created during automated test validation', 'public', 10, 1),
(39, 'Automated Test Category', 'fas fa-graduation-cap', 0, '2026-11-09 16:43:57', '2026-11-09 16:43:57', NULL, 'Category created during automated test validation', 'public', 10, 1);

-- --------------------------------------------------------
-- Table structure for `lab_batch_students`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_batch_students`;
CREATE TABLE `lab_batch_students` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lab_id` BIGINT NOT NULL,
  `section_id` BIGINT NOT NULL,
  `student_id` BIGINT NOT NULL,
  `lab_batch_id` BIGINT NULL,
  `station_no` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_batches`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_batches`;
CREATE TABLE `lab_batches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lab_id` BIGINT NOT NULL,
  `section_id` BIGINT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `academic_session_id` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_incidents`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_incidents`;
CREATE TABLE `lab_incidents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `incident_no` VARCHAR(255) NOT NULL,
  `lab_id` BIGINT NOT NULL,
  `occurred_at` DATETIME NOT NULL,
  `severity` VARCHAR(255) NOT NULL DEFAULT 'minor',
  `type` VARCHAR(255) NOT NULL DEFAULT 'other',
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `people_involved` LONGTEXT NULL,
  `action_taken` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'open',
  `closed_at` DATETIME NULL,
  `closed_by` BIGINT NULL,
  `closing_note` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lab_incidents_incident_no_unique` (`incident_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_issues`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_issues`;
CREATE TABLE `lab_issues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slip_no` VARCHAR(255) NOT NULL,
  `lab_id` BIGINT NOT NULL,
  `lab_item_id` BIGINT NOT NULL,
  `to_type` VARCHAR(255) NOT NULL DEFAULT 'student',
  `student_id` BIGINT NULL,
  `staff_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `lab_batch_id` BIGINT NULL,
  `lab_session_id` BIGINT NULL,
  `qty_issued` BIGINT NOT NULL DEFAULT 1,
  `qty_returned` BIGINT NOT NULL DEFAULT 0,
  `qty_consumed` BIGINT NOT NULL DEFAULT 0,
  `qty_damaged` BIGINT NOT NULL DEFAULT 0,
  `qty_lost` BIGINT NOT NULL DEFAULT 0,
  `issued_at` DATE NOT NULL,
  `due_back_on` DATE NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'out',
  `settled_at` DATETIME NULL,
  `notes` LONGTEXT NULL,
  `raise_repair` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_items`;
CREATE TABLE `lab_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lab_id` BIGINT NOT NULL,
  `asset_id` BIGINT NULL,
  `inventory_item_id` BIGINT NULL,
  `name` VARCHAR(255) NOT NULL,
  `item_type` VARCHAR(255) NOT NULL DEFAULT 'equipment',
  `station_no` VARCHAR(255) NULL,
  `condition` VARCHAR(255) NOT NULL DEFAULT 'Good',
  `status` VARCHAR(255) NOT NULL DEFAULT 'In Use',
  `qty` BIGINT NOT NULL DEFAULT 1,
  `stock_in_store` BIGINT NOT NULL DEFAULT 0,
  `out_now_qty` BIGINT NOT NULL DEFAULT 0,
  `unit` VARCHAR(255) NOT NULL DEFAULT 'pcs',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_profiles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_profiles`;
CREATE TABLE `lab_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `lab_kind` VARCHAR(255) NOT NULL DEFAULT 'science',
  `incharge_staff_id` BIGINT NULL,
  `assistant_staff_id` BIGINT NULL,
  `subject_ids` LONGTEXT NULL,
  `stations_count` BIGINT NOT NULL DEFAULT 20,
  `seats_count` BIGINT NOT NULL DEFAULT 30,
  `floor` VARCHAR(255) NOT NULL DEFAULT 'Floor 1',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `notes` LONGTEXT NULL,
  `safety_rules` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_records`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_records`;
CREATE TABLE `lab_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `lab_type` VARCHAR(255) NOT NULL DEFAULT 'Computer',
  `incharge_name` VARCHAR(255) NULL,
  `capacity` BIGINT NOT NULL DEFAULT 30,
  `equipment_count` BIGINT NOT NULL DEFAULT 25,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Operational',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lab_sessions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lab_sessions`;
CREATE TABLE `lab_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lab_id` BIGINT NOT NULL,
  `session_date` DATE NOT NULL,
  `start_time` VARCHAR(255) NULL,
  `end_time` VARCHAR(255) NULL,
  `section_id` BIGINT NULL,
  `lab_batch_id` BIGINT NULL,
  `subject_id` BIGINT NULL,
  `staff_id` BIGINT NULL,
  `experiment` VARCHAR(255) NOT NULL,
  `present_count` BIGINT NOT NULL DEFAULT 0,
  `notes` LONGTEXT NULL,
  `class_name` VARCHAR(255) NULL,
  `subject_name` VARCHAR(255) NULL,
  `topic` VARCHAR(255) NULL,
  `batch_name` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lead_followups`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lead_followups`;
CREATE TABLE `lead_followups` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lead_id` BIGINT NOT NULL,
  `user_id` BIGINT NULL,
  `follow_up_date` DATE NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Phone Call',
  `response_notes` LONGTEXT NOT NULL,
  `next_follow_up_date` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lead_sources`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lead_sources`;
CREATE TABLE `lead_sources` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_sources_school_name_unique` (`school_id`, `name`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `lead_sources` (`id`, `school_id`, `name`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Walk In', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(2, 1, 'Website Form', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(3, 1, 'Phone Call', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(4, 1, 'Social Media (Meta/Instagram)', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(5, 1, 'Parent Referral', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(6, 1, 'Newspaper & Print Ad', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(7, 1, 'Education Fair / Expo', 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(8, 1, 'YouTube Campus Tour Video', 1, '2026-11-05 06:01:00', '2026-11-05 06:01:00');

-- --------------------------------------------------------
-- Table structure for `lead_stages`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lead_stages`;
CREATE TABLE `lead_stages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `color` VARCHAR(255) NOT NULL DEFAULT '#6366f1',
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_stages_school_name_unique` (`school_id`, `name`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `lead_stages` (`id`, `school_id`, `name`, `color`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'New Enquiry', '#64748b', 1, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(2, 1, 'Contacted / Qualified', '#0ea5e9', 2, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(3, 1, 'Application Received', '#6366f1', 3, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(4, 1, 'Document Verification', '#8b5cf6', 4, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(5, 1, 'Entrance Test', '#f59e0b', 5, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(6, 1, 'Counselling / Interview', '#ec4899', 6, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(7, 1, 'Offer / Selected', '#14b8a6', 7, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(8, 1, 'Enrolled', '#22c55e', 8, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(9, 1, 'Lost / Rejected', '#ef4444', 9, 1, '2026-11-05 05:55:10', '2026-11-05 05:55:10'),
(10, 1, 'Principal Interview', '#8b5cf6', 7, 1, '2026-11-05 06:01:00', '2026-11-05 06:01:00');

-- --------------------------------------------------------
-- Table structure for `leads`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `leads`;
CREATE TABLE `leads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_name` VARCHAR(255) NOT NULL,
  `parent_name` VARCHAR(255) NULL,
  `phone` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NULL,
  `school_class_id` BIGINT NULL,
  `class_name` VARCHAR(255) NULL,
  `lead_source_id` BIGINT NULL,
  `source_name` VARCHAR(255) NULL,
  `lead_stage_id` BIGINT NOT NULL DEFAULT 1,
  `assigned_to` BIGINT NULL,
  `follow_up_date` DATE NULL,
  `notes` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `converted_student_id` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `leave_types`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `leave_types`;
CREATE TABLE `leave_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Paid',
  `yearly_quota` BIGINT NOT NULL DEFAULT 12,
  `accrual_frequency` VARCHAR(255) NOT NULL DEFAULT 'Yearly',
  `carry_forward` TINYINT(1) NOT NULL DEFAULT 0,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_types_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_leave_types_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `leave_types` (`id`, `school_id`, `name`, `type`, `yearly_quota`, `accrual_frequency`, `carry_forward`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Casual Leave (CL)', 'Paid', 12, 'Yearly', 0, 'Personal emergency and casual leaves', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(2, 1, 'Sick / Medical Leave (ML)', 'Paid', 10, 'Yearly', 1, 'Medical indisposition backed by certificate', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(3, 1, 'Maternity / Paternity Leave', 'Paid', 90, 'Yearly', 0, 'Parental leave as per statutory guidelines', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(4, 1, 'Leave Without Pay (LWP)', 'Unpaid', 30, 'Yearly', 0, 'Unpaid leaves with salary proration', '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(5, 1, 'Paternity Leave', 'Paid', 15, 'Yearly', 1, 'Special leave entitlement for new fathers.', '2026-11-05 07:18:35', '2026-11-05 07:18:35');

-- --------------------------------------------------------
-- Table structure for `lesson_plan_topics`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lesson_plan_topics`;
CREATE TABLE `lesson_plan_topics` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `lesson_plan_id` BIGINT UNSIGNED NOT NULL,
  `topic_name` VARCHAR(255) NOT NULL,
  `subtopic_name` VARCHAR(255) NULL,
  `periods_allocated` BIGINT NOT NULL DEFAULT 1,
  `coverage_status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `coverage_reason` VARCHAR(255) NULL,
  `covered_on` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_lesson_plan_topics_lesson_plan_id` FOREIGN KEY (`lesson_plan_id`) REFERENCES `lesson_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `lesson_planner_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lesson_planner_settings`;
CREATE TABLE `lesson_planner_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `hod_step_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_edit_after_submit` TINYINT(1) NOT NULL DEFAULT 0,
  `reminder_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `reminder_day` VARCHAR(255) NOT NULL DEFAULT 'Friday',
  `reminder_time` VARCHAR(255) NOT NULL DEFAULT '15:00',
  `submission_deadline_day` VARCHAR(255) NOT NULL DEFAULT 'Monday',
  `submission_deadline_time` VARCHAR(255) NOT NULL DEFAULT '09:00',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `lesson_planner_settings` (`id`, `school_id`, `hod_step_enabled`, `allow_edit_after_submit`, `reminder_enabled`, `reminder_day`, `reminder_time`, `submission_deadline_day`, `submission_deadline_time`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, 'Friday', '15:00', 'Sunday', '20:00', '2026-11-05 07:49:31', '2026-11-05 08:04:09');

-- --------------------------------------------------------
-- Table structure for `lesson_plans`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `lesson_plans`;
CREATE TABLE `lesson_plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `teacher_id` BIGINT UNSIGNED NULL,
  `week_number` BIGINT NOT NULL DEFAULT 1,
  `topic` VARCHAR(255) NOT NULL,
  `subtopics` LONGTEXT NULL,
  `teaching_method` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Approved',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `staff_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `title` VARCHAR(255) NULL,
  `week_start_date` DATE NULL,
  `week_end_date` DATE NULL,
  `planned_periods` BIGINT NOT NULL DEFAULT 1,
  `chapter_names` LONGTEXT NULL,
  `learning_objectives` LONGTEXT NULL,
  `teaching_methods` LONGTEXT NULL,
  `teaching_aids` LONGTEXT NULL,
  `resources_required` LONGTEXT NULL,
  `adhoc_topics` LONGTEXT NULL,
  `homework_planned` LONGTEXT NULL,
  `review_feedback` LONGTEXT NULL,
  `reviewed_by` BIGINT NULL,
  `approved_by` BIGINT NULL,
  `submitted_at` DATETIME NULL,
  `approved_at` DATETIME NULL,
  `coverage_percentage` DECIMAL(16,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_lesson_plans_teacher_id` FOREIGN KEY (`teacher_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_lesson_plans_subject_id` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lesson_plans_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lesson_plans_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `library_books`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `library_books`;
CREATE TABLE `library_books` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `book_no` VARCHAR(255) NULL,
  `isbn_no` VARCHAR(255) NULL,
  `author` VARCHAR(255) NULL,
  `publisher` VARCHAR(255) NULL,
  `category_id` BIGINT NULL,
  `rack_no` VARCHAR(255) NULL,
  `quantity` BIGINT NOT NULL DEFAULT 1,
  `available_quantity` BIGINT NOT NULL DEFAULT 1,
  `price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `live_class_sessions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `live_class_sessions`;
CREATE TABLE `live_class_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `platform` VARCHAR(255) NOT NULL DEFAULT 'Zoom',
  `meeting_id` VARCHAR(255) NULL,
  `join_url` VARCHAR(255) NULL,
  `host_name` VARCHAR(255) NULL,
  `class_name` VARCHAR(255) NULL,
  `subject_name` VARCHAR(255) NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Scheduled',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `migrations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` BIGINT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2014_10_12_000000_create_users_table', 1),
(2, '2014_10_12_100000_create_password_resets_table', 1),
(3, '2019_08_19_000000_create_failed_jobs_table', 1),
(4, '2019_12_14_000001_create_personal_access_tokens_table', 1),
(5, '2026_11_04_164856_create_schools_and_academics_tables', 2),
(6, '2026_11_04_164916_create_students_and_staff_tables', 2),
(7, '2026_11_04_164925_create_fees_and_finance_tables', 2),
(8, '2026_11_04_164935_create_attendance_and_exams_tables', 2),
(9, '2026_11_04_164944_create_notices_and_events_tables', 2),
(10, '2026_11_05_031249_create_management_suite_tables', 3),
(11, '2026_11_05_043000_create_extended_fee_management_tables', 4),
(12, '2026_11_05_050000_update_accounts_tables', 5),
(13, '2026_11_05_060000_create_extended_student_tables', 6),
(14, '2026_11_05_070000_create_extended_academic_tables', 7),
(15, '2026_11_05_071000_update_class_subjects_table', 8),
(16, '2026_11_05_080000_create_front_office_suite_tables', 9),
(17, '2026_11_05_090000_create_lead_management_tables', 10),
(18, '2026_11_05_100000_create_extended_examination_tables', 11),
(19, '2026_11_05_110000_create_cbc_academics_tables', 12),
(20, '2026_11_05_120000_create_online_examination_tables', 13),
(21, '2026_11_05_130000_create_human_resource_tables', 14),
(22, '2026_11_05_140000_create_ptm_meetings_tables', 15),
(23, '2026_11_05_150000_create_extended_lesson_planner_tables', 16),
(24, '2026_11_05_160000_create_osm_module_tables', 17),
(25, '2026_11_05_170000_create_qr_code_attendance_tables', 18),
(26, '2026_11_05_180000_create_biometric_devices_tables', 19),
(27, '2026_11_05_190000_create_assessments_tables', 20),
(28, '2026_11_05_200000_create_surveys_tables', 21),
(29, '2026_11_05_210000_create_compliance_tables', 22),
(30, '2026_11_05_220000_create_hpc_tables', 23),
(31, '2026_11_05_230000_create_extended_classroom_tables', 24),
(32, '2026_11_05_124317_create_comprehensive_modules_suite_tables', 25),
(33, '2026_11_05_150054_create_study_center_module_tables', 26),
(34, '2026_11_05_152547_add_dimensions_to_id_card_templates_table', 27),
(35, '2026_11_06_081000_create_communicate_full_suite_tables', 28),
(36, '2026_11_06_090000_create_inventory_full_suite_tables', 29),
(37, '2026_11_06_100000_create_transport_full_suite_tables', 30),
(38, '2026_11_06_110000_create_hostel_full_suite_tables', 31),
(39, '2026_11_06_120000_create_help_center_full_suite_tables', 32),
(40, '2026_11_06_140000_create_school_asset_management_suite_tables', 33),
(41, '2026_11_06_150000_create_engagement_suite_tables', 34),
(43, '2026_11_06_160000_create_alumni_management_tables', 35),
(44, '2026_11_06_170000_create_labs_management_tables', 36),
(45, '2026_11_06_180000_create_canteen_management_tables', 37),
(46, '2026_11_06_190000_create_online_courses_and_lms_tables', 38),
(47, '2026_11_09_000000_create_fee_pos_support_tables', 39),
(48, '2026_11_10_000000_add_partial_payment_tracking_to_fees', 40),
(49, '2026_11_11_000000_add_void_fines_and_shift_tracking_to_fees', 40),
(50, '2026_11_12_000000_add_tender_breakdown_and_refund_tracking_to_canteen', 40),
(51, '2026_11_13_000000_create_audit_logs_table', 40),
(52, '2026_11_14_000000_upgrade_fee_structure', 41),
(53, '2026_11_15_000000_concessions_and_fine_rules_upgrade', 41),
(54, '2026_11_16_000000_counter_safety_v1', 41),
(55, '2026_11_17_000000_normalise_fee_payment_modes', 42),
(56, '2026_11_18_000000_due_followup_u4', 43),
(57, '2026_11_19_000000_external_payments_u3', 44),
(58, '2026_11_20_000000_create_fee_ledger', 45),
(59, '2026_11_21_000000_fee_accounts_posting', 46),
(60, '2026_11_22_000000_year_end_u6', 47),
(61, '2026_11_23_000000_fee_credit_and_refunds', 48),
(62, '2026_11_24_000000_fee_imports', 49),
(63, '2026_11_25_000000_fee_review_marks', 50),
(64, '2026_11_11_130000_upgrade_students_and_guardians_for_admission_wizard', 51),
(65, '2026_11_26_000000_add_reference_data_unique_indexes', 52),
(66, '2026_11_27_000000_dedupe_class_subject_mapping', 53),
(67, '2026_11_15_210000_create_admission_sequences_table', 54),
(68, '2026_11_15_210500_add_must_change_password_to_users_table', 54),
(69, '2026_11_15_220000_add_unique_index_to_student_enrollments_table', 55),
(70, '2026_11_15_230000_create_privacy_and_compliance_tables', 56),
(71, '2026_12_01_000000_drop_invented_exam_remark_defaults', 57),
(72, '2026_12_02_000000_create_site_contents_table', 58),
(73, '2026_12_03_000000_create_student_electives_table', 59),
(74, '2026_12_04_000000_drop_invented_hpc_principal_default', 60),
(75, '2026_12_05_000000_create_cocurricular_areas_table', 61),
(76, '2026_12_06_000000_create_module_access_tables', 62),
(83, '2026_12_05_000000_harden_cbc_academics_tables', 63),
(84, '2026_12_05_000100_remove_seeded_cbc_demo_records', 63);

-- --------------------------------------------------------
-- Table structure for `notices`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `notices`;
CREATE TABLE `notices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NOT NULL,
  `target_role` VARCHAR(255) NOT NULL DEFAULT 'all',
  `published_date` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `recipient_type` VARCHAR(255) NULL DEFAULT 'all',
  `class_id` BIGINT NULL,
  `priority` VARCHAR(255) NULL DEFAULT 'normal',
  `is_popup` TINYINT(1) NOT NULL DEFAULT 0,
  `popup_expires_at` DATE NULL,
  `attachment` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_notices_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `online_courses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `online_courses`;
CREATE TABLE `online_courses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NULL,
  `category` VARCHAR(255) NOT NULL DEFAULT 'Academics',
  `instructor_name` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `price` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `lessons_count` BIGINT NOT NULL DEFAULT 5,
  `duration_hours` BIGINT NOT NULL DEFAULT 10,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `online_exam_attempts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `online_exam_attempts`;
CREATE TABLE `online_exam_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `online_exam_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `started_at` DATETIME NULL,
  `submitted_at` DATETIME NULL,
  `total_questions` BIGINT NOT NULL DEFAULT 0,
  `total_answered` BIGINT NOT NULL DEFAULT 0,
  `correct_answers_count` BIGINT NOT NULL DEFAULT 0,
  `incorrect_answers_count` BIGINT NOT NULL DEFAULT 0,
  `score_obtained` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `percentage` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Passed',
  `student_answers` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_online_exam_attempts_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_online_exam_attempts_online_exam_id` FOREIGN KEY (`online_exam_id`) REFERENCES `online_exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_online_exam_attempts_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `online_exam_questions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `online_exam_questions`;
CREATE TABLE `online_exam_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `online_exam_id` BIGINT UNSIGNED NOT NULL,
  `online_question_id` BIGINT UNSIGNED NOT NULL,
  `marks` DECIMAL(16,4) NOT NULL DEFAULT 1,
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_online_exam_questions_online_question_id` FOREIGN KEY (`online_question_id`) REFERENCES `online_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_online_exam_questions_online_exam_id` FOREIGN KEY (`online_exam_id`) REFERENCES `online_exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `online_exams`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `online_exams`;
CREATE TABLE `online_exams` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `session_id` BIGINT NULL,
  `school_class_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `subject_id` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `kind` VARCHAR(255) NOT NULL DEFAULT 'Quiz',
  `start_time` DATETIME NULL,
  `end_time` DATETIME NULL,
  `duration` BIGINT NOT NULL DEFAULT 30,
  `total_marks` DECIMAL(16,4) NOT NULL DEFAULT 100,
  `passing_percentage` DECIMAL(16,4) NOT NULL DEFAULT 40,
  `negative_marking` TINYINT(1) NOT NULL DEFAULT 0,
  `negative_mark_rate` DECIMAL(16,4) NOT NULL DEFAULT 0.25,
  `auto_publish_results` TINYINT(1) NOT NULL DEFAULT 1,
  `randomize_questions` TINYINT(1) NOT NULL DEFAULT 0,
  `instructions` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Upcoming',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_online_exams_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `online_payments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `online_payments`;
CREATE TABLE `online_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_id` BIGINT NOT NULL,
  `order_id` VARCHAR(255) NOT NULL,
  `transaction_ref` VARCHAR(255) NULL,
  `amount` DECIMAL(16,4) NOT NULL,
  `gateway_charge` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `gateway` VARCHAR(255) NOT NULL DEFAULT 'Razorpay',
  `payment_mode` VARCHAR(255) NOT NULL DEFAULT 'UPI',
  `status` VARCHAR(255) NOT NULL DEFAULT 'Success',
  `payment_date` DATETIME NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `fee_payment_id` BIGINT NULL,
  `items` LONGTEXT NULL,
  `post_error` LONGTEXT NULL,
  `reconciled_at` DATETIME NULL,
  `reconciled_by` BIGINT NULL,
  `reconciled_note` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  KEY `online_payments_fee_payment_id_index` (`fee_payment_id`),
  UNIQUE KEY `online_payments_order_id_unique` (`order_id`),
  UNIQUE KEY `online_payments_transaction_ref_unique` (`transaction_ref`),
  CHECK (`status` in ('Success', 'Pending', 'Failed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `online_questions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `online_questions`;
CREATE TABLE `online_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `school_class_id` BIGINT NULL,
  `subject_id` BIGINT NULL,
  `question_topic_id` BIGINT UNSIGNED NULL,
  `question_type` VARCHAR(255) NOT NULL DEFAULT 'single_choice',
  `difficulty` VARCHAR(255) NOT NULL DEFAULT 'Medium',
  `question` LONGTEXT NOT NULL,
  `options` LONGTEXT NULL,
  `correct_answers` LONGTEXT NULL,
  `marks` DECIMAL(16,4) NOT NULL DEFAULT 1,
  `negative_marks` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `solution_html` LONGTEXT NULL,
  `hint_html` LONGTEXT NULL,
  `tags` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_online_questions_question_topic_id` FOREIGN KEY (`question_topic_id`) REFERENCES `question_topics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_online_questions_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `osm_annotations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `osm_annotations`;
CREATE TABLE `osm_annotations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `osm_paper_id` BIGINT UNSIGNED NOT NULL,
  `page_number` BIGINT NOT NULL DEFAULT 1,
  `tool_type` VARCHAR(255) NOT NULL DEFAULT 'tick',
  `x` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `y` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `data_json` LONGTEXT NULL,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_osm_annotations_osm_paper_id` FOREIGN KEY (`osm_paper_id`) REFERENCES `osm_papers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `osm_paper_scores`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `osm_paper_scores`;
CREATE TABLE `osm_paper_scores` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `osm_paper_id` BIGINT UNSIGNED NOT NULL,
  `osm_question_id` BIGINT UNSIGNED NOT NULL,
  `marks_awarded` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `comment` LONGTEXT NULL,
  `is_checked` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_osm_paper_scores_osm_question_id` FOREIGN KEY (`osm_question_id`) REFERENCES `osm_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_osm_paper_scores_osm_paper_id` FOREIGN KEY (`osm_paper_id`) REFERENCES `osm_papers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `osm_papers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `osm_papers`;
CREATE TABLE `osm_papers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `osm_session_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT NOT NULL,
  `evaluator_staff_id` BIGINT NULL,
  `moderator_staff_id` BIGINT NULL,
  `anonymous_code` VARCHAR(255) NULL,
  `original_file_name` VARCHAR(255) NULL,
  `page_count` BIGINT NOT NULL DEFAULT 1,
  `file_path` VARCHAR(255) NULL,
  `pages_json` LONGTEXT NULL,
  `total_score` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `moderated_score` DECIMAL(16,4) NULL,
  `is_moderated` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `reject_reason` VARCHAR(255) NULL,
  `evaluator_notes` LONGTEXT NULL,
  `moderator_notes` LONGTEXT NULL,
  `elapsed_seconds` BIGINT NOT NULL DEFAULT 0,
  `evaluated_at` DATETIME NULL,
  `moderated_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_osm_papers_osm_session_id` FOREIGN KEY (`osm_session_id`) REFERENCES `osm_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `osm_questions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `osm_questions`;
CREATE TABLE `osm_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `osm_session_id` BIGINT UNSIGNED NOT NULL,
  `question_number` BIGINT NOT NULL DEFAULT 1,
  `question_label` VARCHAR(255) NOT NULL DEFAULT 'Q1',
  `question_text` LONGTEXT NULL,
  `max_marks` DECIMAL(16,4) NOT NULL DEFAULT 10,
  `is_compulsory` TINYINT(1) NOT NULL DEFAULT 1,
  `order_seq` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_osm_questions_osm_session_id` FOREIGN KEY (`osm_session_id`) REFERENCES `osm_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `osm_session_evaluators`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `osm_session_evaluators`;
CREATE TABLE `osm_session_evaluators` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `osm_session_id` BIGINT UNSIGNED NOT NULL,
  `staff_id` BIGINT NOT NULL,
  `assigned_count` BIGINT NOT NULL DEFAULT 0,
  `completed_count` BIGINT NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_osm_session_evaluators_osm_session_id` FOREIGN KEY (`osm_session_id`) REFERENCES `osm_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `osm_sessions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `osm_sessions`;
CREATE TABLE `osm_sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `title` VARCHAR(255) NOT NULL,
  `school_class_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `subject_id` BIGINT NULL,
  `exam_id` BIGINT NULL,
  `exam_type_id` BIGINT NULL,
  `total_marks` DECIMAL(16,4) NOT NULL DEFAULT 100,
  `evaluation_deadline` DATE NULL,
  `moderation_level` VARCHAR(255) NOT NULL DEFAULT 'sample_10',
  `sync_to_report_card` TINYINT(1) NOT NULL DEFAULT 0,
  `publish_to_parent` TINYINT(1) NOT NULL DEFAULT 0,
  `anonymous_mode` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_annotations` TINYINT(1) NOT NULL DEFAULT 1,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Evaluating',
  `total_sheets` BIGINT NOT NULL DEFAULT 0,
  `evaluated_sheets` BIGINT NOT NULL DEFAULT 0,
  `created_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `password_resets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `payrolls`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payrolls`;
CREATE TABLE `payrolls` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `month_year` VARCHAR(255) NOT NULL,
  `total_staff` BIGINT NOT NULL DEFAULT 0,
  `gross_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `total_deductions` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `net_total` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Generated',
  `payment_date` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_payrolls_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `permission_presets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `permission_presets`;
CREATE TABLE `permission_presets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` VARCHAR(255) NULL,
  `modules` LONGTEXT NOT NULL,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_presets_slug_unique` (`slug`),
  CONSTRAINT `fk_permission_presets_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permission_presets` (`id`, `name`, `slug`, `description`, `modules`, `is_system`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Class Teacher', 'class_teacher', 'Owns a section: students, attendance, marks, homework and parent contact.', '{"students":["view","edit"],"academics":["view"],"exams":["view","create","edit"],"assessment":["view","create","edit"],"hpc":["view","create","edit"],"study_center":"*","lesson_planner":"*","qr_attendance":["view","create","edit"],"ptm":["view","create","edit"],"live_classes":"*","library":["view"],"help_center":"*","apps_center":["view"]}', 1, NULL, '2026-12-02 07:36:35', '2026-12-02 07:36:35'),
(2, 'Subject Teacher', 'subject_teacher', 'Teaches a subject across sections: planning, marks and material only.', '{"students":["view"],"academics":["view"],"exams":["view","create","edit"],"assessment":["view","create","edit"],"study_center":"*","lesson_planner":"*","live_classes":"*","help_center":["view","create"],"apps_center":["view"]}', 1, NULL, '2026-12-02 07:36:35', '2026-12-02 07:36:35'),
(3, 'Exam Coordinator', 'exam_coordinator', 'Runs the exam cycle end to end, including on-screen marking.', '{"students":["view"],"academics":["view"],"exams":"*","online_exams":"*","osm":"*","assessment":"*","cbc":["view","edit"],"hpc":["view","edit"],"certificates":["view","create"],"help_center":["view"]}', 1, NULL, '2026-12-02 07:36:35', '2026-12-02 07:36:35'),
(4, 'Head of Department', 'head_of_department', 'Subject teaching plus oversight of planning, PTM and lab resources.', '{"students":["view"],"academics":["view","edit"],"exams":"*","assessment":"*","cbc":"*","hpc":"*","lesson_planner":"*","study_center":"*","online_exams":"*","ptm":"*","labs":"*","library":["view","create","edit"],"surveys":["view"],"live_classes":"*","help_center":"*","apps_center":["view"]}', 1, NULL, '2026-12-02 07:36:35', '2026-12-02 07:36:35'),
(5, 'Read Only (Observer)', 'read_only', 'Can look at academic data but change nothing.', '{"students":["view"],"academics":["view"],"exams":["view"],"assessment":["view"],"hpc":["view"],"cbc":["view"],"study_center":["view"],"lesson_planner":["view"],"apps_center":["view"]}', 1, NULL, '2026-12-02 07:36:35', '2026-12-02 07:36:35'),
(6, 'No Access', 'no_access', 'Dashboard only. Use when onboarding or offboarding someone.', '[]', 1, NULL, '2026-12-02 07:36:35', '2026-12-02 07:36:35');

-- --------------------------------------------------------
-- Table structure for `personal_access_tokens`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` VARCHAR(255) NOT NULL,
  `tokenable_id` BIGINT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `abilities` LONGTEXT NULL,
  `last_used_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`, `tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `postal_records`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `postal_records`;
CREATE TABLE `postal_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Receive',
  `date` DATE NOT NULL,
  `from_name` VARCHAR(255) NOT NULL,
  `to_name` VARCHAR(255) NOT NULL,
  `to_address` LONGTEXT NULL,
  `reference_number` VARCHAR(255) NULL,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CHECK (`type` in ('Dispatch', 'Receive'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `privacy_consents`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `privacy_consents`;
CREATE TABLE `privacy_consents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `guardian_id` BIGINT NULL,
  `purpose_code` VARCHAR(255) NOT NULL,
  `purpose_title` VARCHAR(255) NOT NULL,
  `purpose_description` LONGTEXT NULL,
  `is_mandatory` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'granted',
  `consent_version` VARCHAR(255) NOT NULL DEFAULT '1.0',
  `consented_at` DATETIME NULL,
  `withdrawn_at` DATETIME NULL,
  `ip_address` VARCHAR(255) NULL,
  `verification_method` VARCHAR(255) NOT NULL DEFAULT 'admission_form_verified',
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `privacy_consents_status_index` (`status`),
  UNIQUE KEY `privacy_consents_student_id_purpose_code_unique` (`student_id`, `purpose_code`),
  CONSTRAINT `fk_privacy_consents_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `privacy_grievances`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `privacy_grievances`;
CREATE TABLE `privacy_grievances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `ticket_no` VARCHAR(255) NOT NULL,
  `requester_type` VARCHAR(255) NOT NULL DEFAULT 'parent',
  `requester_name` VARCHAR(255) NOT NULL,
  `requester_email` VARCHAR(255) NULL,
  `requester_phone` VARCHAR(255) NULL,
  `student_id` BIGINT UNSIGNED NULL,
  `request_type` VARCHAR(255) NOT NULL,
  `details` LONGTEXT NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `dpo_response` LONGTEXT NULL,
  `resolved_by` BIGINT NULL,
  `resolved_at` DATETIME NULL,
  `statutory_deadline` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `privacy_grievances_status_index` (`status`),
  KEY `privacy_grievances_statutory_deadline_index` (`statutory_deadline`),
  UNIQUE KEY `privacy_grievances_ticket_no_unique` (`ticket_no`),
  CONSTRAINT `fk_privacy_grievances_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `ptm_attendances`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ptm_attendances`;
CREATE TABLE `ptm_attendances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `ptm_meeting_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT NOT NULL,
  `guardian_id` BIGINT NULL,
  `slot_time` VARCHAR(255) NULL,
  `attendance_status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `is_notified` TINYINT(1) NOT NULL DEFAULT 0,
  `performance_remark` LONGTEXT NULL,
  `attendance_remark` LONGTEXT NULL,
  `behaviour_remark` LONGTEXT NULL,
  `overall_rating` BIGINT NULL,
  `visible_to_parent` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ptm_attendances_ptm_meeting_id` FOREIGN KEY (`ptm_meeting_id`) REFERENCES `ptm_meetings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `ptm_followups`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ptm_followups`;
CREATE TABLE `ptm_followups` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `ptm_meeting_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT NOT NULL,
  `staff_id` BIGINT NULL,
  `action_plan` LONGTEXT NOT NULL,
  `assigned_to` VARCHAR(255) NULL,
  `due_date` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Open',
  `admin_notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ptm_followups_ptm_meeting_id` FOREIGN KEY (`ptm_meeting_id`) REFERENCES `ptm_meetings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `ptm_meetings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ptm_meetings`;
CREATE TABLE `ptm_meetings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NULL,
  `title` VARCHAR(255) NOT NULL,
  `meeting_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `mode` VARCHAR(255) NOT NULL DEFAULT 'In-Person',
  `agenda` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Scheduled',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `scope` VARCHAR(255) NOT NULL DEFAULT 'whole_school',
  `school_class_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `venue` VARCHAR(255) NULL,
  `online_link` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ptm_meetings_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ptm_meetings_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `qr_attendance_scans`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `qr_attendance_scans`;
CREATE TABLE `qr_attendance_scans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `date` DATE NOT NULL,
  `person_type` VARCHAR(255) NOT NULL,
  `person_id` BIGINT NOT NULL,
  `in_time` TIME NULL,
  `out_time` TIME NULL,
  `duration_minutes` BIGINT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Present',
  `device_name` VARCHAR(255) NOT NULL DEFAULT 'Main Gate Scanner',
  `operator_id` BIGINT NULL,
  `qr_code_raw` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `qr_attendance_scans_date_person_type_person_id_index` (`date`, `person_type`, `person_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `qr_attendance_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `qr_attendance_settings`;
CREATE TABLE `qr_attendance_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `auto_attendance` TINYINT(1) NOT NULL DEFAULT 1,
  `machine_types` LONGTEXT NULL,
  `camera_facing` VARCHAR(255) NOT NULL DEFAULT 'environment',
  `allowed_formats` LONGTEXT NULL,
  `cooldown_ms` BIGINT NOT NULL DEFAULT 3000,
  `late_cutoff_time` VARCHAR(255) NOT NULL DEFAULT '08:30',
  `half_day_cutoff_time` VARCHAR(255) NOT NULL DEFAULT '12:00',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `qr_attendance_settings` (`id`, `school_id`, `auto_attendance`, `machine_types`, `camera_facing`, `allowed_formats`, `cooldown_ms`, `late_cutoff_time`, `half_day_cutoff_time`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '["barcode_gun"]', 'environment', '["EAN_13"]', 3000, '08:30', '12:00', '2026-11-05 10:10:39', '2026-11-05 10:23:47');

-- --------------------------------------------------------
-- Table structure for `qr_scan_audits`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `qr_scan_audits`;
CREATE TABLE `qr_scan_audits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `scan_time` DATETIME NOT NULL,
  `outcome` VARCHAR(255) NOT NULL DEFAULT 'Accepted',
  `result_reason` VARCHAR(255) NOT NULL,
  `operator_name` VARCHAR(255) NOT NULL DEFAULT 'Gate Officer / System',
  `target_type` VARCHAR(255) NOT NULL DEFAULT 'Student',
  `target_name` VARCHAR(255) NULL,
  `target_identifier` VARCHAR(255) NULL,
  `mode` VARCHAR(255) NOT NULL DEFAULT 'Camera',
  `location` VARCHAR(255) NOT NULL DEFAULT 'Main Gate Terminal',
  `device` VARCHAR(255) NOT NULL DEFAULT 'Gate Terminal 01 (Chrome/Android)',
  `ip_address` VARCHAR(255) NULL,
  `latitude` DECIMAL(11,7) NULL,
  `longitude` DECIMAL(11,7) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `question_topics`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `question_topics`;
CREATE TABLE `question_topics` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `subject_id` BIGINT NULL,
  `name` VARCHAR(255) NOT NULL,
  `chapter` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_question_topics_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `question_topics` (`id`, `school_id`, `subject_id`, `name`, `chapter`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Linear Equations in Two Variables', 'Chapter 3', 'Algebraic and graphical solutions', '2026-11-05 06:50:56', '2026-11-05 06:50:56'),
(2, 1, 1, 'Quadratic Equations & Polynomials', 'Chapter 4', 'Roots, discriminant, and factorization', '2026-11-05 06:50:56', '2026-11-05 06:50:56'),
(3, 1, 3, 'Tenses & Active-Passive Voice', 'Unit 2', 'Grammar conventions and syntax rules', '2026-11-05 06:50:56', '2026-11-05 06:50:56'),
(4, 1, 3, 'Reading Comprehension & Inferences', 'Unit 1', 'Context clues and analytical reading', '2026-11-05 06:50:56', '2026-11-05 06:50:56'),
(5, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 06:58:03', '2026-11-05 06:58:03'),
(6, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 06:58:40', '2026-11-05 06:58:40'),
(7, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 06:59:54', '2026-11-05 06:59:54'),
(8, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 07:00:58', '2026-11-05 07:00:58'),
(9, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 07:02:12', '2026-11-05 07:02:12'),
(10, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 07:20:48', '2026-11-05 07:20:48'),
(11, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 07:39:29', '2026-11-05 07:39:29'),
(12, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 08:06:03', '2026-11-05 08:06:03'),
(13, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 08:34:41', '2026-11-05 08:34:41'),
(14, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 10:25:07', '2026-11-05 10:25:07'),
(15, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 10:42:03', '2026-11-05 10:42:03'),
(16, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 10:59:37', '2026-11-05 10:59:37'),
(17, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 11:16:01', '2026-11-05 11:16:01'),
(18, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 11:32:56', '2026-11-05 11:32:56'),
(19, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 11:57:55', '2026-11-05 11:57:55'),
(20, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 11:59:57', '2026-11-05 11:59:57'),
(21, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 12:23:54', '2026-11-05 12:23:54'),
(22, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 13:03:01', '2026-11-05 13:03:01'),
(23, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 13:19:50', '2026-11-05 13:19:50'),
(24, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 15:16:58', '2026-11-05 15:16:58'),
(25, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 15:37:18', '2026-11-05 15:37:18'),
(26, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 16:03:18', '2026-11-05 16:03:18'),
(27, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-05 16:34:58', '2026-11-05 16:34:58'),
(28, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 02:57:23', '2026-11-06 02:57:23'),
(29, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 02:59:47', '2026-11-06 02:59:47'),
(30, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 03:33:27', '2026-11-06 03:33:27'),
(31, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 03:54:08', '2026-11-06 03:54:08'),
(32, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 04:15:41', '2026-11-06 04:15:41'),
(33, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 04:24:32', '2026-11-06 04:24:32'),
(34, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 04:48:10', '2026-11-06 04:48:10'),
(35, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 05:03:03', '2026-11-06 05:03:03'),
(36, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 05:15:45', '2026-11-06 05:15:45'),
(37, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 06:07:30', '2026-11-06 06:07:30'),
(38, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 06:35:52', '2026-11-06 06:35:52'),
(39, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 06:46:51', '2026-11-06 06:46:51'),
(40, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 07:09:21', '2026-11-06 07:09:21'),
(41, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 10:38:17', '2026-11-06 10:38:17'),
(42, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 11:10:32', '2026-11-06 11:10:32'),
(43, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 12:04:14', '2026-11-06 12:04:14'),
(44, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 12:08:45', '2026-11-06 12:08:45'),
(45, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 12:12:48', '2026-11-06 12:12:48'),
(46, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 12:51:48', '2026-11-06 12:51:48'),
(47, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 12:56:57', '2026-11-06 12:56:57'),
(48, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 13:10:44', '2026-11-06 13:10:44'),
(49, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-06 13:16:06', '2026-11-06 13:16:06'),
(50, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-08 12:55:27', '2026-11-08 12:55:27'),
(51, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-08 13:18:22', '2026-11-08 13:18:22'),
(52, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-08 13:48:31', '2026-11-08 13:48:31'),
(53, 1, 1, 'Triangles & Trigonometry', 'Chapter 5', 'Right-angled triangle properties and trigonometric ratios', '2026-11-08 15:46:30', '2026-11-08 15:46:30');

-- --------------------------------------------------------
-- Table structure for `role_module_permissions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `role_module_permissions`;
CREATE TABLE `role_module_permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` VARCHAR(255) NOT NULL,
  `module` VARCHAR(255) NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_module_permissions_role_module_unique` (`role`, `module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `room_booking_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `room_booking_settings`;
CREATE TABLE `room_booking_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teachers_can_request` TINYINT(1) NOT NULL DEFAULT 1,
  `requests_need_approval` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `room_booking_settings` (`id`, `teachers_can_request`, `requests_need_approval`, `created_at`, `updated_at`) VALUES
(1, 0, 0, '2026-11-05 12:08:27', '2026-11-05 12:21:21');

-- --------------------------------------------------------
-- Table structure for `room_bookings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `room_bookings`;
CREATE TABLE `room_bookings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `booked_by` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Approved',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_room_bookings_room_id` FOREIGN KEY (`room_id`) REFERENCES `classroom_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `room_label_matches`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `room_label_matches`;
CREATE TABLE `room_label_matches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(255) NOT NULL,
  `room_id` BIGINT UNSIGNED NULL,
  `timetable_count` BIGINT NOT NULL DEFAULT 0,
  `exam_count` BIGINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_label_matches_label_unique` (`label`),
  CONSTRAINT `fk_room_label_matches_room_id` FOREIGN KEY (`room_id`) REFERENCES `classroom_rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `room_maintenances`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `room_maintenances`;
CREATE TABLE `room_maintenances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `problem` VARCHAR(255) NOT NULL,
  `priority` VARCHAR(255) NOT NULL DEFAULT 'Normal',
  `given_to` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Reported',
  `is_unusable` TINYINT(1) NOT NULL DEFAULT 0,
  `reported_by` VARCHAR(255) NOT NULL DEFAULT 'School Admin',
  `reported_at` DATE NULL,
  `resolved_at` DATE NULL,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_room_maintenances_room_id` FOREIGN KEY (`room_id`) REFERENCES `classroom_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `room_temporary_allocations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `room_temporary_allocations`;
CREATE TABLE `room_temporary_allocations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id` BIGINT UNSIGNED NOT NULL,
  `room_id` BIGINT UNSIGNED NOT NULL,
  `from_date` DATE NOT NULL,
  `to_date` DATE NOT NULL,
  `reason` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_room_temporary_allocations_room_id` FOREIGN KEY (`room_id`) REFERENCES `classroom_rooms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_room_temporary_allocations_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `salary_templates`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `salary_templates`;
CREATE TABLE `salary_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `name` VARCHAR(255) NOT NULL,
  `basic_salary` DECIMAL(16,4) NOT NULL DEFAULT 30000,
  `hra` DECIMAL(16,4) NOT NULL DEFAULT 6000,
  `da` DECIMAL(16,4) NOT NULL DEFAULT 3000,
  `conveyance` DECIMAL(16,4) NOT NULL DEFAULT 2000,
  `medical_allowance` DECIMAL(16,4) NOT NULL DEFAULT 1500,
  `epf_deduction` DECIMAL(16,4) NOT NULL DEFAULT 1800,
  `esi_deduction` DECIMAL(16,4) NOT NULL DEFAULT 500,
  `professional_tax` DECIMAL(16,4) NOT NULL DEFAULT 200,
  `net_salary` DECIMAL(16,4) NOT NULL DEFAULT 40000,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_salary_templates_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `salary_templates` (`id`, `school_id`, `name`, `basic_salary`, `hra`, `da`, `conveyance`, `medical_allowance`, `epf_deduction`, `esi_deduction`, `professional_tax`, `net_salary`, `created_at`, `updated_at`) VALUES
(1, 1, 'Senior Faculty Grade A', 50000, 10000, 5000, 3000, 2000, 2500, 800, 200, 66500, '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(2, 1, 'TGT Teacher Grade B', 35000, 7000, 3500, 2000, 1500, 1800, 600, 200, 46400, '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(3, 1, 'Administrative Staff Grade C', 25000, 5000, 2500, 1500, 1000, 1500, 500, 200, 32800, '2026-11-05 07:09:28', '2026-11-05 07:09:28'),
(4, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 07:18:36', '2026-11-05 07:18:36'),
(5, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 07:19:24', '2026-11-05 07:19:24'),
(6, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 07:20:53', '2026-11-05 07:20:53'),
(7, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 07:39:35', '2026-11-05 07:39:35'),
(8, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 08:06:09', '2026-11-05 08:06:09'),
(9, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 08:34:46', '2026-11-05 08:34:46'),
(10, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 10:25:13', '2026-11-05 10:25:13'),
(11, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 10:42:09', '2026-11-05 10:42:09'),
(12, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 10:59:44', '2026-11-05 10:59:44'),
(13, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 11:16:07', '2026-11-05 11:16:07'),
(14, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 11:33:02', '2026-11-05 11:33:02'),
(15, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 11:58:02', '2026-11-05 11:58:02'),
(16, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 12:00:03', '2026-11-05 12:00:03'),
(17, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 12:23:59', '2026-11-05 12:23:59'),
(18, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 13:03:06', '2026-11-05 13:03:06'),
(19, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 13:19:55', '2026-11-05 13:19:55'),
(20, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 15:17:05', '2026-11-05 15:17:05'),
(21, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 15:37:24', '2026-11-05 15:37:24'),
(22, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 16:03:26', '2026-11-05 16:03:26'),
(23, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-05 16:35:07', '2026-11-05 16:35:07'),
(24, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 02:57:30', '2026-11-06 02:57:30'),
(25, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 02:59:53', '2026-11-06 02:59:53'),
(26, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 03:33:32', '2026-11-06 03:33:32'),
(27, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 03:54:13', '2026-11-06 03:54:13'),
(28, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 04:15:47', '2026-11-06 04:15:47'),
(29, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 04:24:38', '2026-11-06 04:24:38'),
(30, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 04:48:16', '2026-11-06 04:48:16'),
(31, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 05:03:08', '2026-11-06 05:03:08'),
(32, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 05:15:50', '2026-11-06 05:15:50'),
(33, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 06:07:37', '2026-11-06 06:07:37'),
(34, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 06:35:58', '2026-11-06 06:35:58'),
(35, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 06:46:57', '2026-11-06 06:46:57'),
(36, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 07:09:28', '2026-11-06 07:09:28'),
(37, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 10:38:23', '2026-11-06 10:38:23'),
(38, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 11:10:38', '2026-11-06 11:10:38'),
(39, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 12:04:20', '2026-11-06 12:04:20'),
(40, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 12:08:51', '2026-11-06 12:08:51'),
(41, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 12:12:54', '2026-11-06 12:12:54'),
(42, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 12:51:54', '2026-11-06 12:51:54'),
(43, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 12:57:03', '2026-11-06 12:57:03'),
(44, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 13:10:50', '2026-11-06 13:10:50'),
(45, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-06 13:16:12', '2026-11-06 13:16:12'),
(46, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-08 12:55:35', '2026-11-08 12:55:35'),
(47, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-08 13:18:28', '2026-11-08 13:18:28'),
(48, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-08 13:48:36', '2026-11-08 13:48:36'),
(49, 1, 'Senior Faculty Grade IV', 45000, 18000, 9000, 4000, 3000, 3500, 800, 200, 74500, '2026-11-08 15:46:37', '2026-11-08 15:46:37');

-- --------------------------------------------------------
-- Table structure for `school_assets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `school_assets`;
CREATE TABLE `school_assets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `asset_tag` VARCHAR(255) NOT NULL,
  `asset_category_id` BIGINT UNSIGNED NULL,
  `brand` VARCHAR(255) NULL,
  `model_number` VARCHAR(255) NULL,
  `serial_number` VARCHAR(255) NULL,
  `quantity` BIGINT NOT NULL DEFAULT 1,
  `description` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'in_store',
  `condition` VARCHAR(255) NOT NULL DEFAULT 'Good',
  `location` VARCHAR(255) NULL,
  `supplier_id` BIGINT NULL,
  `supplier_name` VARCHAR(255) NULL,
  `funding_source` VARCHAR(255) NULL,
  `purchase_date` DATE NULL,
  `purchase_cost` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `invoice_number` VARCHAR(255) NULL,
  `depreciation_method` VARCHAR(255) NOT NULL DEFAULT 'Straight Line',
  `depreciation_start_date` DATE NULL,
  `useful_life_months` BIGINT NULL,
  `salvage_value` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `depreciation_rate` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `opening_book_value` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `current_book_value` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `warranty_provider` VARCHAR(255) NULL,
  `warranty_expiry_date` DATE NULL,
  `insurance_provider` VARCHAR(255) NULL,
  `insurance_policy_number` VARCHAR(255) NULL,
  `insurance_expiry_date` DATE NULL,
  `image_path` VARCHAR(255) NULL,
  `notes` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_assets_asset_tag_unique` (`asset_tag`),
  CONSTRAINT `fk_school_assets_asset_category_id` FOREIGN KEY (`asset_category_id`) REFERENCES `asset_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `school_compliance_profiles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `school_compliance_profiles`;
CREATE TABLE `school_compliance_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `udise_code` VARCHAR(255) NULL,
  `recognition_no` VARCHAR(255) NULL,
  `recognition_date` DATE NULL,
  `management_type` VARCHAR(255) NULL,
  `school_category` VARCHAR(255) NULL,
  `board` VARCHAR(255) NULL,
  `minority_group` VARCHAR(255) NULL,
  `established_year` BIGINT NULL,
  `affiliation_no` VARCHAR(255) NULL,
  `valid_upto` DATE NULL,
  `campus_area_sqm` DECIMAL(16,4) NULL,
  `built_up_area_sqm` DECIMAL(16,4) NULL,
  `playground_available` TINYINT(1) NOT NULL DEFAULT 1,
  `fire_safety_valid_upto` DATE NULL,
  `building_safety_valid_upto` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `school_compliance_profiles` (`id`, `school_id`, `udise_code`, `recognition_no`, `recognition_date`, `management_type`, `school_category`, `board`, `minority_group`, `established_year`, `affiliation_no`, `valid_upto`, `campus_area_sqm`, `built_up_area_sqm`, `playground_available`, `fire_safety_valid_upto`, `building_safety_valid_upto`, `created_at`, `updated_at`) VALUES
(1, 1, '07010200345', 'EDN/REC/2018/8921-UPDATED', '2018-04-12 00:00:00', 'Private Unaided', 'Higher Secondary (I–XII)', 'CBSE', 'None', 2012, 'CBSE/AFF/2130982', '2028-03-31 00:00:00', 12500, 6400, 1, '2027-05-15 00:00:00', '2028-02-28 00:00:00', '2026-11-05 11:23:27', '2026-11-05 11:30:01');

-- --------------------------------------------------------
-- Table structure for `schools`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `schools`;
CREATE TABLE `schools` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NOT NULL,
  `logo` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `phone` VARCHAR(255) NULL,
  `address` LONGTEXT NULL,
  `currency` VARCHAR(255) NOT NULL DEFAULT '₹',
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `schools_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schools` (`id`, `name`, `code`, `logo`, `email`, `phone`, `address`, `currency`, `status`, `created_at`, `updated_at`) VALUES
(1, 'YUG INTERNATIONAL SCHOOL', 'YIS-2026', NULL, 'info@yugschool.com', '+91 98765 43210', 'Plot 42, Institutional Area, Knowledge Park', '₹', 'active', '2026-11-04 16:55:14', '2026-11-04 16:55:14');

-- --------------------------------------------------------
-- Table structure for `sections`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `sections`;
CREATE TABLE `sections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `capacity` BIGINT NOT NULL DEFAULT 40,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `in_charge_teacher_id` BIGINT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sections_class_name_unique` (`class_id`, `name`),
  CONSTRAINT `fk_sections_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sections` (`id`, `class_id`, `name`, `capacity`, `created_at`, `updated_at`, `in_charge_teacher_id`) VALUES
(1, 1, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(2, 1, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(3, 2, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(4, 2, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(5, 3, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(6, 3, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(7, 4, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(8, 4, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(9, 5, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(10, 5, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(11, 6, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(12, 6, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(13, 7, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(14, 7, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(15, 8, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(16, 8, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(17, 9, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(18, 9, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(19, 10, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(20, 10, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(21, 11, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(22, 11, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(23, 12, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(24, 12, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(25, 13, 'Section A', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(26, 13, 'Section B', 40, '2026-11-04 16:55:14', '2026-11-04 16:55:14', NULL),
(27, 1, 'A', 40, '2026-11-05 05:16:42', '2026-11-05 05:16:42', NULL),
(28, 1, 'B', 40, '2026-11-05 05:16:42', '2026-11-05 05:16:42', NULL),
(53, 14, 'A', 40, '2026-11-05 05:16:43', '2026-11-05 05:16:43', NULL),
(54, 14, 'B', 40, '2026-11-05 05:16:43', '2026-11-05 05:16:43', NULL),
(55, 15, 'A', 40, '2026-11-05 05:16:43', '2026-11-05 05:16:43', NULL),
(56, 15, 'B', 40, '2026-11-05 05:16:43', '2026-11-05 05:16:43', NULL),
(58, 1, 'C', 35, '2026-11-05 05:31:41', '2026-11-05 05:31:41', NULL),
(73, 24, 'A', 40, '2026-11-05 07:20:14', '2026-11-05 07:20:14', NULL);

-- --------------------------------------------------------
-- Table structure for `site_contents`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `site_contents`;
CREATE TABLE `site_contents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group` VARCHAR(255) NOT NULL,
  `value` LONGTEXT NOT NULL,
  `updated_by` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_contents_group_unique` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `site_contents` (`id`, `group`, `value`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'pages', '{"home":{"welcome":{"eyebrow":"Welcome to IDPS","quote":"Every child who walks through our gates is a story waiting to unfold. At IDPS Bachhol, we help that story begin with curiosity, confidence and good values.","show_signature":true},"about":{"eyebrow":"About School","title":"A Place Where Learning {Feels Like Home}","badge_title":"Nursery to Class VIII","badge_text":"Co-educational School","features":[{"icon":"fa-book-open","label":"Strong Academic Foundation"},{"icon":"fa-heart","label":"Values-Based Education"},{"icon":"fa-person-running","label":"Sports & Activities"},{"icon":"fa-shield-halved","label":"Safe Campus"}],"btn_label":"Discover More","btn_link":"\\/site\\/about-us","link_label":"Principal\'s Message","link_url":"\\/site\\/about-us#principal"},"why":{"eyebrow":"Why Choose Us","title":"Reasons Parents {Trust Us}","text":"We combine caring teachers, joyful learning and a safe environment so every child can thrive."},"academics":{"eyebrow":"Academics Overview","title":"Learning at {Every Stage}","text":"Age-appropriate programmes that build strong foundations from the very first day of school.","link_label":"Learn more"},"facilities":{"eyebrow":"Facilities","title":"Everything Your Child {Needs}"},"admission_cta":{"badge":"Admissions Open 2027-28","title":"Give Your Child the {Best Start} in Life","text":"Admissions are now open from Nursery to Class VIII. Seats are limited \\u2014 enquire today and book a campus visit.","btn1_label":"Apply Online","btn1_link":"\\/site\\/admissions#apply","btn2_label":"Admission Process","btn2_link":"\\/site\\/admissions#procedure","card_title":"Why enrol with us?","points":["Simple, transparent admission process","Caring teachers & personal attention","Activity-based, joyful learning","Safe campus & transport facility","Sports, arts and cultural activities"]},"news":{"eyebrow":"Latest News & Events","title":"What\'s Happening at {IDPS}","btn_label":"View All","events_title":"Upcoming Events","count":2},"testimonials":{"eyebrow":"Testimonials","title":"What {Parents} Say"},"gallery":{"eyebrow":"Photo Gallery","title":"Moments We {Cherish}","count":8,"btn_label":"View Full Gallery"}},"about":{"hero":{"title":"About Us","text":"Get to know our school, our journey, our purpose and the people who make IDPS Bachhol a second home for every child.","image":"https:\\/\\/images.unsplash.com\\/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=1920&q=70"},"intro":{"eyebrow":"School Introduction","title":"Nurturing Young Minds with {Care}","badge_title":"Est. [Year]","badge_text":"Serving Bachhol","image":"https:\\/\\/images.unsplash.com\\/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=900&q=70","image2":"https:\\/\\/images.unsplash.com\\/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=900&q=70","points":["Nursery to Class VIII","Co-educational","[Board \\/ Affiliation]","Activity-based learning","Experienced teachers","Safe & caring campus"],"btn_label":"Admissions 2027-28","btn_link":"\\/site\\/admissions"},"history":{"eyebrow":"Our History","title":"Our {Journey} So Far","text":"From humble beginnings to a growing school community \\u2014 milestones that shaped who we are."},"vision":{"eyebrow":"Vision & Mission","title":"What {Guides} Us","vision_title":"Our Vision","mission_title":"Our Mission"},"values":{"eyebrow":"Core Values","title":"Values We {Live By}"},"principal":{"eyebrow":"Principal\'s Message","heading":"Learning That {Lasts} a Lifetime"},"chairman":{"eyebrow":"Chairman\'s Message","heading":"Building a {Brighter} Tomorrow"},"faculty":{"eyebrow":"Our Faculty","title":"Meet Our {Teachers}","text":"Dedicated, trained and caring educators who guide every child with patience and passion."}},"academics":{"hero":{"title":"Academics","text":"Age-appropriate, activity-based learning from Nursery to Class VIII that builds strong concepts and confident learners.","image":"https:\\/\\/images.unsplash.com\\/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=1920&q=70"},"levels":{"eyebrow":"Our Programmes","title":"Three Stages of {Learning}","btn_prefix":"Enquire for","image_pre-primary":"https:\\/\\/images.unsplash.com\\/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=1100&q=70","image_primary":"https:\\/\\/images.unsplash.com\\/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=1100&q=70","image_upper-primary":"https:\\/\\/images.unsplash.com\\/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1100&q=70"},"methodology":{"eyebrow":"Teaching Methodology","title":"How We {Teach}","text":"Children learn best when they are curious, involved and supported. Our classrooms are built around that idea."},"curriculum":{"eyebrow":"Curriculum","title":"A Balanced {Curriculum}","text":"Our curriculum follows [Board \\/ Affiliation] guidelines, enriched with activities, projects and life skills."},"assessment":{"eyebrow":"Assessment & Examination","title":"Tracking {Progress}, Not Just Marks","text":"A stress-free, continuous assessment approach that helps every child improve steadily.","note":"Pre-primary children are assessed through observation, activities and portfolios \\u2014 there are no formal written examinations at this stage."}},"admissions":{"hero":{"title":"Admissions","text":"Join the IDPS family! Admissions are open for Session 2027-28 from Nursery to Class VIII.","image":"https:\\/\\/images.unsplash.com\\/photo-1427504494785-3a9ca7044f45?auto=format&fit=crop&w=1920&q=70"},"open":{"badge":"Admission Open 2027-28","title":"Begin Your Child\'s {Journey} With Us","stamp":"ADMISSIONS OPEN 2027-28","text":"We welcome applications for Nursery to Class VIII. Our admission process is simple, transparent and parent-friendly. Visit us, meet our teachers and see the campus for yourself.","image":"https:\\/\\/images.unsplash.com\\/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=1100&q=70","btn1_label":"Apply Online","btn2_label":"Call Admissions"},"procedure":{"eyebrow":"Admission Procedure","title":"Five Simple {Steps}"},"eligibility":{"eyebrow":"Eligibility & Age Criteria","title":"Who Can {Apply}","note":"Age is calculated as on 31st March of the admission year and follows applicable government \\/ board norms. Please confirm with the school office."},"documents":{"eyebrow":"Required Documents","title":"Keep These {Ready}"},"fees":{"eyebrow":"Fee Structure","title":"Transparent {Fees}","text":"Fee structure for Session 2027-28.","col_class":"Class","col_admission":"Admission Fee (one-time)","col_monthly":"Tuition Fee (monthly)","col_annual":"Annual Charges"},"apply":{"eyebrow":"Online Enquiry \\/ Apply Now","title":"Start Your {Application}","text":"Fill in this short form and our admissions team will call you to guide you through the next steps and schedule a campus visit.","points":["Takes less than 2 minutes","Our team responds on working days","No payment required to enquire"],"form_title":"Admission Enquiry Form","helpdesk_title":"Admission Helpdesk"},"faq":{"eyebrow":"FAQs","title":"Frequently Asked {Questions}"}},"facilities":{"hero":{"title":"Facilities","text":"A safe, clean and stimulating campus designed to help every child learn, play and grow.","image":"https:\\/\\/images.unsplash.com\\/photo-1577896851231-70ef18881754?auto=format&fit=crop&w=1920&q=70"},"overview":{"eyebrow":"Our Campus","title":"Facilities at a {Glance}","item_label":"Facility"}},"student_life":{"hero":{"title":"Student Life","text":"Learning goes far beyond textbooks \\u2014 discover the activities, events and celebrations that make school days memorable.","image":"https:\\/\\/images.unsplash.com\\/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=1920&q=70"},"overview":{"eyebrow":"Beyond the Classroom","title":"A Joyful {School Life}","text":"Every child has a talent. Our activities help them find it, build it and shine."},"achievements":{"eyebrow":"Student Achievements","title":"Our {Stars} Shine Bright","text":"We celebrate every milestone \\u2014 in the classroom, on the field and on stage.","btn_label":"See Our Gallery","btn_link":"\\/site\\/gallery"}},"gallery":{"hero":{"title":"Gallery","text":"Glimpses of everyday learning, celebrations, sports and special moments at IDPS Bachhol.","image":"https:\\/\\/images.unsplash.com\\/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=1920&q=70"},"photos":{"eyebrow":"Photo Gallery","title":"Campus, Classroom, Events & {Sports}","all_label":"All Photos"},"videos":{"eyebrow":"Video Gallery","title":"Watch Us in {Action}","soon_label":"Video coming soon"}},"news":{"hero":{"title":"News & Events","text":"Stay updated with the latest happenings, upcoming events, announcements, holidays and examination notices.","image":"https:\\/\\/images.unsplash.com\\/photo-1497486751825-1233686d5d80?auto=format&fit=crop&w=1920&q=70"},"news":{"eyebrow":"School News","title":"Latest from {Campus}"},"events":{"eyebrow":"Upcoming Events","title":"Mark Your {Calendar}","empty":"No upcoming events right now. Please check back soon."},"announcements":{"eyebrow":"Announcements","title":"Notice {Board}","board_title":"Latest Notices"},"holidays":{"eyebrow":"Holidays","title":"Holiday {List}","board_title":"Upcoming Holidays","note":"Holidays are subject to change as per government notifications. The school will inform parents of any changes."},"exams":{"eyebrow":"Examination Notices","title":"Exam {Updates}","board_title":"Examination Notices"}},"disclosure":{"hero":{"title":"Mandatory Disclosure","text":"Public information about the school\'s recognition, certificates, infrastructure and staff, shared in the interest of transparency.","image":"https:\\/\\/images.unsplash.com\\/photo-1524178232363-1fb2b075b655?auto=format&fit=crop&w=1920&q=70"},"titles":{"recognition":"Recognition Details","certificates":"School Certificates","udise":"UDISE+ Details","infrastructure":"Infrastructure Details","teachers":"Teacher Details","other":"Other Applicable Documents"},"note":"Certified copies of documents are available for inspection at the school office during working hours."},"contact":{"hero":{"title":"Contact Us","text":"We\'re here to help. Reach out with any question, or visit us to see the campus in person.","image":"https:\\/\\/images.unsplash.com\\/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1920&q=70"},"info":{"address_title":"Address","phone_title":"Phone","email_title":"Email","hours_title":"Office Hours","closed_note":"Sunday closed"},"form":{"eyebrow":"Contact Form","title":"Send Us a {Message}","text":"Have a question about academics, transport, fees or anything else? Write to us and we\'ll get back to you.","image":"https:\\/\\/images.unsplash.com\\/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=1200&q=70","form_title":"Get in Touch"},"map":{"eyebrow":"Google Map","title":"Find Us in {Bachhol}"},"enquiry":{"eyebrow":"Admission Enquiry","title":"Looking for {Admission}?","text":"Admissions are open for Session 2027-28. Share a few details and our admissions team will call you back.","points":["Nursery to Class VIII","Campus visits Monday \\u2013 Saturday","Guidance on documents & fees"],"btn_label":"Admission Details","btn_link":"\\/site\\/admissions","form_title":"Admission Enquiry"}}}', 1, '2026-12-01 12:24:08', '2026-12-01 12:24:24'),
(2, 'why_choose', '[{"icon":"fa-user-graduate","title":"Caring, Qualified Teachers","text":"Trained educators who know every child by name and guide them with patience."},{"icon":"fa-shapes","title":"Activity-Based Learning","text":"Concepts taught through play, projects, experiments and real-life examples."},{"icon":"fa-users-viewfinder","title":"Personal Attention","text":"Balanced class sizes so each student is seen, heard and supported."},{"icon":"fa-shield-heart","title":"Safe & Secure Campus","text":"Supervised premises, CCTV-monitored areas and a child-protection first approach."},{"icon":"fa-computer","title":"Computer Education","text":"Early digital literacy with age-appropriate computer classes."},{"icon":"fa-hand-holding-heart","title":"Values & Discipline","text":"Respect, honesty and responsibility woven into everyday school life."}]', 1, '2026-12-01 12:24:08', '2026-12-01 12:24:24'),
(3, 'visibility', '{"home":{"why":true,"stats":true},"nav":{"about":true,"academics":true,"admissions":true,"facilities":true,"student-life":true,"gallery":true,"news":true,"disclosure":true,"contact":true},"about":{"faculty":true}}', 1, '2026-12-01 12:24:08', '2026-12-01 14:20:02'),
(4, 'stats', '[{"value":"200","suffix":"+","label":"Students Enrolled","icon":"fa-children"},{"value":"15","suffix":"+","label":"Qualified Teachers","icon":"fa-chalkboard-user"},{"value":"18","suffix":"","label":"Classrooms","icon":"fa-school"},{"value":"5","suffix":"+","label":"Years of Service","icon":"fa-award"}]', 1, '2026-12-01 12:25:44', '2026-12-01 12:38:03'),
(5, 'school', '{"short_name":"IDPS Bachhol","full_name":"[Full School Name], Bachhol","tagline":"Learning with Values, Growing with Confidence","established":"[Year]","board":"[Board \\/ Affiliation]","classes":"Nursery to Class VIII","address":"[Street \\/ Landmark], Bachhol, [District], [State] \\u2013 [PIN]","phone":"[+91 00000 00000]","phone_alt":"[+91 00000 00000]","email":"[info@school-domain]","admission_email":"[admissions@school-domain]","hours":"Mon \\u2013 Sat \\u00b7 8:00 AM \\u2013 2:00 PM","office_hours":"Mon \\u2013 Sat \\u00b7 8:00 AM \\u2013 3:00 PM","map_embed":"https:\\/\\/www.google.com\\/maps?q=Bachhol&output=embed","session":"2027-28","logo":"","favicon":"","social":{"facebook":"#","instagram":"#","youtube":"#","whatsapp":"#"}}', 1, '2026-12-01 12:44:50', '2026-12-01 12:44:50'),
(6, 'site', '{"meta_description":"IDPS Bachhol \\u2014 a caring co-educational school from Nursery to Class VIII. Admissions open.","ticker_label":"Updates","header_cta_label":"","header_cta_link":"","show_erp_login":false,"erp_login_label":"ERP Login","footer_about":"A caring school community nurturing curious, confident and kind learners.","footer_links_title":"Quick Links","footer_info_title":"Information","footer_contact_title":"Get in Touch","copyright":"All rights reserved.","show_preloader":true,"show_whatsapp":true,"show_call":true,"whatsapp_label":"Chat on WhatsApp","call_label":"Call the School"}', 1, '2026-12-01 12:45:10', '2026-12-01 12:45:38'),
(7, 'nav', '{"home":"Home","about":"About Us","academics":"Academics","admissions":"Admissions","facilities":"Facilities","student-life":"Student Life","gallery":"Gallery","news":"News & Events","disclosure":"Disclosure","contact":"Contact"}', 1, '2026-12-01 12:45:10', '2026-12-01 12:45:10'),
(8, 'about', '{"intro":"IDPS Bachhol is a co-educational school offering education from Nursery to Class VIII. We believe every child is unique and deserves a safe, joyful and inspiring place to learn. Our dedicated teachers combine strong academics with activities, sports and values so that children grow into confident, responsible and kind individuals.","history":[{"year":"[Year]","title":"Foundation","text":"[How and why the school was founded \\u2014 replace with the school\'s real history.]"},{"year":"[Year]","title":"Growth","text":"[Key expansion \\u2014 new classes, building or facilities.]"},{"year":"[Year]","title":"Recognition","text":"[Recognition \\/ affiliation milestone.]"},{"year":"Today","title":"Moving Forward","text":"Continuing to grow with modern teaching methods while staying rooted in values."}],"vision":"To be a centre of quality education in our region where every child discovers their potential and grows into a confident, compassionate and responsible citizen.","mission":["Provide a safe, inclusive and joyful learning environment.","Build strong foundations in language, mathematics and science.","Encourage curiosity, creativity and critical thinking.","Nurture moral values, discipline and respect for all.","Partner with parents for every child\'s holistic development."],"values":[{"icon":"fa-heart","title":"Respect","text":"For every person, culture and opinion."},{"icon":"fa-scale-balanced","title":"Integrity","text":"Honesty in words and actions."},{"icon":"fa-fire","title":"Excellence","text":"Doing our best, every day."},{"icon":"fa-hands-holding-child","title":"Care","text":"Kindness and empathy for all."},{"icon":"fa-person-running","title":"Discipline","text":"Responsibility and self-control."},{"icon":"fa-earth-asia","title":"Responsibility","text":"Towards society and nature."}],"principal":{"name":"[Principal Name]","title":"Principal","message":"[Replace with the Principal\'s message.] At IDPS Bachhol, our aim is to make learning meaningful and joyful. We focus on building strong concepts, good habits and positive values in every child. Together with parents, we strive to give our students the confidence to dream big and the skills to achieve their goals."},"chairman":{"name":"[Chairman Name]","title":"Chairman","message":"[Replace with the Chairman\'s message.] Our school was founded with the belief that quality education should be accessible to every child in our community. We are committed to providing the facilities, teachers and environment our children deserve."},"faculty":[{"name":"Manish khanna","role":"Pre-Primary Coordinator","qual":"B-tech","photo":"uploads\\/site\\/20261201-cUxU0Kk22TpK3B3p.jpg"},{"name":"[Teacher Name]","role":"Primary Teacher \\u2013 English","qual":"[Qualification]","photo":""},{"name":"[Teacher Name]","role":"Mathematics Teacher","qual":"[Qualification]","photo":""},{"name":"[Teacher Name]","role":"Science Teacher","qual":"[Qualification]","photo":""},{"name":"[Teacher Name]","role":"Computer Teacher","qual":"[Qualification]","photo":""},{"name":"[Teacher Name]","role":"Physical Education","qual":"[Qualification]","photo":""},{"name":"[Teacher Name]","role":"Hindi Teacher","qual":"[Qualification]","photo":""},{"name":"[Teacher Name]","role":"Art & Music","qual":"[Qualification]","photo":""}]}', 1, '2026-12-01 14:20:02', '2026-12-01 14:20:14');

-- --------------------------------------------------------
-- Table structure for `staff`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `employee_id` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(255) NOT NULL,
  `last_name` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `phone` VARCHAR(255) NULL,
  `designation` VARCHAR(255) NOT NULL,
  `department` VARCHAR(255) NULL,
  `qualification` VARCHAR(255) NULL,
  `joining_date` DATE NULL,
  `basic_salary` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `dob` DATE NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_employee_id_unique` (`employee_id`),
  CONSTRAINT `fk_staff_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_staff_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `staff_attendances`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff_attendances`;
CREATE TABLE `staff_attendances` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `staff_id` BIGINT UNSIGNED NOT NULL,
  `date` DATE NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'P',
  `in_time` TIME NULL,
  `out_time` TIME NULL,
  `remarks` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_staff_attendances_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_attendances_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `staff_leaves`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff_leaves`;
CREATE TABLE `staff_leaves` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `staff_id` BIGINT UNSIGNED NOT NULL,
  `leave_type_id` BIGINT UNSIGNED NOT NULL,
  `from_date` DATE NOT NULL,
  `to_date` DATE NOT NULL,
  `days_count` BIGINT NOT NULL DEFAULT 1,
  `reason` LONGTEXT NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `admin_remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_staff_leaves_leave_type_id` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_leaves_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_leaves_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `staff_loans`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff_loans`;
CREATE TABLE `staff_loans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `staff_id` BIGINT UNSIGNED NOT NULL,
  `loan_amount` DECIMAL(16,4) NOT NULL,
  `term_months` BIGINT NOT NULL DEFAULT 12,
  `monthly_emi` DECIMAL(16,4) NOT NULL,
  `amount_repaid` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `remaining_balance` DECIMAL(16,4) NOT NULL,
  `disbursed_date` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Pending',
  `reason` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_staff_loans_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_loans_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `staff_payslips`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff_payslips`;
CREATE TABLE `staff_payslips` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `payroll_id` BIGINT UNSIGNED NOT NULL,
  `staff_id` BIGINT UNSIGNED NOT NULL,
  `basic_salary` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `allowances` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `deductions` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `net_salary` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Generated',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_staff_payslips_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_payslips_payroll_id` FOREIGN KEY (`payroll_id`) REFERENCES `payrolls` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_payslips_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `staff_salaries`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `staff_salaries`;
CREATE TABLE `staff_salaries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL DEFAULT 1,
  `staff_id` BIGINT UNSIGNED NOT NULL,
  `salary_template_id` BIGINT UNSIGNED NULL,
  `basic_salary` DECIMAL(16,4) NOT NULL DEFAULT 30000,
  `total_allowances` DECIMAL(16,4) NOT NULL DEFAULT 12500,
  `total_deductions` DECIMAL(16,4) NOT NULL DEFAULT 2500,
  `net_salary` DECIMAL(16,4) NOT NULL DEFAULT 40000,
  `payment_method` VARCHAR(255) NOT NULL DEFAULT 'Bank Transfer',
  `bank_name` VARCHAR(255) NULL,
  `bank_account_no` VARCHAR(255) NULL,
  `ifsc_code` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_staff_salaries_salary_template_id` FOREIGN KEY (`salary_template_id`) REFERENCES `salary_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_staff_salaries_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_staff_salaries_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_behavior_records`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_behavior_records`;
CREATE TABLE `student_behavior_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Positive',
  `title` VARCHAR(255) NOT NULL,
  `points` BIGINT NOT NULL DEFAULT 0,
  `date` DATE NOT NULL,
  `reported_by` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_student_behavior_records_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_behavior_records_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_categories`;
CREATE TABLE `student_categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_categories_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_student_categories_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `student_categories` (`id`, `school_id`, `name`, `code`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'General', 'GEN', 'Unreserved general merit category', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(2, 1, 'OBC (Other Backward Class)', 'OBC', 'Non-creamy layer state quota', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(3, 1, 'SC (Scheduled Caste)', 'SC', 'Affirmative action schedule', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(4, 1, 'ST (Scheduled Tribe)', 'ST', 'Tribal welfare allocation', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(5, 1, 'EWS (Economically Weaker)', 'EWS', 'RTE 25% economically weaker category', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(6, 1, 'Staff Ward Quota', 'STAFF', 'Children of full-time teaching and admin staff', '2026-11-05 04:56:55', '2026-11-05 04:56:55');

-- --------------------------------------------------------
-- Table structure for `student_documents`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_documents`;
CREATE TABLE `student_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_size` BIGINT NULL,
  `file_type` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_student_documents_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_electives`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_electives`;
CREATE TABLE `student_electives` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `section_id` BIGINT UNSIGNED NULL,
  `subject_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `elective_roster_index` (`session_id`, `class_id`, `section_id`, `subject_id`),
  UNIQUE KEY `student_session_elective_unique` (`student_id`, `session_id`, `subject_id`),
  CONSTRAINT `fk_student_electives_subject_id` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_electives_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_student_electives_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_electives_session_id` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_electives_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_enrollments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_enrollments`;
CREATE TABLE `student_enrollments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `session_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `section_id` BIGINT UNSIGNED NOT NULL,
  `enrolled_at` DATE NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_session_unique` (`student_id`, `session_id`),
  CONSTRAINT `fk_student_enrollments_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_enrollments_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_enrollments_session_id` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_enrollments_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_exam_remarks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_exam_remarks`;
CREATE TABLE `student_exam_remarks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_id` BIGINT NOT NULL,
  `exam_id` BIGINT NOT NULL,
  `class_teacher_remarks` LONGTEXT NULL,
  `principal_remarks` LONGTEXT NULL,
  `attendance_percentage` DECIMAL(16,4) NULL,
  `conduct` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ser_school_student_exam_unique` (`school_id`, `student_id`, `exam_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_exits`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_exits`;
CREATE TABLE `student_exits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `tc_number` VARCHAR(255) NOT NULL,
  `reason` VARCHAR(255) NOT NULL DEFAULT 'Parent Relocation',
  `exit_date` DATE NOT NULL,
  `certificate_printed` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'TC Issued',
  `remarks` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_exits_tc_number_unique` (`tc_number`),
  CONSTRAINT `fk_student_exits_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_exits_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_fee_allocations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_fee_allocations`;
CREATE TABLE `student_fee_allocations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `fee_master_id` BIGINT UNSIGNED NOT NULL,
  `discount_amount` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `final_amount` DECIMAL(16,4) NOT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'unpaid',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `paid_amount` DECIMAL(10,2) NULL DEFAULT 0.00,
  `needs_review` TINYINT(1) NULL DEFAULT 0,
  `fee_discount_id` BIGINT NULL,
  `fine_assessed` DECIMAL(10,2) NULL DEFAULT 0.00,
  `fine_paid` DECIMAL(10,2) NULL DEFAULT 0.00,
  `fine_waived` DECIMAL(10,2) NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sfa_student_master_unique` (`student_id`, `fee_master_id`),
  CONSTRAINT `fk_student_fee_allocations_fee_master_id` FOREIGN KEY (`fee_master_id`) REFERENCES `fee_masters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_fee_allocations_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `student_houses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_houses`;
CREATE TABLE `student_houses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `color` VARCHAR(255) NULL,
  `code` VARCHAR(255) NULL,
  `captain` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_houses_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_student_houses_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `student_houses` (`id`, `school_id`, `name`, `color`, `code`, `captain`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, 'Red Tigers', '#ef4444', 'RED', 'Arjun Verma', 'Courage and Leadership in sports', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(2, 1, 'Blue Falcons', '#3b82f6', 'BLUE', 'Ananya Roy', 'Wisdom and Innovation in academics', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(3, 1, 'Green Cheetahs', '#10b981', 'GREEN', 'Rohan Gupta', 'Agility, Speed and Environmental care', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(4, 1, 'Yellow Eagles', '#f59e0b', 'YELLOW', 'Pooja Sharma', 'Vision and Excellence in cultural arts', '2026-11-05 04:49:24', '2026-11-05 04:49:24'),
(5, 1, 'Golden Lions', '#eab308', 'GLD', 'Vikram Rathore', 'Courage and Leadership', '2026-11-05 04:56:55', '2026-11-05 04:56:55');

-- --------------------------------------------------------
-- Table structure for `students`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `admission_no` VARCHAR(255) NOT NULL,
  `roll_no` VARCHAR(255) NULL,
  `first_name` VARCHAR(255) NOT NULL,
  `last_name` VARCHAR(255) NULL,
  `gender` VARCHAR(255) NOT NULL DEFAULT 'Male',
  `dob` DATE NULL,
  `blood_group` VARCHAR(255) NULL,
  `admission_date` DATE NULL,
  `photo` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `house_id` BIGINT NULL,
  `category_id` BIGINT NULL,
  `religion` VARCHAR(255) NULL,
  `height` DECIMAL(16,4) NULL,
  `weight` DECIMAL(16,4) NULL,
  `allergies` VARCHAR(255) NULL,
  `medical_alerts` LONGTEXT NULL,
  `deleted_at` DATETIME NULL,
  `deleted_reason` VARCHAR(255) NULL,
  `deleted_by` VARCHAR(255) NULL,
  `middle_name` VARCHAR(255) NULL,
  `national_id_number` VARCHAR(255) NULL,
  `mother_tongue` VARCHAR(255) NULL,
  `place_of_birth` VARCHAR(255) NULL,
  `nationality` VARCHAR(255) NULL DEFAULT 'Indian',
  `student_phone` VARCHAR(255) NULL,
  `student_email` VARCHAR(255) NULL,
  `previous_school_details` LONGTEXT NULL,
  `opening_due_balance` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `bank_name` VARCHAR(255) NULL,
  `bank_account_no` VARCHAR(255) NULL,
  `ifsc_code` VARCHAR(255) NULL,
  `current_address` LONGTEXT NULL,
  `permanent_address` LONGTEXT NULL,
  `custom_fields` LONGTEXT NULL,
  `anonymized_at` DATETIME NULL,
  `anonymized_by` BIGINT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `students_admission_no_unique` (`admission_no`),
  CONSTRAINT `fk_students_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `study_classworks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `study_classworks`;
CREATE TABLE `study_classworks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `school_class_id` BIGINT NOT NULL,
  `section_id` BIGINT NULL,
  `subject_id` BIGINT NOT NULL,
  `staff_id` BIGINT NULL,
  `date` DATE NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'Classwork',
  `topic` VARCHAR(255) NOT NULL,
  `content` LONGTEXT NULL,
  `file_path` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `study_homework_submissions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `study_homework_submissions`;
CREATE TABLE `study_homework_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `homework_id` BIGINT NOT NULL,
  `student_id` BIGINT NOT NULL,
  `submitted_at` DATETIME NULL,
  `file_path` VARCHAR(255) NULL,
  `file_name` VARCHAR(255) NULL,
  `marks` DECIMAL(16,4) NULL,
  `remarks` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Submitted',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `study_homeworks`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `study_homeworks`;
CREATE TABLE `study_homeworks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `school_class_id` BIGINT NOT NULL,
  `section_id` BIGINT NULL,
  `subject_id` BIGINT NOT NULL,
  `staff_id` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `due_date` DATE NOT NULL,
  `study_material_id` BIGINT NULL,
  `file_path` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `study_materials`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `study_materials`;
CREATE TABLE `study_materials` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `school_class_id` BIGINT NOT NULL,
  `subject_id` BIGINT NOT NULL,
  `syllabus_id` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'file',
  `file_path` VARCHAR(255) NULL,
  `file_name` VARCHAR(255) NULL,
  `file_size` VARCHAR(255) NULL,
  `content_link` VARCHAR(255) NULL,
  `staff_id` BIGINT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `study_syllabuses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `study_syllabuses`;
CREATE TABLE `study_syllabuses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `school_class_id` BIGINT NOT NULL,
  `subject_id` BIGINT NOT NULL,
  `parent_id` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `order_no` BIGINT NOT NULL DEFAULT 0,
  `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `subjects`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `subjects`;
CREATE TABLE `subjects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(255) NULL,
  `type` VARCHAR(255) NOT NULL DEFAULT 'THEORY',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `group` VARCHAR(255) NOT NULL DEFAULT 'General',
  `is_elective` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subjects_school_code_unique` (`school_id`, `code`),
  CONSTRAINT `fk_subjects_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `subjects` (`id`, `school_id`, `name`, `code`, `type`, `created_at`, `updated_at`, `group`, `is_elective`) VALUES
(1, 1, 'Mathematics', 'MATH-101', 'THEORY', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(2, 1, 'Science & Physics', 'SCI-102', 'THEORY', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(3, 1, 'English Language & Lit', 'ENG-103', 'THEORY', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(4, 1, 'Social Studies & Civics', 'SST-104', 'THEORY', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(5, 1, 'Hindi Sahitya', 'HIN-105', 'THEORY', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(6, 1, 'Computer Applications', 'CS-106', 'PRACTICAL', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(7, 1, 'Physical & Sports Ed', 'PE-107', 'PRACTICAL', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(8, 1, 'Art & Design', 'ART-108', 'PRACTICAL', '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'General', 0),
(9, 1, 'English Language & Literature', 'ENG-101', 'theory', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Languages', 0),
(10, 1, 'Hindi Sahitya & Vyakaran', 'HIN-102', 'theory', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Languages', 0),
(11, 1, 'Sanskrit / French', 'ELE-LAN', 'theory', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Languages', 1),
(12, 1, 'Mathematics & Numerical Logic', 'MATH-103', 'theory', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Science & Math', 0),
(13, 1, 'General Science & Environment', 'SCI-104', 'theory', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Science & Math', 0),
(14, 1, 'Physics Laboratory & Theory', 'PHY-105', 'practical', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Science & Math', 0),
(15, 1, 'Chemistry Laboratory & Reactions', 'CHEM-106', 'practical', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Science & Math', 0),
(16, 1, 'Biology & Botany Dissection', 'BIO-107', 'practical', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Science & Math', 0),
(17, 1, 'Social Science & History', 'SST-108', 'theory', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Social Studies', 0),
(18, 1, 'Computer Applications & AI', 'CS-109', 'practical', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Vocational', 1),
(19, 1, 'Physical Health & Yoga', 'PE-110', 'practical', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Sports', 0),
(20, 1, 'Creative Arts & Music', 'ART-111', 'practical', '2026-11-05 05:16:43', '2026-11-05 05:17:15', 'Cultural', 1),
(21, 1, 'Robotics & AI', 'ROB-101', 'Both', '2026-11-05 05:31:42', '2026-11-05 05:31:42', 'Vocational & Arts', 1);

-- --------------------------------------------------------
-- Table structure for `survey_answers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `survey_answers`;
CREATE TABLE `survey_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `response_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `answer_text` LONGTEXT NULL,
  `numeric_value` DECIMAL(16,4) NULL,
  `choice_values` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_survey_answers_question_id` FOREIGN KEY (`question_id`) REFERENCES `survey_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_survey_answers_response_id` FOREIGN KEY (`response_id`) REFERENCES `survey_responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `survey_questions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `survey_questions`;
CREATE TABLE `survey_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `survey_id` BIGINT UNSIGNED NOT NULL,
  `order_num` BIGINT NOT NULL DEFAULT 1,
  `question_text` LONGTEXT NOT NULL,
  `question_type` VARCHAR(255) NOT NULL DEFAULT 'rating_scale',
  `scale_min` BIGINT NOT NULL DEFAULT 1,
  `scale_max` BIGINT NOT NULL DEFAULT 5,
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `options` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_survey_questions_survey_id` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `survey_questions` (`id`, `survey_id`, `order_num`, `question_text`, `question_type`, `scale_min`, `scale_max`, `is_required`, `options`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Overall, how satisfied are you with the school?', 'rating_scale', 1, 5, 1, NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(2, 1, 2, 'How satisfied are you with the quality of teaching?', 'rating_scale', 1, 5, 1, NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(3, 1, 3, 'How satisfied are you with communication from the school?', 'rating_scale', 1, 5, 1, NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(4, 1, 4, 'How likely are you to recommend the school to other parents?', 'nps_score', 0, 10, 1, NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(5, 1, 5, 'What is one thing we could do better?', 'paragraph', 1, 5, 1, NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56');

-- --------------------------------------------------------
-- Table structure for `survey_responses`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `survey_responses`;
CREATE TABLE `survey_responses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `survey_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT NULL,
  `student_id` BIGINT NULL,
  `respondent_name` VARCHAR(255) NULL,
  `respondent_role` VARCHAR(255) NULL,
  `device_ip` VARCHAR(255) NULL,
  `submitted_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_survey_responses_survey_id` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `surveys`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `surveys`;
CREATE TABLE `surveys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `academic_session_id` BIGINT NOT NULL DEFAULT 1,
  `created_by` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` LONGTEXT NULL,
  `slug` VARCHAR(255) NULL,
  `access_token` VARCHAR(255) NOT NULL,
  `kind` VARCHAR(255) NOT NULL DEFAULT 'survey',
  `status` VARCHAR(255) NOT NULL DEFAULT 'draft',
  `closes_at` DATETIME NULL,
  `recurrence_freq` VARCHAR(255) NULL,
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_resubmit` TINYINT(1) NOT NULL DEFAULT 0,
  `force_popup` TINYINT(1) NOT NULL DEFAULT 0,
  `one_per_device` TINYINT(1) NOT NULL DEFAULT 0,
  `audience_type` VARCHAR(255) NOT NULL DEFAULT 'all',
  `target_role_ids` LONGTEXT NULL,
  `target_class_ids` LONGTEXT NULL,
  `invited_count` BIGINT NOT NULL DEFAULT 0,
  `responses_count` BIGINT NOT NULL DEFAULT 0,
  `is_report_published` TINYINT(1) NOT NULL DEFAULT 0,
  `report_published_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surveys_access_token_unique` (`access_token`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `surveys` (`id`, `school_id`, `academic_session_id`, `created_by`, `title`, `description`, `slug`, `access_token`, `kind`, `status`, `closes_at`, `recurrence_freq`, `is_anonymous`, `allow_resubmit`, `force_popup`, `one_per_device`, `audience_type`, `target_role_ids`, `target_class_ids`, `invited_count`, `responses_count`, `is_report_published`, `report_published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'Parent Satisfaction Survey 2026', 'How happy are parents with teaching, communication and facilities.', 'parent-satisfaction-survey-2026-856', 'N3aX71EzzYKZf7WbXZbxOVkxjrJnu0aI', 'feedback_form', 'draft', '2027-01-01 12:16:56', NULL, 0, 0, 0, 0, 'all', NULL, NULL, 0, 0, 0, NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56');

-- --------------------------------------------------------
-- Table structure for `time_slots`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `time_slots`;
CREATE TABLE `time_slots` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `is_break` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `time_slots_school_name_unique` (`school_id`, `name`),
  CONSTRAINT `fk_time_slots_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `time_slots` (`id`, `school_id`, `name`, `start_time`, `end_time`, `is_break`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Morning Assembly & Prayer', '08:00:00', '08:20:00', 1, 1, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(2, 1, 'Period 1', '08:20:00', '09:05:00', 0, 2, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(3, 1, 'Period 2', '09:05:00', '09:50:00', 0, 3, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(4, 1, 'Recess / Fruit Break', '09:50:00', '10:05:00', 1, 4, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(5, 1, 'Period 3', '10:05:00', '10:50:00', 0, 5, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(6, 1, 'Period 4', '10:50:00', '11:35:00', 0, 6, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(7, 1, 'Lunch Break', '11:35:00', '12:15:00', 1, 7, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(8, 1, 'Period 5', '12:15:00', '01:00:00', 0, 8, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(9, 1, 'Period 6', '01:00:00', '01:45:00', 0, 9, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(10, 1, 'Period 7', '01:45:00', '02:30:00', 0, 10, '2026-11-05 05:16:43', '2026-11-05 05:17:15'),
(11, 1, 'Zero Period', '07:30', '08:00', 0, 0, '2026-11-05 05:31:43', '2026-11-05 05:31:43');

-- --------------------------------------------------------
-- Table structure for `timetables`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `timetables`;
CREATE TABLE `timetables` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NOT NULL,
  `section_id` BIGINT UNSIGNED NULL,
  `day_of_week` VARCHAR(255) NOT NULL,
  `time_slot_id` BIGINT UNSIGNED NOT NULL,
  `subject_id` BIGINT UNSIGNED NULL,
  `teacher_id` BIGINT UNSIGNED NULL,
  `room_number` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_timetables_teacher_id` FOREIGN KEY (`teacher_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_timetables_subject_id` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_timetables_time_slot_id` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_timetables_section_id` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_timetables_class_id` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_timetables_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_boarding_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_boarding_logs`;
CREATE TABLE `transport_boarding_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transport_route_id` BIGINT UNSIGNED NULL,
  `transport_vehicle_id` BIGINT UNSIGNED NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `transport_route_stop_id` BIGINT UNSIGNED NULL,
  `trip_type` VARCHAR(255) NOT NULL DEFAULT 'Pickup',
  `date` DATE NOT NULL,
  `time` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Boarded',
  `marked_by` VARCHAR(255) NOT NULL DEFAULT 'Driver',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_transport_boarding_logs_transport_route_stop_id` FOREIGN KEY (`transport_route_stop_id`) REFERENCES `transport_route_stops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_transport_boarding_logs_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transport_boarding_logs_transport_vehicle_id` FOREIGN KEY (`transport_vehicle_id`) REFERENCES `transport_vehicles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_transport_boarding_logs_transport_route_id` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_drivers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_drivers`;
CREATE TABLE `transport_drivers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `driver_id_code` VARCHAR(255) NULL,
  `phone` VARCHAR(255) NULL,
  `license_number` VARCHAR(255) NULL,
  `license_expiry` DATE NULL,
  `address` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `device_info` VARCHAR(255) NULL,
  `last_signed_in_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transport_drivers_driver_id_code_unique` (`driver_id_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_fee_settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_fee_settings`;
CREATE TABLE `transport_fee_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fee_type_id` BIGINT NULL,
  `fee_group_id` BIGINT NULL,
  `billing_months` BIGINT NOT NULL DEFAULT 10,
  `session_start_month` VARCHAR(255) NOT NULL DEFAULT 'April',
  `due_day_of_month` BIGINT NOT NULL DEFAULT 10,
  `auto_assign_on_route` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_route_schedules`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_route_schedules`;
CREATE TABLE `transport_route_schedules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transport_route_id` BIGINT UNSIGNED NOT NULL,
  `label` VARCHAR(255) NOT NULL,
  `direction` VARCHAR(255) NOT NULL DEFAULT 'Inbound',
  `start_time` VARCHAR(255) NULL,
  `end_time` VARCHAR(255) NULL,
  `days_of_week_json` LONGTEXT NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_transport_route_schedules_transport_route_id` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_route_stops`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_route_stops`;
CREATE TABLE `transport_route_stops` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transport_route_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(11,7) NULL,
  `longitude` DECIMAL(11,7) NULL,
  `fare` DECIMAL(16,4) NULL,
  `pickup_time` VARCHAR(255) NULL,
  `drop_time` VARCHAR(255) NULL,
  `order_sequence` BIGINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_transport_route_stops_transport_route_id` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_routes`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_routes`;
CREATE TABLE `transport_routes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `route_title` VARCHAR(255) NOT NULL,
  `vehicle_id` BIGINT NULL,
  `fare` DECIMAL(16,4) NOT NULL DEFAULT 0,
  `start_point` VARCHAR(255) NULL,
  `end_point` VARCHAR(255) NULL,
  `stops_json` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `name` VARCHAR(255) NULL,
  `description` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_student_assignments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_student_assignments`;
CREATE TABLE `transport_student_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `transport_route_id` BIGINT UNSIGNED NOT NULL,
  `transport_route_stop_id` BIGINT UNSIGNED NULL,
  `start_date` DATE NOT NULL,
  `stop_date` DATE NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `fee_status` VARCHAR(255) NOT NULL DEFAULT 'Paid',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_transport_student_assignments_transport_route_stop_id` FOREIGN KEY (`transport_route_stop_id`) REFERENCES `transport_route_stops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_transport_student_assignments_transport_route_id` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transport_student_assignments_student_id` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `transport_vehicles`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transport_vehicles`;
CREATE TABLE `transport_vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_no` VARCHAR(255) NOT NULL,
  `vehicle_model` VARCHAR(255) NULL,
  `seating_capacity` BIGINT NOT NULL DEFAULT 30,
  `driver_name` VARCHAR(255) NULL,
  `driver_phone` VARCHAR(255) NULL,
  `driver_license` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'Active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `driver_id` BIGINT NULL,
  `driver_password` VARCHAR(255) NULL,
  `gps_device_imei` VARCHAR(255) NULL,
  `api_token` VARCHAR(255) NULL,
  `tracking_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `note` LONGTEXT NULL,
  `current_latitude` DECIMAL(11,7) NULL,
  `current_longitude` DECIMAL(11,7) NULL,
  `speed` BIGINT NOT NULL DEFAULT 0,
  `last_ping` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `uploaded_marksheets`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `uploaded_marksheets`;
CREATE TABLE `uploaded_marksheets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT NOT NULL DEFAULT 1,
  `student_id` BIGINT NOT NULL,
  `exam_id` BIGINT NULL,
  `class_id` BIGINT NULL,
  `section_id` BIGINT NULL,
  `title` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `user_module_permissions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `user_module_permissions`;
CREATE TABLE `user_module_permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `module` VARCHAR(255) NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  `granted_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `user_module_permissions_module_index` (`module`),
  UNIQUE KEY `user_module_permissions_user_id_module_unique` (`user_id`, `module`),
  CONSTRAINT `fk_user_module_permissions_granted_by` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_user_module_permissions_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `email_verified_at` DATETIME NULL,
  `password` VARCHAR(255) NOT NULL,
  `remember_token` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `role` VARCHAR(255) NOT NULL DEFAULT 'SCHOOL_ADMIN',
  `school_id` BIGINT NULL,
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
  `module_access_mode` VARCHAR(255) NOT NULL DEFAULT 'inherit',
  `module_access_updated_at` DATETIME NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role`, `school_id`, `must_change_password`, `module_access_mode`, `module_access_updated_at`, `is_active`) VALUES
(1, 'School Admin', 'admin@yugschool.com', NULL, '$2y$10$FKEt0S3mZF/XbYnMm2Wsl.8wJA2ASKTSmtqMCyVhdUuNvc1m0ZajO', NULL, '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'SCHOOL_ADMIN', 1, 0, 'inherit', NULL, 1),
(2, 'Platform Owner', 'superadmin@multischoolerp.com', NULL, '$2y$10$QxuFKB8/2bpUMagkMfRJTOLIqPVd1FKAlrid7vQbqK2WV7.1U1Aoi', NULL, '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'SUPERADMIN', NULL, 0, 'inherit', NULL, 1),
(3, 'Sunita Sharma', 'teacher@yugschool.com', NULL, '$2y$10$MVwRexUdgrg6qswL6sCQL.lHsizwU/nQBHxge4fuo39Ob8S.HJs9K', NULL, '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'TEACHER', 1, 0, 'inherit', NULL, 1),
(4, 'Rajesh Verma', 'accountant@yugschool.com', NULL, '$2y$10$V5cmqwK2yiNDYp8TPb5DIOZlXfXcyZVjc.29RTmKKeInuJtBZhrKW', NULL, '2026-11-04 16:55:14', '2026-11-04 16:55:14', 'ACCOUNTANT', 1, 0, 'inherit', NULL, 1);

-- --------------------------------------------------------
-- Table structure for `visitors`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `visitors`;
CREATE TABLE `visitors` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(255) NOT NULL,
  `purpose` VARCHAR(255) NOT NULL,
  `person_to_meet` VARCHAR(255) NULL,
  `in_time` DATETIME NOT NULL,
  `out_time` DATETIME NULL,
  `id_card_number` VARCHAR(255) NULL,
  `status` VARCHAR(255) NOT NULL DEFAULT 'inside',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_visitors_school_id` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
