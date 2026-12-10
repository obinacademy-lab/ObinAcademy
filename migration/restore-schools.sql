-- Obin Academy: bring back the schools-and-courses marketplace (creators sell courses in their own school), next to the campuses.
-- Run in phpMyAdmin with the Obin Academy database selected. Safe to run more than once: it only creates what is missing.
-- It adds NOTHING to your data: no courses, no schools. Creators add their own after you give them the Creator role.
-- Campus tables, memberships and campus payments are not touched.

SET FOREIGN_KEY_CHECKS = 0;

-- 1. People: the Creator role and the school fields on an account.
ALTER TABLE users MODIFY role ENUM('LEARNER', 'CREATOR', 'ADMIN') NOT NULL DEFAULT 'LEARNER';
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS school_name VARCHAR(160) NULL,
  ADD COLUMN IF NOT EXISTS school_cover_url VARCHAR(500) NULL,
  ADD COLUMN IF NOT EXISTS pricing_model ENUM('PER_COURSE', 'MONTHLY_SUBSCRIPTION') NOT NULL DEFAULT 'PER_COURSE',
  ADD COLUMN IF NOT EXISTS school_monthly_price DECIMAL(12,2) NULL,
  ADD COLUMN IF NOT EXISTS new_course_emails_opt_out TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS contact_visible_to_creators TINYINT(1) NOT NULL DEFAULT 1;

