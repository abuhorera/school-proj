-- ============================================================================
-- IDPS Bachhol School ERP - Production Database Upgrade Script
-- Target Database: u960944779_school (Hostinger MySQL / MariaDB)
-- Safe & Idempotent: Checks INFORMATION_SCHEMA before altering existing tables.
-- ============================================================================

SET @db = DATABASE();

-- ----------------------------------------------------------------------------
-- Migration 1: 2026_12_07_000000_upgrade_cbse_term_marksheet_format
-- ----------------------------------------------------------------------------

-- schools.website
SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'schools' AND COLUMN_NAME = 'website';
SET @sql = IF(@c = 0, 'ALTER TABLE `schools` ADD COLUMN `website` VARCHAR(191) NULL AFTER `email`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- exams.term
SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exams' AND COLUMN_NAME = 'term';
SET @sql = IF(@c = 0, 'ALTER TABLE `exams` ADD COLUMN `term` VARCHAR(20) NULL AFTER `type`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- exam_schedules component max marks
SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_schedules' AND COLUMN_NAME = 'periodic_max';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_schedules` ADD COLUMN `periodic_max` DECIMAL(5,2) NULL AFTER `room_no`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_schedules' AND COLUMN_NAME = 'notebook_max';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_schedules` ADD COLUMN `notebook_max` DECIMAL(5,2) NULL AFTER `periodic_max`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_schedules' AND COLUMN_NAME = 'sea_max';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_schedules` ADD COLUMN `sea_max` DECIMAL(5,2) NULL AFTER `notebook_max`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_schedules' AND COLUMN_NAME = 'written_max';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_schedules` ADD COLUMN `written_max` DECIMAL(5,2) NULL AFTER `sea_max`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- exam_marks component scores
SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_marks' AND COLUMN_NAME = 'periodic_marks';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_marks` ADD COLUMN `periodic_marks` DECIMAL(5,2) NULL AFTER `marks_obtained`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_marks' AND COLUMN_NAME = 'notebook_marks';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_marks` ADD COLUMN `notebook_marks` DECIMAL(5,2) NULL AFTER `periodic_marks`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_marks' AND COLUMN_NAME = 'sea_marks';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_marks` ADD COLUMN `sea_marks` DECIMAL(5,2) NULL AFTER `notebook_marks`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_marks' AND COLUMN_NAME = 'written_marks';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_marks` ADD COLUMN `written_marks` DECIMAL(5,2) NULL AFTER `sea_marks`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cocurricular_areas.category + CBSE 10+10 standard areas
SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cocurricular_areas' AND COLUMN_NAME = 'category';
SET @sql = IF(@c = 0, 'ALTER TABLE `cocurricular_areas` ADD COLUMN `category` VARCHAR(30) NOT NULL DEFAULT ''co_scholastic'' AFTER `name`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

UPDATE `cocurricular_areas` SET `category` = 'discipline' WHERE LOWER(`name`) LIKE '%discipline%';

INSERT IGNORE INTO `cocurricular_areas` (`school_id`, `name`, `category`, `sort_order`, `is_active`, `created_at`, `updated_at`)
SELECT 1, v.`name`, v.`category`, v.`sort_order`, 1, NOW(), NOW()
FROM (
    SELECT 'DRAWING' AS `name`, 'co_scholastic' AS `category`, 1 AS `sort_order`
    UNION ALL SELECT 'SUPW', 'co_scholastic', 2
    UNION ALL SELECT 'PHYSICAL EDUCATION', 'co_scholastic', 3
    UNION ALL SELECT 'DANCE', 'co_scholastic', 4
    UNION ALL SELECT 'MUSIC', 'co_scholastic', 5
    UNION ALL SELECT 'CONVERSATION', 'co_scholastic', 6
    UNION ALL SELECT 'SCIENTIFIC SKILL', 'co_scholastic', 7
    UNION ALL SELECT 'THINKING SKILL', 'co_scholastic', 8
    UNION ALL SELECT 'SPECIAL SKILL', 'co_scholastic', 9
    UNION ALL SELECT 'SPORTS', 'co_scholastic', 10
    UNION ALL SELECT 'REGULARITY', 'discipline', 11
    UNION ALL SELECT 'PUNCTUALITY', 'discipline', 12
    UNION ALL SELECT 'SINCERITY', 'discipline', 13
    UNION ALL SELECT 'VALUES', 'discipline', 14
    UNION ALL SELECT 'RESPECTFULNESS OF RULES', 'discipline', 15
    UNION ALL SELECT 'ATTITUDE TOWARDS TEACHERS', 'discipline', 16
    UNION ALL SELECT 'ATTITUDE TOWARDS SCHOOLMATES', 'discipline', 17
    UNION ALL SELECT 'NEATNESS IN PERSON', 'discipline', 18
    UNION ALL SELECT 'ATTITUDE TOWARDS NATION', 'discipline', 19
    UNION ALL SELECT 'BEHAVIOUR', 'discipline', 20
) v
WHERE EXISTS (SELECT 1 FROM `schools` WHERE `id` = 1);

-- student_exam_remarks fields
SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'student_exam_remarks' AND COLUMN_NAME = 'days_present';
SET @sql = IF(@c = 0, 'ALTER TABLE `student_exam_remarks` ADD COLUMN `days_present` INT UNSIGNED NULL AFTER `attendance_percentage`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'student_exam_remarks' AND COLUMN_NAME = 'total_working_days';
SET @sql = IF(@c = 0, 'ALTER TABLE `student_exam_remarks` ADD COLUMN `total_working_days` INT UNSIGNED NULL AFTER `days_present`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'student_exam_remarks' AND COLUMN_NAME = 'rank';
SET @sql = IF(@c = 0, 'ALTER TABLE `student_exam_remarks` ADD COLUMN `rank` INT UNSIGNED NULL AFTER `total_working_days`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'student_exam_remarks' AND COLUMN_NAME = 'result_status';
SET @sql = IF(@c = 0, 'ALTER TABLE `student_exam_remarks` ADD COLUMN `result_status` VARCHAR(50) NULL AFTER `rank`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'student_exam_remarks' AND COLUMN_NAME = 'result_date';
SET @sql = IF(@c = 0, 'ALTER TABLE `student_exam_remarks` ADD COLUMN `result_date` DATE NULL AFTER `result_status`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ----------------------------------------------------------------------------
-- Migration 2: 2026_12_08_000000_complete_exam_and_teacher_gaps
-- ----------------------------------------------------------------------------

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'schools' AND COLUMN_NAME = 'principal_signature_path';
SET @sql = IF(@c = 0, 'ALTER TABLE `schools` ADD COLUMN `principal_signature_path` VARCHAR(255) NULL AFTER `website`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'schools' AND COLUMN_NAME = 'school_stamp_path';
SET @sql = IF(@c = 0, 'ALTER TABLE `schools` ADD COLUMN `school_stamp_path` VARCHAR(255) NULL AFTER `principal_signature_path`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exams' AND COLUMN_NAME = 'is_locked';
SET @sql = IF(@c = 0, 'ALTER TABLE `exams` ADD COLUMN `is_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_published`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'exam_schedules' AND COLUMN_NAME = 'exam_center';
SET @sql = IF(@c = 0, 'ALTER TABLE `exam_schedules` ADD COLUMN `exam_center` VARCHAR(191) NULL AFTER `room_no`', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ----------------------------------------------------------------------------
-- Migration 3: 2026_12_09_000000_add_annual_report_settings_and_student_user_link
-- ----------------------------------------------------------------------------

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'schools' AND COLUMN_NAME = 'report_term1_weightage';
SET @sql = IF(@c = 0, 'ALTER TABLE `schools` ADD COLUMN `report_term1_weightage` DECIMAL(5,2) NOT NULL DEFAULT 50.00', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'schools' AND COLUMN_NAME = 'report_term2_weightage';
SET @sql = IF(@c = 0, 'ALTER TABLE `schools` ADD COLUMN `report_term2_weightage` DECIMAL(5,2) NOT NULL DEFAULT 50.00', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT COUNT(*) INTO @c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'students' AND COLUMN_NAME = 'user_id';
SET @sql = IF(@c = 0, 'ALTER TABLE `students` ADD COLUMN `user_id` BIGINT UNSIGNED NULL, ADD INDEX `students_user_id_index` (`user_id`)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ----------------------------------------------------------------------------
-- Migration 4: 2026_12_10_000000_create_teacher_daily_reports_tables
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `teacher_daily_reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` BIGINT UNSIGNED NOT NULL,
    `session_id` BIGINT UNSIGNED NULL,
    `staff_id` BIGINT UNSIGNED NOT NULL,
    `report_date` DATE NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
    `periods_scheduled` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `periods_taught` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `day_summary` TEXT NULL,
    `discipline_or_issue_notes` TEXT NULL,
    `submitted_at` TIMESTAMP NULL DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `reviewer_remarks` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `teacher_daily_reports_school_id_index` (`school_id`),
    KEY `teacher_daily_reports_session_id_index` (`session_id`),
    KEY `teacher_daily_reports_staff_id_index` (`staff_id`),
    KEY `teacher_daily_reports_report_date_index` (`report_date`),
    UNIQUE KEY `tdr_school_staff_date_unique` (`school_id`, `staff_id`, `report_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teacher_daily_report_entries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `teacher_daily_report_id` BIGINT UNSIGNED NOT NULL,
    `timetable_id` BIGINT UNSIGNED NULL,
    `time_slot_id` BIGINT UNSIGNED NULL,
    `class_id` BIGINT UNSIGNED NOT NULL,
    `section_id` BIGINT UNSIGNED NULL,
    `subject_id` BIGINT UNSIGNED NULL,
    `lesson_plan_topic_id` BIGINT UNSIGNED NULL,
    `period_label` VARCHAR(120) NOT NULL,
    `period_status` VARCHAR(30) NOT NULL DEFAULT 'taught',
    `topic_taught` VARCHAR(255) NULL,
    `teaching_method` VARCHAR(80) NULL,
    `classwork_summary` TEXT NULL,
    `homework_assigned` TEXT NULL,
    `students_present` SMALLINT UNSIGNED NULL,
    `students_total` SMALLINT UNSIGNED NULL,
    `remarks` TEXT NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `tdre_report_id_fk` (`teacher_daily_report_id`),
    CONSTRAINT `tdre_report_id_fk` FOREIGN KEY (`teacher_daily_report_id`) REFERENCES `teacher_daily_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Record applied migrations in Laravel `migrations` table
-- ----------------------------------------------------------------------------

SET @next_batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_07_000000_upgrade_cbse_term_marksheet_format', @next_batch
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_07_000000_upgrade_cbse_term_marksheet_format');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_08_000000_complete_exam_and_teacher_gaps', @next_batch
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_08_000000_complete_exam_and_teacher_gaps');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_09_000000_add_annual_report_settings_and_student_user_link', @next_batch
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_000000_add_annual_report_settings_and_student_user_link');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_10_000000_create_teacher_daily_reports_tables', @next_batch
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_10_000000_create_teacher_daily_reports_tables');
