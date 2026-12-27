-- Aureum Finance — Complete KES Management Suite
-- Database Schema & Realistic Seed Data (MySQL 8.0+ / MariaDB 10.4+)

CREATE DATABASE IF NOT EXISTS `aureum_finance`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `aureum_finance`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `budgets`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `accounts`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `organizations`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `organizations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'KES',
  `kra_pin` VARCHAR(32) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('Super Admin', 'Administrator', 'Finance Manager', 'Accountant', 'Regular User') NOT NULL DEFAULT 'Regular User',
  `avatar_initials` VARCHAR(4) NOT NULL DEFAULT 'AU',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_org` (`organization_id`),
  CONSTRAINT `fk_users_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resets_token` (`token_hash`),
  CONSTRAINT `fk_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `accounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `account_type` ENUM('M-Pesa', 'Bank', 'Cash', 'Card') NOT NULL DEFAULT 'Bank',
  `account_number` VARCHAR(64) DEFAULT NULL,
  `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_accounts_org` (`organization_id`),
  CONSTRAINT `fk_accounts_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('Income', 'Expense') NOT NULL,
  `color` VARCHAR(16) NOT NULL DEFAULT '#F4C430',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cat_org_name_type` (`organization_id`, `name`, `type`),
  CONSTRAINT `fk_categories_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `transaction_code` VARCHAR(32) NOT NULL,
  `account_id` INT UNSIGNED NOT NULL,
  `transfer_to_account_id` INT UNSIGNED NULL DEFAULT NULL,
  `category_id` INT UNSIGNED NULL DEFAULT NULL,
  `transaction_type` ENUM('Income', 'Expense', 'Transfer') NOT NULL,
  `description` VARCHAR(200) NOT NULL,
  `source_or_payee` VARCHAR(150) DEFAULT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `transaction_date` DATE NOT NULL,
  `payment_method` ENUM('Cash', 'M-Pesa', 'Bank transfer', 'Card', 'Cheque', 'Other') NOT NULL DEFAULT 'M-Pesa',
  `reference_number` VARCHAR(80) DEFAULT NULL,
  `status` ENUM('Completed', 'Pending', 'Failed') NOT NULL DEFAULT 'Completed',
  `is_recurring` TINYINT(1) NOT NULL DEFAULT 0,
  `recurring_frequency` ENUM('None', 'Weekly', 'Monthly', 'Quarterly', 'Yearly') NOT NULL DEFAULT 'None',
  `receipt_path` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_txn_code` (`organization_id`, `transaction_code`),
  KEY `idx_txn_org_date` (`organization_id`, `transaction_date`),
  KEY `idx_txn_type` (`organization_id`, `transaction_type`),
  KEY `idx_txn_cat` (`category_id`),
  CONSTRAINT `fk_txn_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_txn_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_txn_to_account` FOREIGN KEY (`transfer_to_account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_txn_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_txn_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `budgets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `month_year` CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  `amount` DECIMAL(15,2) NOT NULL,
  `alert_threshold` TINYINT UNSIGNED NOT NULL DEFAULT 80,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_budget_cat_month` (`organization_id`, `category_id`, `month_year`),
  CONSTRAINT `fk_budget_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_budget_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_budget_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `invoice_number` VARCHAR(40) NOT NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(150) DEFAULT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL,
  `vat_rate` DECIMAL(5,2) NOT NULL DEFAULT 16.00,
  `vat_amount` DECIMAL(15,2) NOT NULL,
  `total_amount` DECIMAL(15,2) NOT NULL,
  `status` ENUM('Paid', 'Pending', 'Overdue') NOT NULL DEFAULT 'Pending',
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inv_org_num` (`organization_id`, `invoice_number`),
  CONSTRAINT `fk_inv_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `organization_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(40) NOT NULL,
  `entity_id` INT UNSIGNED NULL DEFAULT NULL,
  `details` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_org_time` (`organization_id`, `created_at`),
  CONSTRAINT `fk_logs_org` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Savanna Ventures Ltd — KES)
-- Default password for all demo accounts: Aureum@2026
-- ============================================================================

INSERT INTO `organizations` (`id`, `name`, `currency`, `kra_pin`, `email`, `phone`, `address`) VALUES
(1, 'Savanna Ventures Ltd', 'KES', 'P051284910Z', 'finance@savannaventures.co.ke', '+254 712 345 678', 'Westlands Commercial Centre, Nairobi');

