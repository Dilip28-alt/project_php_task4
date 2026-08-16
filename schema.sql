-- ==========================================
-- Employee Onboarding Database Schema
-- Database Name: employee_onboarding
-- ==========================================

-- Create database if it does not exist
CREATE DATABASE IF NOT EXISTS `employee_onboarding` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `employee_onboarding`;

-- Create onboarding_submissions table
CREATE TABLE IF NOT EXISTS `onboarding_submissions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `bank_account_no` VARCHAR(50) NOT NULL,
    `tax_id` VARCHAR(50) NOT NULL,
    `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
