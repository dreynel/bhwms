-- =====================================================================
-- BHWMS Comprehensive Overhaul Migration
-- Implements specifications from overhaul.txt (Philippines LGU - Brgy. Pasil)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Enhance health_services with complete announcement lifecycle & metadata
ALTER TABLE `health_services`
  ADD COLUMN IF NOT EXISTS `eligibility_criteria` TEXT NULL AFTER `target_audience`,
  ADD COLUMN IF NOT EXISTS `registration_instructions` TEXT NULL AFTER `requirements`,
  ADD COLUMN IF NOT EXISTS `contact_person` VARCHAR(255) NULL AFTER `target_purok`,
  ADD COLUMN IF NOT EXISTS `contact_phone` VARCHAR(50) NULL AFTER `contact_person`,
  ADD COLUMN IF NOT EXISTS `poster_image` VARCHAR(255) NULL AFTER `contact_phone`,
  ADD COLUMN IF NOT EXISTS `reschedule_notes` TEXT NULL AFTER `poster_image`,
  ADD COLUMN IF NOT EXISTS `cancellation_reason` TEXT NULL AFTER `reschedule_notes`,
  ADD COLUMN IF NOT EXISTS `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cancellation_reason`,
  ADD COLUMN IF NOT EXISTS `published_at` TIMESTAMP NULL AFTER `is_featured`;

-- Modify status column to support all 7 announcement lifecycle states
ALTER TABLE `health_services` 
  MODIFY COLUMN `status` ENUM('draft','pending_approval','upcoming','active','rescheduled','cancelled','completed','archived') NOT NULL DEFAULT 'upcoming';

-- 2. Enhance service_requests (Appointments & Slot Reservations)
ALTER TABLE `service_requests`
  ADD COLUMN IF NOT EXISTS `appointment_date` DATE NULL AFTER `preferred_date`,
  ADD COLUMN IF NOT EXISTS `appointment_time` TIME NULL AFTER `appointment_date`,
  ADD COLUMN IF NOT EXISTS `rejection_reason` TEXT NULL AFTER `response_notes`;

ALTER TABLE `service_requests`
  MODIFY COLUMN `status` ENUM('pending','confirmed','rejected','cancelled','completed') NOT NULL DEFAULT 'pending';

-- 3. Enhance users table (BHW Employment, Volunteer & Training Records)
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `employment_status` VARCHAR(100) NOT NULL DEFAULT 'Barangay Volunteer BHW' AFTER `role`,
  ADD COLUMN IF NOT EXISTS `date_appointed` DATE NULL AFTER `employment_status`,
  ADD COLUMN IF NOT EXISTS `training_records` TEXT NULL AFTER `date_appointed`,
  ADD COLUMN IF NOT EXISTS `qualifications` TEXT NULL AFTER `training_records`;

-- 4. Enhance residents table (Unique Resident ID, Status, Linked User ID)
ALTER TABLE `residents`
  ADD COLUMN IF NOT EXISTS `resident_code` VARCHAR(50) NULL AFTER `family_code`,
  ADD COLUMN IF NOT EXISTS `status` ENUM('active','transferred','deceased','inactive') NOT NULL DEFAULT 'active' AFTER `verification_status`,
  ADD COLUMN IF NOT EXISTS `linked_user_id` BIGINT(20) UNSIGNED NULL AFTER `status`;

-- 5. Create Follow-up Tasks & Referrals Table
CREATE TABLE IF NOT EXISTS `followup_tasks` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `resident_id` BIGINT(20) UNSIGNED NULL,
  `household_id` BIGINT(20) UNSIGNED NULL,
  `bhw_user_id` BIGINT(20) UNSIGNED NOT NULL,
  `task_type` VARCHAR(100) NOT NULL DEFAULT 'Routine Visit Follow-up', -- 'Routine Visit Follow-up', 'Maternal Check', 'Immunization Recall', 'Hypertension Monitor', 'Doctor Referral', 'Nutrition Feeding'
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `due_date` DATE NOT NULL,
  `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status` ENUM('pending','scheduled','in_progress','completed','rescheduled','unable_to_contact','referred') NOT NULL DEFAULT 'pending',
  `outcome_notes` TEXT NULL,
  `referral_facility` VARCHAR(255) NULL, -- e.g. 'New Lucena Rural Health Unit (RHU)', 'Iloilo Provincial Hospital'
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_tasks_resident` (`resident_id`),
  KEY `fk_tasks_household` (`household_id`),
  KEY `fk_tasks_bhw` (`bhw_user_id`),
  CONSTRAINT `fk_tasks_resident` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_household` FOREIGN KEY (`household_id`) REFERENCES `households` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_bhw` FOREIGN KEY (`bhw_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Create Medicine & Medical Supply Inventory Tables