INSERT INTO `users` (`id`, `organization_id`, `full_name`, `email`, `password_hash`, `role`, `avatar_initials`, `is_active`) VALUES
(1, 1, 'Amara Kamau', 'amara@savannaventures.co.ke', '$2y$10$mi/vmZgmtaWY6osD1eZnFeWLj5OY.txMafK2SqQ5UDkgnD/ksGIri', 'Super Admin', 'AK', 1),
(2, 1, 'Brian Ochieng', 'brian@savannaventures.co.ke', '$2y$10$mi/vmZgmtaWY6osD1eZnFeWLj5OY.txMafK2SqQ5UDkgnD/ksGIri', 'Administrator', 'BO', 1),
(3, 1, 'Wanjiku Mwangi', 'wanjiku@savannaventures.co.ke', '$2y$10$mi/vmZgmtaWY6osD1eZnFeWLj5OY.txMafK2SqQ5UDkgnD/ksGIri', 'Finance Manager', 'WM', 1),
(4, 1, 'David Kiprop', 'david@savannaventures.co.ke', '$2y$10$mi/vmZgmtaWY6osD1eZnFeWLj5OY.txMafK2SqQ5UDkgnD/ksGIri', 'Accountant', 'DK', 1),
(5, 1, 'Faith Mutua', 'faith@savannaventures.co.ke', '$2y$10$mi/vmZgmtaWY6osD1eZnFeWLj5OY.txMafK2SqQ5UDkgnD/ksGIri', 'Regular User', 'FM', 1);

INSERT INTO `accounts` (`id`, `organization_id`, `name`, `account_type`, `account_number`, `balance`) VALUES
(1, 1, 'M-Pesa Paybill (Till 524810)', 'M-Pesa', '524810', 1420450.00),
(2, 1, 'KCB Corporate Bank EFT', 'Bank', '1104829104', 2650000.00),
(3, 1, 'Equity Bank RTGS', 'Bank', '0180294811', 640000.00),
(4, 1, 'Corporate Visa ••4812', 'Card', '4812', 85000.00),
(5, 1, 'Nairobi Office Petty Cash', 'Cash', 'CASH-01', 25000.00);

INSERT INTO `categories` (`id`, `organization_id`, `name`, `type`, `color`, `is_default`, `created_by`) VALUES
(1, 1, 'Client Retainer', 'Income', '#F4C430', 1, 1),
(2, 1, 'M-Pesa Sales', 'Income', '#16A34A', 1, 1),
(3, 1, 'Consulting & Advisory', 'Income', '#252525', 1, 1),
(4, 1, 'Product Licensing', 'Income', '#5D5F5B', 1, 1),
(5, 1, 'Payroll', 'Expense', '#F4C430', 1, 1),
(6, 1, 'Operations & Logistics', 'Expense', '#252525', 1, 1),
(7, 1, 'Software & Cloud', 'Expense', '#5D5F5B', 1, 1),
(8, 1, 'Marketing & Events', 'Expense', '#16A34A', 1, 1),
(9, 1, 'Utilities & Rent', 'Expense', '#937300', 1, 1);

