-- SQL file for Event Registration custom database tables.
-- These tables are automatically created by Drupal's hook_schema()
-- when the module is installed. This file is provided for reference.

CREATE TABLE IF NOT EXISTS `event_config` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `registration_start_date` VARCHAR(20) NOT NULL COMMENT 'Event registration start date.',
  `registration_end_date` VARCHAR(20) NOT NULL COMMENT 'Event registration end date.',
  `event_date` VARCHAR(20) NOT NULL COMMENT 'Event date.',
  `event_name` VARCHAR(255) NOT NULL COMMENT 'Name of the event.',
  `category` VARCHAR(255) NOT NULL COMMENT 'Category of the event.',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Stores event configuration details.';

CREATE TABLE IF NOT EXISTS `event_registrations` (
  `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(255) NOT NULL COMMENT 'Full name of the registrant.',
  `email` VARCHAR(255) NOT NULL COMMENT 'Email address of the registrant.',
  `college_name` VARCHAR(255) NOT NULL COMMENT 'College name.',
  `department` VARCHAR(255) NOT NULL COMMENT 'Department.',
  `category` VARCHAR(255) NOT NULL COMMENT 'Category of the event.',
  `event_date` VARCHAR(20) NOT NULL COMMENT 'Event date.',
  `event_id` INT(10) UNSIGNED NOT NULL COMMENT 'Foreign key to event_config.id.',
  `created` INT(11) NOT NULL DEFAULT 0 COMMENT 'Unix timestamp of registration.',
  PRIMARY KEY (`id`),
  INDEX `email_event_date` (`email`, `event_date`),
  CONSTRAINT `fk_event_config` FOREIGN KEY (`event_id`) REFERENCES `event_config` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Stores event registration submissions.';
