-- Profile Correction Requests Table (Option A: Verified Identity Protection)
-- Allows residents to request corrections to ID-verified identity fields
-- (Name, Date of Birth, Sex, Sitio/Zone) for BHW/Admin review and one-click approval.

CREATE TABLE IF NOT EXISTS `profile_correction_requests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `resident_user_id` INT UNSIGNED NOT NULL,
    `resident_id` INT UNSIGNED DEFAULT NULL,
    `household_id` INT UNSIGNED DEFAULT NULL,
    `current_purok` VARCHAR(100) DEFAULT NULL,
    `requested_first_name` VARCHAR(100) DEFAULT NULL,
    `requested_middle_name` VARCHAR(100) DEFAULT NULL,
    `requested_last_name` VARCHAR(100) DEFAULT NULL,
    `requested_suffix` VARCHAR(20) DEFAULT NULL,
    `requested_date_of_birth` DATE DEFAULT NULL,
    `requested_sex` VARCHAR(20) DEFAULT NULL,
    `requested_purok` VARCHAR(100) DEFAULT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `reviewed_by` INT UNSIGNED DEFAULT NULL,
    `review_notes` TEXT DEFAULT NULL,
    `reviewed_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pcr_user` (`resident_user_id`),
    KEY `idx_pcr_resident` (`resident_id`),
    KEY `idx_pcr_status` (`status`),
    KEY `idx_pcr_purok` (`current_purok`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