-- 6-month historical & current month transactions (Jul 2026 - Dec 2026)
INSERT INTO `transactions`
(`organization_id`, `transaction_code`, `account_id`, `category_id`, `transaction_type`, `description`, `source_or_payee`, `amount`, `transaction_date`, `payment_method`, `reference_number`, `status`, `is_recurring`, `recurring_frequency`, `notes`, `created_by`) VALUES
-- July 2026
(1, 'TXN-90101', 1, 2, 'Income', 'July M-Pesa Merchant Collections', 'Safaricom Till 524810', 680000.00, '2026-07-14', 'M-Pesa', 'MPESA-JUL01', 'Completed', 0, 'None', 'Monthly merchant settlement', 1),
(1, 'TXN-90102', 2, 1, 'Income', 'Kilimani Retail Group Retainer', 'Kilimani Retail Group', 495000.00, '2026-07-22', 'Bank transfer', 'KCB-JUL02', 'Completed', 1, 'Monthly', 'Monthly advisory retainer', 1),
(1, 'TXN-90103', 2, 5, 'Expense', 'July Staff Payroll Batch', 'Savanna Staff', 390000.00, '2026-07-26', 'Bank transfer', 'PAY-JUL01', 'Completed', 1, 'Monthly', 'July salaries & statutory deductions', 1),
(1, 'TXN-90104', 1, 6, 'Expense', 'July Fleet & Delivery Logistics', 'Nairobi Couriers', 210000.00, '2026-07-28', 'M-Pesa', 'MP-JUL04', 'Completed', 0, 'None', 'Regional deliveries', 3),
-- August 2026
(1, 'TXN-90151', 1, 2, 'Income', 'August M-Pesa Merchant Collections', 'Safaricom Till 524810', 790000.00, '2026-08-15', 'M-Pesa', 'MPESA-AUG01', 'Completed', 0, 'None', 'August retail inflows', 1),
(1, 'TXN-90152', 2, 1, 'Income', 'Rift Valley Agri-Supply Retainer', 'Rift Valley Agri-Supply', 520000.00, '2026-08-21', 'Bank transfer', 'KCB-AUG02', 'Completed', 1, 'Monthly', 'Q3 supply chain retainer', 1),
(1, 'TXN-90153', 2, 5, 'Expense', 'August Staff Payroll Batch', 'Savanna Staff', 395000.00, '2026-08-26', 'Bank transfer', 'PAY-AUG01', 'Completed', 1, 'Monthly', 'August payroll', 1),
(1, 'TXN-90154', 4, 7, 'Expense', 'AWS & SaaS Subscriptions', 'Amazon Web Services', 128000.00, '2026-08-27', 'Card', 'VISA-AUG02', 'Completed', 1, 'Monthly', 'Cloud hosting', 4),
-- September 2026
(1, 'TXN-90201', 1, 2, 'Income', 'September M-Pesa Paybill Settlement', 'Safaricom Till 524810', 840000.00, '2026-09-12', 'M-Pesa', 'MPESA-SEP01', 'Completed', 0, 'None', 'Mid-month settlement', 1),
(1, 'TXN-90202', 3, 3, 'Income', 'East Africa FinTech Advisory', 'Mombasa Port Authority', 640000.00, '2026-09-20', 'Bank transfer', 'EQ-SEP02', 'Completed', 0, 'None', 'Systems integration milestone', 1),
(1, 'TXN-90203', 2, 5, 'Expense', 'September Staff Payroll Batch', 'Savanna Staff', 402000.00, '2026-09-26', 'Bank transfer', 'PAY-SEP01', 'Completed', 1, 'Monthly', 'September payroll', 1),
(1, 'TXN-90204', 2, 6, 'Expense', 'Warehouse & Office Operations', 'Westlands Properties', 240000.00, '2026-09-28', 'Bank transfer', 'OPS-SEP02', 'Completed', 1, 'Monthly', 'Office & depot rent', 3),
-- October 2026
(1, 'TXN-90251', 1, 2, 'Income', 'October M-Pesa Collections', 'Safaricom Till 524810', 815000.00, '2026-10-14', 'M-Pesa', 'MPESA-OCT01', 'Completed', 0, 'None', 'October sales', 1),
(1, 'TXN-90252', 2, 1, 'Income', 'Kilimani Retail Group Retainer', 'Kilimani Retail Group', 580000.00, '2026-10-22', 'Bank transfer', 'KCB-OCT02', 'Completed', 1, 'Monthly', 'October retainer', 1),
(1, 'TXN-90253', 2, 5, 'Expense', 'October Staff Payroll Batch', 'Savanna Staff', 405000.00, '2026-10-26', 'Bank transfer', 'PAY-OCT01', 'Completed', 1, 'Monthly', 'October payroll', 1),
(1, 'TXN-90254', 1, 8, 'Expense', 'Nairobi Digital Campaign', 'Meta & Google Ads', 95000.00, '2026-10-29', 'Card', 'MKT-OCT02', 'Completed', 0, 'None', 'Q4 lead generation', 3),
-- November 2026
(1, 'TXN-90301', 1, 2, 'Income', 'November M-Pesa Paybill Settlement', 'Safaricom Till 524810', 920000.00, '2026-11-15', 'M-Pesa', 'MPESA-NOV01', 'Completed', 0, 'None', 'Black Friday volume', 1),
(1, 'TXN-90302', 2, 1, 'Income', 'Rift Valley & Kilimani Retainers', 'Corporate Retainers', 778800.00, '2026-11-24', 'Bank transfer', 'KCB-NOV02', 'Completed', 1, 'Monthly', 'Combined November retainers', 1),
(1, 'TXN-90303', 2, 5, 'Expense', 'November Staff Payroll Batch', 'Savanna Staff', 410500.00, '2026-11-26', 'Bank transfer', 'PAY-NOV01', 'Completed', 1, 'Monthly', 'November payroll', 1),
(1, 'TXN-90304', 2, 6, 'Expense', 'November Operations & Logistics', 'Kenya Logistics Co', 295000.00, '2026-11-28', 'Bank transfer', 'OPS-NOV02', 'Completed', 0, 'None', 'Distribution & warehousing', 3),
(1, 'TXN-90305', 4, 7, 'Expense', 'Cloud & Enterprise Licenses', 'AWS & Microsoft', 136800.00, '2026-11-29', 'Card', 'VISA-NOV03', 'Completed', 1, 'Monthly', 'Software stack', 4),
(1, 'TXN-90306', 1, 8, 'Expense', 'Q4 Partner Summit', 'KICC Events', 100150.00, '2026-11-30', 'M-Pesa', 'MKT-NOV04', 'Completed', 0, 'None', 'Partner sponsorship', 3),
-- December 2026 (Current Month)
(1, 'TXN-90458', 1, 8, 'Expense', 'East Africa FinTech Expo Booth', 'KICC Nairobi', 109500.00, '2026-12-19', 'M-Pesa', 'MPE-88412', 'Completed', 0, 'None', 'Annual fintech exhibition booth & branding', 3),
(1, 'TXN-90462', 2, 6, 'Expense', 'December Operations & Depot Logistics', 'Nairobi Freight Ltd', 255500.00, '2026-12-21', 'Bank transfer', 'KCB-44109', 'Completed', 0, 'None', 'Holiday season logistics', 3),
(1, 'TXN-90465', 3, 1, 'Income', 'Kilimani Retail Group Retainer', 'Kilimani Retail Group', 495000.00, '2026-12-22', 'Bank transfer', 'RTGS-7712', 'Completed', 1, 'Monthly', 'December monthly retainer', 1),
(1, 'TXN-90468', 2, 1, 'Income', 'Rift Valley Agri-Supply Retainer', 'Rift Valley Agri-Supply', 380000.00, '2026-12-23', 'Bank transfer', 'KCB-99104', 'Completed', 1, 'Monthly', 'December monthly retainer', 1),
(1, 'TXN-90471', 4, 7, 'Expense', 'AWS & Cloud Infrastructure', 'Amazon Web Services', 136800.00, '2026-12-24', 'Card', 'VISA-4812-DEC', 'Pending', 1, 'Monthly', 'Production cluster & backups', 4),
(1, 'TXN-90475', 1, 2, 'Income', 'December M-Pesa Paybill Collections', 'Safaricom Till 524810', 725000.00, '2026-12-25', 'M-Pesa', 'MPESA-DEC25', 'Completed', 0, 'None', 'Retail Paybill settlement', 1),
(1, 'TXN-90479', 2, 5, 'Expense', 'December Staff Payroll Batch', 'Savanna Staff', 410500.00, '2026-12-26', 'Bank transfer', 'PAY-DEC26', 'Completed', 1, 'Monthly', 'December salaries, PAYE, NHIF, NSSF', 1),
(1, 'TXN-90482', 1, 1, 'Income', 'Nairobi Logistics Q4 Retainer', 'Nairobi Logistics Ltd', 245000.00, '2026-12-27', 'M-Pesa', 'UJK9281PLQ', 'Completed', 1, 'Monthly', 'Settled via M-Pesa Paybill', 1);

