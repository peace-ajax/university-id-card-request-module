-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 21, 2026 at 02:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.5.5

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS = 0;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `university_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--
-- Permission grouping catalog (student/staff/system role identities).
-- Assigned to users through `user_roles` and expanded into fine-grained permissions in `role_permissions`.
CREATE TABLE `roles` (
  `role_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` enum('Student','Staff','System') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--
-- Atomic permission keys granted to each role.
-- Child table of roles; deletes cascade when a role is removed.
CREATE TABLE `role_permissions` (
  `permission_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` int(10) UNSIGNED NOT NULL,
  `permission_key` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE,
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `uq_role_permission` (`role_id`,`permission_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `college`
--
-- Master list of colleges/faculties in the university structure.
-- Acts as the parent for departments via `department.department_college`.
CREATE TABLE `college` (
  `college_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `college_name` varchar(255) NOT NULL,
  PRIMARY KEY (`college_id`),
  UNIQUE KEY `uq_college_name` (`college_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `department`
--
-- Stores academic/administrative departments under colleges.
-- Each department belongs to one college and is referenced by posts, staff, programmes, and offices.
CREATE TABLE `department` (
  `department_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_college` int(10) UNSIGNED NOT NULL,
  `department_name` varchar(255) NOT NULL,
  CONSTRAINT `fk_dept_college` FOREIGN KEY (`department_college`) REFERENCES `college` (`college_id`),
  PRIMARY KEY (`department_id`),
  UNIQUE KEY `uq_department_name` (`department_name`),
  KEY `fk_dept_college` (`department_college`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `posts`
--
-- Defines office/position postings a user can currently hold.
-- Bound to a department and referenced from users.current_post_id.
CREATE TABLE `posts` (
  `post_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_title` varchar(255) NOT NULL,
  `unit_name` varchar(255) NOT NULL,
  `department_id` int(10) UNSIGNED NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `fk_post_dept` FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`),
  PRIMARY KEY (`post_id`),
  KEY `fk_post_dept` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `programme`
--
-- Academic programmes offered under departments.
-- Referenced by students to indicate their course of study.
CREATE TABLE `programme` (
  `programme_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `programme_department` int(10) UNSIGNED NOT NULL,
  `programme_name` varchar(255) NOT NULL,
  CONSTRAINT `fk_prog_dept` FOREIGN KEY (`programme_department`) REFERENCES `department` (`department_id`),
  PRIMARY KEY (`programme_id`),
  KEY `fk_prog_dept` (`programme_department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `office_location`
--
-- Office registry used as physical pickup/service points.
-- Each office belongs to one department and can be selected in pickup schedules.
CREATE TABLE `office_location` (
  `office_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` int(10) UNSIGNED NOT NULL,
  `office_name` varchar(255) NOT NULL,
  `office_number` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  CONSTRAINT `fk_office_dept` FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`),
  PRIMARY KEY (`office_id`),
  KEY `fk_office_dept` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `users`
--
-- Canonical identity/account table for people using the portal.
-- Parent record for student/staff extensions and role mapping; may also reference a current post.
CREATE TABLE `users` (
  `reg_number` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `email` varchar(255) NOT NULL,
  `entry_year` year(4) NOT NULL,
  `current_post_id` int(10) UNSIGNED DEFAULT NULL,
  `photo_path` varchar(500) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  CONSTRAINT `fk_users_post` FOREIGN KEY (`current_post_id`) REFERENCES `posts` (`post_id`) ON DELETE SET NULL,
  PRIMARY KEY (`reg_number`),
  UNIQUE KEY `uq_email` (`email`),
  UNIQUE KEY `uq_photo_path` (`photo_path`),
  KEY `fk_users_post` (`current_post_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `staff`
--
-- Staff profile extension mapped to a base user account.
-- Associates staff with their department and office location; used throughout workflow/audit ownership fields.
CREATE TABLE `staff` (
  `staff_id` varchar(255) NOT NULL,
  `reg_number` varchar(255) NOT NULL,
  `employment_department` int(10) UNSIGNED NOT NULL,
  `office_location` int(10) UNSIGNED NOT NULL,
  CONSTRAINT `fk_staff_dept` FOREIGN KEY (`employment_department`) REFERENCES `department` (`department_id`),
  CONSTRAINT `fk_staff_office` FOREIGN KEY (`office_location`) REFERENCES `office_location` (`office_id`),
  CONSTRAINT `fk_staff_user` FOREIGN KEY (`reg_number`) REFERENCES `users` (`reg_number`) ON DELETE CASCADE,
  PRIMARY KEY (`staff_id`),
  KEY `idx_staff_reg` (`reg_number`),
  KEY `fk_staff_dept` (`employment_department`),
  KEY `fk_staff_office` (`office_location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `students`
--
-- Student profile extension mapped to a base user account.
-- Links each student to a programme and is referenced by card applications and acknowledgements.
CREATE TABLE `students` (
  `matric_number` varchar(255) NOT NULL,
  `reg_number` varchar(255) NOT NULL,
  `programme` int(10) UNSIGNED DEFAULT NULL,
  `affiliation_type` enum('regular','representative_council') NOT NULL DEFAULT 'regular',
  CONSTRAINT `fk_students_prog` FOREIGN KEY (`programme`) REFERENCES `programme` (`programme_id`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`reg_number`) REFERENCES `users` (`reg_number`) ON DELETE CASCADE,
  PRIMARY KEY (`matric_number`),
  KEY `idx_students_reg` (`reg_number`),
  KEY `fk_students_prog` (`programme`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--
-- Join table assigning active roles to user accounts.
-- Connects users to roles and optionally tracks the staff member who performed the assignment.
CREATE TABLE `user_roles` (
  `user_role_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `reg_number` varchar(255) NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` varchar(255) DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  CONSTRAINT `fk_ur_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`),
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`reg_number`) REFERENCES `users` (`reg_number`) ON DELETE CASCADE,
  PRIMARY KEY (`user_role_id`),
  UNIQUE KEY `uq_user_role` (`reg_number`,`role_id`),
  KEY `fk_ur_role` (`role_id`),
  KEY `fk_ur_assigned_by` (`assigned_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


--
-- --------------------------------------------------------

--
-- Table structure for table `id_card_applications`
--
-- Core transaction table for student ID card replacement requests.
-- Connects to the requesting student and staff reviewers/closers; drives payments, pickup scheduling, notifications, logs, and acknowledgements.
CREATE TABLE `id_card_applications` (
  `application_id` varchar(255) NOT NULL,
  `reference_number` varchar(50) NOT NULL,
  `matric_number` varchar(255) NOT NULL,
  `application_type` enum('lost_stolen','damaged') NOT NULL,
  `status` enum('submitted','rejected','awaiting_payment','paid','ready_for_pickup','acknowledged','closed','cancelled') NOT NULL DEFAULT 'submitted',
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` varchar(255) DEFAULT NULL,
  `approved_fee` decimal(10,2) DEFAULT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `photo_size_bytes` int(10) UNSIGNED DEFAULT NULL,
  `photo_mime_type` varchar(100) DEFAULT NULL,
  `document_type` varchar(100) DEFAULT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  `document_size_bytes` int(10) UNSIGNED DEFAULT NULL,
  `document_mime_type` varchar(100) DEFAULT NULL,
  `payment_deadline` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` varchar(255) DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  CONSTRAINT `fk_app_closed_by` FOREIGN KEY (`closed_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_app_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_app_student` FOREIGN KEY (`matric_number`) REFERENCES `students` (`matric_number`),
  PRIMARY KEY (`application_id`),
  UNIQUE KEY `uq_reference_number` (`reference_number`),
  KEY `idx_app_matric` (`matric_number`),
  KEY `idx_app_status` (`status`),
  KEY `fk_app_reviewer` (`reviewed_by`),
  KEY `fk_app_closed_by` (`closed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `payments`
--
-- Payment records for each ID card application fee transaction.
-- Enforces one payment row per application through unique application linkage.
CREATE TABLE `payments` (
  `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` varchar(255) NOT NULL,
  `gateway_transaction_id` varchar(255) DEFAULT NULL,
  `fee_amount` decimal(10,2) NOT NULL,
  `payment_status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `payment_method` varchar(100) DEFAULT NULL,
  `receipt_number` varchar(100) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  CONSTRAINT `fk_pay_app` FOREIGN KEY (`application_id`) REFERENCES `id_card_applications` (`application_id`),
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_pay_app` (`application_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `printers`
--
-- Registered card printers/devices allowed by ICT/admin policy.
-- Optionally linked to the staff user who registered/approved the printer record.
CREATE TABLE `printers` (
  `printer_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `printer_name` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `location` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `added_by` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `fk_printers_staff` FOREIGN KEY (`added_by`) REFERENCES `staff` (`staff_id`),
  PRIMARY KEY (`printer_id`),
  KEY `fk_printers_staff` (`added_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `pickup_schedules`
--
-- Pickup booking details for when and where a card can be collected.
-- Points to the target application, assigned office location, and staff scheduler.
CREATE TABLE `pickup_schedules` (
  `schedule_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` varchar(255) DEFAULT NULL,
  `pickup_date` date NOT NULL,
  `time_window_start` time NOT NULL,
  `time_window_end` time NOT NULL,
  `pickup_location` int(10) UNSIGNED NOT NULL,
  `collection_instructions` text DEFAULT NULL,
  `set_by` varchar(255) NOT NULL,
  `set_at` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `fk_ps_app` FOREIGN KEY (`application_id`) REFERENCES `id_card_applications` (`application_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ps_location` FOREIGN KEY (`pickup_location`) REFERENCES `office_location` (`office_id`),
  CONSTRAINT `fk_ps_staff` FOREIGN KEY (`set_by`) REFERENCES `staff` (`staff_id`),
  PRIMARY KEY (`schedule_id`),
  KEY `idx_ps_app` (`application_id`),
  KEY `fk_ps_location` (`pickup_location`),
  KEY `fk_ps_staff` (`set_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `acknowledgements`
--
-- Stores confirmation that an approved ID card was physically collected.
-- Links one acknowledgement record to one application, the student who collected, and optionally the staff who logged the pickup.
CREATE TABLE `acknowledgements` (
  `acknowledgement_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` varchar(255) NOT NULL,
  `matric_number` varchar(255) NOT NULL,
  `acknowledged_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `method` enum('portal','counter') NOT NULL,
  `logged_by` varchar(255) DEFAULT NULL,
  CONSTRAINT `fk_ack_app` FOREIGN KEY (`application_id`) REFERENCES `id_card_applications` (`application_id`),
  CONSTRAINT `fk_ack_staff` FOREIGN KEY (`logged_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ack_student` FOREIGN KEY (`matric_number`) REFERENCES `students` (`matric_number`),
  PRIMARY KEY (`acknowledgement_id`),
  UNIQUE KEY `uq_ack_app` (`application_id`),
  KEY `fk_ack_student` (`matric_number`),
  KEY `fk_ack_staff` (`logged_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--
-- Captures traceable workflow actions for compliance and troubleshooting.
-- Optionally points to the application affected and the staff actor who performed the action.
CREATE TABLE `audit_logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` varchar(255) DEFAULT NULL,
  `actor_id` varchar(255) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `previous_status` varchar(100) DEFAULT NULL,
  `new_status` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `fk_al_actor` FOREIGN KEY (`actor_id`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_al_app` FOREIGN KEY (`application_id`) REFERENCES `id_card_applications` (`application_id`) ON DELETE SET NULL,
  PRIMARY KEY (`log_id`),
  KEY `idx_al_app` (`application_id`),
  KEY `idx_al_actor` (`actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--
-- Stores reusable notification content templates by event type.
-- Used by notifications and optionally tied to the staff member who last updated a template.
CREATE TABLE `notification_templates` (
  `template_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_type` varchar(255) NOT NULL,
  `subject_template` text NOT NULL,
  `body_template` text NOT NULL,
  `updated_by` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  CONSTRAINT `fk_nt_staff` FOREIGN KEY (`updated_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  PRIMARY KEY (`template_id`),
  UNIQUE KEY `uq_event_type` (`event_type`),
  KEY `fk_nt_staff` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--
-- Outbound notification queue/history for application lifecycle events.
-- Relates each notification to an application, recipient user account, and optional template.
CREATE TABLE `notifications` (
  `notification_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `application_id` varchar(255) DEFAULT NULL,
  `receipent_id` varchar(255) NOT NULL,
  `template_id` int(10) UNSIGNED DEFAULT NULL,
  `event_type` varchar(255) NOT NULL,
  `channel` enum('email','in_portal','both') NOT NULL DEFAULT 'both',
  `subject` varchar(500) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `status` enum('queued','sent','failed') NOT NULL DEFAULT 'queued',
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `fk_notif_app` FOREIGN KEY (`application_id`) REFERENCES `id_card_applications` (`application_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_notif_recipient` FOREIGN KEY (`receipent_id`) REFERENCES `users` (`reg_number`),
  CONSTRAINT `fk_notif_template` FOREIGN KEY (`template_id`) REFERENCES `notification_templates` (`template_id`) ON DELETE SET NULL,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notif_app` (`application_id`),
  KEY `idx_notif_recipient` (`receipent_id`),
  KEY `fk_notif_template` (`template_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--
-- Key/value configuration for portal runtime behavior.
-- Optionally references the staff member who last changed a setting for accountability.
CREATE TABLE `system_settings` (
  `setting_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_by` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  CONSTRAINT `fk_ss_staff` FOREIGN KEY (`updated_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`),
  KEY `fk_ss_staff` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--
-- Laravel migration tracker for schema version history.
-- Internal framework table; not linked to business-domain foreign keys.
CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