-- 2. The marketplace tables.
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `icon` varchar(60) NOT NULL DEFAULT 'sparkles',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `slug` varchar(191) NOT NULL,
  `summary` varchar(500) NOT NULL,
  `description` text NOT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `sale_ends_at` datetime DEFAULT NULL,
  `access_duration_days` int(11) DEFAULT NULL,
  `installments_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `installment_count` tinyint(4) DEFAULT NULL,
  `installment_interval_days` smallint(6) NOT NULL DEFAULT 14,
  `first_installment_amount` decimal(12,2) DEFAULT NULL,
  `premium_price` decimal(12,2) DEFAULT NULL,
  `subscription_included` tinyint(1) NOT NULL DEFAULT 1,
  `view_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('DRAFT','PENDING_REVIEW','PUBLISHED','REJECTED','REMOVED') NOT NULL DEFAULT 'DRAFT',
  `rejection_reason` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `creator_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `category_id` (`category_id`),
  KEY `idx_courses_status` (`status`),
  KEY `idx_courses_creator` (`creator_id`),
  CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `courses_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `modules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `course_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `lessons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `type` enum('VIDEO','PDF') NOT NULL,
  `file_url` varchar(500) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `module_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `module_id` (`module_id`),
  CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `progress` decimal(5,2) NOT NULL DEFAULT 0.00,
  `last_activity_at` datetime NOT NULL DEFAULT current_timestamp(),
  `review_nudge_sent_at` datetime DEFAULT NULL,
  `enrolled_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime DEFAULT NULL,
  `is_premium` tinyint(1) NOT NULL DEFAULT 0,
  `source` enum('PURCHASE','SUBSCRIPTION') NOT NULL DEFAULT 'PURCHASE',
  `user_id` int(11) DEFAULT NULL,
  `guest_name` varchar(191) DEFAULT NULL,
  `guest_email` varchar(191) DEFAULT NULL,
  `access_token_hash` varchar(64) DEFAULT NULL,
  `course_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_course` (`user_id`,`course_id`),
  UNIQUE KEY `uniq_access_token_hash` (`access_token_hash`),
  KEY `course_id` (`course_id`),
  KEY `idx_enrollments_activity` (`user_id`,`last_activity_at`),
  CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `certificates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `enrollment_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `issued_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `enrollment_id` (`enrollment_id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rating` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `course_id` int(11) NOT NULL,
  `author_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_course_author` (`course_id`,`author_id`),
  KEY `author_id` (`author_id`),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `body` text NOT NULL,
  `gif_url` varchar(500) DEFAULT NULL,
  `status` enum('VISIBLE','HIDDEN') NOT NULL DEFAULT 'VISIBLE',
  `hidden_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `reply_to_comment_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `parent_id` (`parent_id`),
  KEY `reply_to_comment_id` (`reply_to_comment_id`),
  KEY `idx_comments_course_status` (`course_id`,`status`,`created_at`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_4` FOREIGN KEY (`reply_to_comment_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `comment_likes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `comment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_comment_user` (`comment_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `comment_likes_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comment_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `course_interest` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reminder_sent_at` datetime DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_course` (`user_id`,`course_id`),
  KEY `idx_course_interest_course` (`course_id`),
  CONSTRAINT `course_interest_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_interest_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `course_shares` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `channel` varchar(20) NOT NULL,
  `share_token` varchar(16) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `course_id` int(11) NOT NULL,
  `sharer_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `share_token` (`share_token`),
  KEY `sharer_id` (`sharer_id`),
  KEY `idx_course_shares_course` (`course_id`),
  KEY `idx_course_shares_token` (`share_token`),
  CONSTRAINT `course_shares_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_shares_ibfk_2` FOREIGN KEY (`sharer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `course_share_visits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visitor_id` varchar(32) DEFAULT NULL,
  `visited_at` datetime NOT NULL DEFAULT current_timestamp(),
  `share_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_csv_share` (`share_id`),
  CONSTRAINT `course_share_visits_ibfk_1` FOREIGN KEY (`share_id`) REFERENCES `course_shares` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `course_views` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `visitor_id` varchar(32) DEFAULT NULL,
  `view_count` int(11) NOT NULL DEFAULT 1,
  `first_viewed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_viewed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_member_view` (`course_id`,`user_id`),
  UNIQUE KEY `uniq_guest_view` (`course_id`,`visitor_id`),
  KEY `user_id` (`user_id`),
  KEY `idx_course_views_recent` (`course_id`,`last_viewed_at`),
  CONSTRAINT `course_views_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_views_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `lesson_text_completions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `credit_seconds` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_lesson` (`user_id`,`lesson_id`),
  KEY `idx_text_completions_lesson_time` (`lesson_id`,`created_at`),
  CONSTRAINT `lesson_text_completions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lesson_text_completions_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `lesson_watch_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `seconds_watched` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_watch_events_lesson_time` (`lesson_id`,`created_at`),
  KEY `idx_watch_events_user` (`user_id`),
  CONSTRAINT `lesson_watch_events_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lesson_watch_events_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `retention_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stage` varchar(10) NOT NULL,
  `template_key` varchar(30) NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) NOT NULL,
  `enrollment_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_retention_enrollment_stage` (`enrollment_id`,`stage`),
  KEY `idx_retention_user` (`user_id`),
  CONSTRAINT `retention_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `retention_notifications_ibfk_2` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `earnings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amount` decimal(12,2) NOT NULL,
  `gross_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `platform_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `creator_id` (`creator_id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `earnings_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `earnings_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `withdrawal_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amount` decimal(12,2) NOT NULL,
  `phone` varchar(32) NOT NULL DEFAULT '',
  `payee_type` enum('CREATOR','AFFILIATE') NOT NULL DEFAULT 'CREATOR',
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `note` varchar(500) DEFAULT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `creator_id` int(11) DEFAULT NULL,
  `affiliate_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `creator_id` (`creator_id`),
  KEY `affiliate_id` (`affiliate_id`),
  CONSTRAINT `withdrawal_requests_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `withdrawal_requests_ibfk_2` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `creator_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `expertise` text NOT NULL,
  `motivation` text NOT NULL,
  `social_link` varchar(500) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `creator_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `school_follows` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `learner_id` int(11) NOT NULL,
  `creator_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_follow` (`learner_id`,`creator_id`),
  KEY `idx_follows_creator` (`creator_id`),
  CONSTRAINT `school_follows_ibfk_1` FOREIGN KEY (`learner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_follows_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `school_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status` enum('ACTIVE','GRACE','EXPIRED','CANCELED') NOT NULL DEFAULT 'ACTIVE',
  `price` decimal(12,2) NOT NULL,
  `phone` varchar(32) NOT NULL,
  `current_period_ends_at` datetime NOT NULL,
  `grace_ends_at` datetime DEFAULT NULL,
  `renewal_attempts_made` tinyint(4) NOT NULL DEFAULT 0,
  `last_charge_attempt_at` datetime DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `canceled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `learner_id` int(11) NOT NULL,
  `creator_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_learner_creator` (`learner_id`,`creator_id`),
  KEY `creator_id` (`creator_id`),
  KEY `course_id` (`course_id`),
  KEY `idx_school_subs_status_period` (`status`,`current_period_ends_at`),
  CONSTRAINT `school_subscriptions_ibfk_1` FOREIGN KEY (`learner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_subscriptions_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_subscriptions_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tier` enum('GO','PRO') NOT NULL,
  `status` enum('ACTIVE','GRACE','EXPIRED','CANCELED') NOT NULL DEFAULT 'ACTIVE',
  `price` decimal(12,2) NOT NULL,
  `phone` varchar(32) NOT NULL,
  `current_period_ends_at` datetime NOT NULL,
  `grace_attempts_made` tinyint(4) NOT NULL DEFAULT 0,
  `last_charge_attempt_at` datetime DEFAULT NULL,
  `referred_by_affiliate_id` int(11) DEFAULT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `canceled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `referred_by_affiliate_id` (`referred_by_affiliate_id`),
  KEY `idx_subscriptions_status_period` (`status`,`current_period_ends_at`),
  CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subscriptions_ibfk_2` FOREIGN KEY (`referred_by_affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `creator_subscription_payouts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `period_month` date NOT NULL,
  `watch_seconds` bigint(20) NOT NULL DEFAULT 0,
  `platform_total_watch_seconds` bigint(20) NOT NULL DEFAULT 0,
  `pool_amount` decimal(12,2) NOT NULL,
  `payout_amount` decimal(12,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_period_creator` (`period_month`,`creator_id`),
  KEY `creator_id` (`creator_id`),
  CONSTRAINT `creator_subscription_payouts_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `discount_type` enum('PERCENT','FIXED') NOT NULL,
  `discount_value` decimal(12,2) NOT NULL,
  `max_uses` int(11) DEFAULT NULL,
  `uses_count` int(11) NOT NULL DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `status` enum('ACTIVE','DISABLED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_creator_code` (`creator_id`,`code`),
  KEY `course_id` (`course_id`),
  KEY `idx_coupons_status` (`status`),
  CONSTRAINT `coupons_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupons_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `payment_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_coupon` (`user_id`,`coupon_id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `payment_id` (`payment_id`),
  CONSTRAINT `coupon_redemptions_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_redemptions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_redemptions_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `bundles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `status` enum('DRAFT','PUBLISHED') NOT NULL DEFAULT 'DRAFT',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug` (`slug`),
  KEY `idx_bundles_creator_status` (`creator_id`,`status`),
  CONSTRAINT `bundles_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `bundle_courses` (
  `bundle_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  PRIMARY KEY (`bundle_id`,`course_id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `bundle_courses_ibfk_1` FOREIGN KEY (`bundle_id`) REFERENCES `bundles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bundle_courses_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `installment_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status` enum('ACTIVE','GRACE','COMPLETED','DEFAULTED') NOT NULL DEFAULT 'ACTIVE',
  `total_amount` decimal(12,2) NOT NULL,
  `installment_count` tinyint(4) NOT NULL,
  `installment_amount` decimal(12,2) NOT NULL,
  `installment_interval_days` smallint(6) NOT NULL DEFAULT 14,
  `installments_paid` tinyint(4) NOT NULL DEFAULT 0,
  `phone` varchar(32) NOT NULL,
  `next_due_at` datetime NOT NULL,
  `grace_ends_at` datetime DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `learner_id` int(11) NOT NULL,
  `creator_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_learner_course_plan` (`learner_id`,`course_id`),
  KEY `creator_id` (`creator_id`),
  KEY `course_id` (`course_id`),
  KEY `idx_installment_plans_status_due` (`status`,`next_due_at`),
  CONSTRAINT `installment_plans_ibfk_1` FOREIGN KEY (`learner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `installment_plans_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `installment_plans_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `course_gifts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status` enum('PENDING','CLAIMED') NOT NULL DEFAULT 'PENDING',
  `recipient_name` varchar(191) NOT NULL,
  `recipient_email` varchar(191) NOT NULL,
  `message` text DEFAULT NULL,
  `claim_token_hash` varchar(64) NOT NULL,
  `claimed_by_user_id` int(11) DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `buyer_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `kind` enum('COURSE','SUBSCRIPTION') NOT NULL DEFAULT 'COURSE',
  `subscription_months` tinyint(4) DEFAULT NULL,
  `phone` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_claim_token_hash` (`claim_token_hash`),
  KEY `course_id` (`course_id`),
  KEY `claimed_by_user_id` (`claimed_by_user_id`),
  KEY `idx_course_gifts_buyer` (`buyer_id`),
  CONSTRAINT `course_gifts_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_gifts_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_gifts_ibfk_3` FOREIGN KEY (`claimed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `broadcasts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `message` text NOT NULL,
  `recipient_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_broadcasts_creator` (`creator_id`),
  CONSTRAINT `broadcasts_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `affiliates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ref_code` varchar(20) NOT NULL,
  `status` enum('ACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  `approved_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ref_code` (`ref_code`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `affiliates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `affiliate_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `motivation` text NOT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `affiliate_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE IF NOT EXISTS `affiliate_earnings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amount` decimal(12,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `affiliate_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `payment_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_affiliate_payment` (`payment_id`),
  KEY `affiliate_id` (`affiliate_id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `affiliate_earnings_ibfk_1` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `affiliate_earnings_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `affiliate_earnings_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- 3b. The course categories creators pick from (skips any that already exist).
INSERT IGNORE INTO categories (name, slug, icon) VALUES
  ('Business', 'business', 'briefcase'),  ('Finance', 'finance', 'wallet'),  ('Technology & Software Development', 'technology-software-development', 'code'),  ('Marketing & Digital Marketing', 'marketing-digital-marketing', 'megaphone'),  ('Health & Wellness', 'health-wellness', 'heart'),  ('Agriculture', 'agriculture', 'sprout'),  ('Education & Teaching', 'education-teaching', 'graduation-cap'),  ('Design & Creative', 'design-creative', 'palette'),  ('Ecommerce', 'ecommerce', 'shopping-cart'),  ('Artificial Intelligence', 'artificial-intelligence', 'cpu'),  ('Medical', 'medical', 'stethoscope'),  ('Food', 'food', 'utensils'),  ('Law', 'law', 'scale'),  ('Human Resources', 'human-resources', 'users'),  ('Engineering', 'engineering', 'cog'),  ('Construction', 'construction', 'hard-hat'),  ('Hospitality', 'hospitality', 'concierge-bell'),  ('Fashion & Beauty', 'fashion-beauty', 'shirt'),  ('Music & Arts', 'music-arts', 'music'),  ('Photography & Film', 'photography-film', 'camera'),  ('Sports & Fitness', 'sports-fitness', 'dumbbell'),  ('Logistics', 'logistics', 'truck'),  ('Environment', 'environment', 'leaf'),  ('Energy', 'energy', 'zap'),  ('Automotive', 'automotive', 'car'),  ('Media & Journalism', 'media-journalism', 'newspaper');

-- 3. Payments: the course columns, and the course payment types next to the campus one.
ALTER TABLE payments MODIFY type ENUM('COURSE_PURCHASE','PREMIUM_UPGRADE','SUBSCRIPTION','SCHOOL_SUBSCRIPTION','BUNDLE_PURCHASE','INSTALLMENT_PAYMENT','COURSE_GIFT','CAMPUS_MEMBERSHIP') NOT NULL DEFAULT 'COURSE_PURCHASE';
ALTER TABLE payments
  ADD COLUMN IF NOT EXISTS original_amount DECIMAL(12,2) NULL,
  ADD COLUMN IF NOT EXISTS recovery_email_sent_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS guest_name VARCHAR(191) NULL,
  ADD COLUMN IF NOT EXISTS guest_email VARCHAR(191) NULL,
  ADD COLUMN IF NOT EXISTS access_token_hash VARCHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS course_id INT NULL,
  ADD COLUMN IF NOT EXISTS subscription_id INT NULL,
  ADD COLUMN IF NOT EXISTS subscription_tier ENUM('GO','PRO') NULL,
  ADD COLUMN IF NOT EXISTS school_subscription_id INT NULL,
  ADD COLUMN IF NOT EXISTS school_subscription_creator_id INT NULL,
  ADD COLUMN IF NOT EXISTS affiliate_id INT NULL,
  ADD COLUMN IF NOT EXISTS coupon_id INT NULL,
  ADD COLUMN IF NOT EXISTS bundle_id INT NULL,
  ADD COLUMN IF NOT EXISTS installment_plan_id INT NULL,
  ADD COLUMN IF NOT EXISTS gift_id INT NULL,
  ADD COLUMN IF NOT EXISTS gift_recipient_name VARCHAR(191) NULL,
  ADD COLUMN IF NOT EXISTS gift_recipient_email VARCHAR(191) NULL,
  ADD COLUMN IF NOT EXISTS gift_message TEXT NULL,
  ADD COLUMN IF NOT EXISTS gift_subscription_months TINYINT NULL;

-- 4. Link those payment columns back to their tables (only where no link exists yet).
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'course_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'subscription_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_subscription FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'school_subscription_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_school_sub FOREIGN KEY (school_subscription_id) REFERENCES school_subscriptions (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'school_subscription_creator_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_school_creator FOREIGN KEY (school_subscription_creator_id) REFERENCES users (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'affiliate_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_affiliate FOREIGN KEY (affiliate_id) REFERENCES affiliates (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'coupon_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'bundle_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_bundle FOREIGN KEY (bundle_id) REFERENCES bundles (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'installment_plan_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_plan FOREIGN KEY (installment_plan_id) REFERENCES installment_plans (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'gift_id' AND REFERENCED_TABLE_NAME IS NOT NULL) = 0,
  'ALTER TABLE payments ADD CONSTRAINT payments_fk_gift FOREIGN KEY (gift_id) REFERENCES course_gifts (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET FOREIGN_KEY_CHECKS = 1;

-- 5. Check: every marketplace table should now exist.
SELECT COUNT(*) AS marketplace_tables_present FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('categories','courses','modules','lessons','enrollments','certificates','reviews','comments','comment_likes','course_interest','course_shares','course_share_visits','course_views','lesson_text_completions','lesson_watch_events','retention_notifications','earnings','withdrawal_requests','creator_applications','school_follows','school_subscriptions','subscriptions','creator_subscription_payouts','coupons','coupon_redemptions','bundles','bundle_courses','installment_plans','course_gifts','broadcasts','affiliates','affiliate_applications','affiliate_earnings');
-- Expect 33.