INSERT INTO `budgets` (`organization_id`, `category_id`, `month_year`, `amount`, `alert_threshold`, `notes`, `created_by`) VALUES
(1, 5, '2026-12', 500000.00, 85, 'Monthly payroll & statutory cap', 1),
(1, 6, '2026-12', 350000.00, 80, 'Operations & fleet logistics budget', 1),
(1, 7, '2026-12', 200000.00, 80, 'Cloud hosting & SaaS tools', 1),
(1, 8, '2026-12', 130000.00, 80, 'Marketing campaigns & expo events', 1);

INSERT INTO `invoices` (`organization_id`, `invoice_number`, `customer_name`, `customer_email`, `issue_date`, `due_date`, `subtotal`, `vat_rate`, `vat_amount`, `total_amount`, `status`, `notes`, `created_by`) VALUES
(1, 'INV-2026-108', 'Nairobi Logistics Ltd', 'accounts@nairobilogistics.co.ke', '2026-12-10', '2026-12-30', 211206.90, 16.00, 33793.10, 245000.00, 'Paid', 'Q4 Logistics platform retainer', 1),
(1, 'INV-2026-107', 'Eldoret Grain Millers', 'finance@eldoretmillers.co.ke', '2026-12-08', '2026-12-28', 165948.28, 16.00, 26551.72, 192500.00, 'Pending', 'ERP integration milestone 2', 3),
(1, 'INV-2026-104', 'Kisumu Hardware Hub', 'payables@kisumuhardware.co.ke', '2026-12-01', '2026-12-24', 134482.76, 16.00, 21517.24, 156000.00, 'Overdue', 'Annual POS license renewal', 3);

INSERT INTO `activity_logs` (`organization_id`, `user_id`, `action`, `entity_type`, `entity_id`, `details`) VALUES
(1, 1, 'Transaction Recorded', 'transaction', 30, 'M-Pesa Paybill settlement of KES 245,000.00 from Nairobi Logistics Ltd'),
(1, 1, 'Payroll Disbursed', 'transaction', 29, 'December Staff Payroll Batch of KES 410,500.00 via KCB Corporate EFT'),
(1, 3, 'Budget Alert', 'budget', 4, 'Marketing & Events budget reached 84.2% of KES 130,000.00 limit'),
(1, 3, 'Invoice Overdue', 'invoice', 3, 'Invoice INV-2026-104 (KES 156,000.00) for Kisumu Hardware Hub is overdue');