CREATE TABLE IF NOT EXISTS `inventory_items` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_name` VARCHAR(255) NOT NULL,
  `generic_name` VARCHAR(255) NULL,
  `category` ENUM('Medicine','Vaccine','Nutritional Supplement','Medical Supply','Diagnostic / Test Kit') NOT NULL DEFAULT 'Medicine',
  `dosage_strength` VARCHAR(100) NULL, -- e.g. '5mg', '500mg', '100ml'
  `unit_of_measure` VARCHAR(50) NOT NULL DEFAULT 'tablets', -- 'tablets', 'capsules', 'vials', 'bottles', 'boxes', 'kits'
  `quantity_on_hand` INT(11) NOT NULL DEFAULT 0,
  `reorder_level` INT(11) NOT NULL DEFAULT 20,
  `batch_lot_number` VARCHAR(100) NULL,
  `expiration_date` DATE NOT NULL,
  `storage_location` VARCHAR(150) NOT NULL DEFAULT 'Barangay Health Station Medicine Cabinet',
  `status` ENUM('available','low_stock','expired','depleted') NOT NULL DEFAULT 'available',
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inventory_status` (`status`),
  KEY `idx_inventory_expiry` (`expiration_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_movements` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` BIGINT(20) UNSIGNED NOT NULL,
  `movement_type` ENUM('stock_in','dispensed_visit','dispensed_walkin','damaged','expired_disposed','inventory_adjustment') NOT NULL,
  `quantity` INT(11) NOT NULL,
  `balance_after` INT(11) NOT NULL,
  `resident_id` BIGINT(20) UNSIGNED NULL,
  `visit_log_id` BIGINT(20) UNSIGNED NULL,
  `recipient_name` VARCHAR(255) NULL,
  `purpose` TEXT NULL,
  `recorded_by` BIGINT(20) UNSIGNED NOT NULL,
  `movement_date` DATE NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_movements_item` (`item_id`),
  KEY `fk_movements_user` (`recorded_by`),
  CONSTRAINT `fk_movements_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_movements_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Create In-App Notifications & Preferences Tables
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED NULL, -- NULL indicates broadcast / general public notification
  `target_role` VARCHAR(50) NULL, -- 'resident', 'bhw', 'all'
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('announcement','schedule_change','cancellation','appointment','reminder','task','general') NOT NULL DEFAULT 'general',
  `link_url` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notifications_user` (`user_id`),
  KEY `idx_notifications_read` (`is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED NOT NULL UNIQUE,
  `in_app_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `sms_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `notify_announcements` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_reminders` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_schedule_changes` TINYINT(1) NOT NULL DEFAULT 1,
  `consent_timestamp` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_notif_pref_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Create Audit Logs Table (RA 10173 Data Privacy Safeguard)
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED NULL,
  `user_name` VARCHAR(255) NULL,
  `user_role` VARCHAR(50) NULL,
  `action` VARCHAR(100) NOT NULL, -- e.g. 'LOGIN', 'LOGOUT', 'CREATE_RESIDENT', 'UPDATE_HEALTH_RECORD', 'PUBLISH_ANNOUNCEMENT', 'DISPENSE_MEDICINE'
  `module` VARCHAR(100) NOT NULL,
  `record_id` VARCHAR(100) NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(50) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_module` (`module`),
  KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Enhance barangay_settings for SMS Gateway & Announcement Workflow
ALTER TABLE `barangay_settings`
  ADD COLUMN IF NOT EXISTS `sms_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `system_announcement`,
  ADD COLUMN IF NOT EXISTS `sms_provider` VARCHAR(100) NOT NULL DEFAULT 'Semaphore' AFTER `sms_enabled`,
  ADD COLUMN IF NOT EXISTS `sms_api_key` VARCHAR(255) NULL AFTER `sms_provider`,
  ADD COLUMN IF NOT EXISTS `sms_sender_name` VARCHAR(50) NOT NULL DEFAULT 'BHWMS' AFTER `sms_api_key`,
  ADD COLUMN IF NOT EXISTS `require_announcement_approval` TINYINT(1) NOT NULL DEFAULT 0 AFTER `sms_sender_name`;

SET FOREIGN_KEY_CHECKS = 1;

