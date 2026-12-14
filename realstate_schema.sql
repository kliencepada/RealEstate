-- =====================================================================
--  realstate_schema.sql
--  Real Estate Property Viewing and Inquiry Management
--  Normalized to 3NF based on business rules BR1 - BR5.
--
--  Target: MySQL / MariaDB (XAMPP / phpMyAdmin)
--  How to import:
--    1) Open phpMyAdmin  ->  Databases  ->  Create database "realstate"
--       (collation utf8mb4_unicode_ci)
--    2) Select the "realstate" database  ->  Import  ->  choose this file
--       ->  Go
--    (Or run:  mysql -u root -p realstate < realstate_schema.sql )
-- =====================================================================

DROP DATABASE IF EXISTS `realstate`;
CREATE DATABASE `realstate`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE `realstate`;

-- ---------------------------------------------------------------------
--  USERS  (application login accounts; password stored as bcrypt hash)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `username`      VARCHAR(60)  NOT NULL UNIQUE,
  `email`         VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('admin','agent') NOT NULL DEFAULT 'agent',
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  OWNERS  (property owners, BR1)
-- ---------------------------------------------------------------------
CREATE TABLE `owners` (
  `owner_id`   INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(120) NOT NULL,
  `phone`      VARCHAR(30)  NULL,
  `email`      VARCHAR(120) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  AGENTS  (real-estate brokers, BR4)
-- ---------------------------------------------------------------------
CREATE TABLE `agents` (
  `agent_id`   INT AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(120) NOT NULL,
  `phone`      VARCHAR(30)  NULL,
  `email`      VARCHAR(120) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  PROPERTIES  (BR1: unique property_id, address, type, owner, asking price)
--  status ENUM enforces BR5 vocabulary: Active | Sold | Withdrawn
-- ---------------------------------------------------------------------
CREATE TABLE `properties` (
  `property_id`   INT AUTO_INCREMENT PRIMARY KEY,
  `property_code` VARCHAR(20)  NOT NULL UNIQUE,
  `address`       VARCHAR(200) NOT NULL,
  `type`          ENUM('House','Condo','Lot','Commercial','Apartment') NOT NULL,
  `asking_price`  DECIMAL(12,2) NOT NULL,
  `status`        ENUM('Active','Sold','Withdrawn') NOT NULL DEFAULT 'Active',
  `owner_id`      INT NOT NULL,
  `agent_id`      INT NOT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_property_owner`
    FOREIGN KEY (`owner_id`) REFERENCES `owners`(`owner_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_property_agent`
    FOREIGN KEY (`agent_id`) REFERENCES `agents`(`agent_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  BUYERS  (BR2: unique buyer_id, may inquire on many properties)
-- ---------------------------------------------------------------------
CREATE TABLE `buyers` (
  `buyer_id`   INT AUTO_INCREMENT PRIMARY KEY,
  `buyer_code` VARCHAR(20)  NOT NULL UNIQUE,
  `name`       VARCHAR(120) NOT NULL,
  `phone`      VARCHAR(30)  NULL,
  `email`      VARCHAR(120) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  INQUIRIES / VIEWINGS
--  BR3: one property may receive many inquiries/viewings.
--  BR4: each viewing records one property, one buyer, one agent, a date
--       and a status.
--  BR5: enforced by trigger trg_inquiry_before_insert (see below).
-- ---------------------------------------------------------------------
CREATE TABLE `inquiries` (
  `inquiry_id`      INT AUTO_INCREMENT PRIMARY KEY,
  `inquiry_code`    VARCHAR(20)  NOT NULL UNIQUE,
  `property_id`     INT NOT NULL,
  `buyer_id`        INT NOT NULL,
  `agent_id`        INT NOT NULL,
  `viewing_date`    DATE NOT NULL,
  `viewing_status`  ENUM('Scheduled','Completed','Cancelled','Rescheduled')
                       NOT NULL DEFAULT 'Scheduled',
  `notes`           VARCHAR(255) NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_inquiry_property`
    FOREIGN KEY (`property_id`) REFERENCES `properties`(`property_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_inquiry_buyer`
    FOREIGN KEY (`buyer_id`) REFERENCES `buyers`(`buyer_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_inquiry_agent`
    FOREIGN KEY (`agent_id`) REFERENCES `agents`(`agent_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  INDEXES for common lookups
-- ---------------------------------------------------------------------
CREATE INDEX idx_property_status   ON `properties`(`status`);
CREATE INDEX idx_inquiry_property  ON `inquiries`(`property_id`);
CREATE INDEX idx_inquiry_buyer     ON `inquiries`(`buyer_id`);
CREATE INDEX idx_inquiry_status    ON `inquiries`(`viewing_status`);

-- ---------------------------------------------------------------------
--  TRIGGER  --  enforces BR5:
--  A property marked "Sold" or "Withdrawn" cannot accept new viewings.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS `trg_inquiry_before_insert`;
DELIMITER $$
CREATE TRIGGER `trg_inquiry_before_insert`
BEFORE INSERT ON `inquiries`
FOR EACH ROW
BEGIN
  DECLARE v_status VARCHAR(20) DEFAULT NULL;
  SELECT `status` INTO v_status
  FROM `properties`
  WHERE `property_id` = NEW.`property_id`;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Property does not exist.';
  ELSEIF v_status IN ('Sold','Withdrawn') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT =
        'BR5 violation: property is Sold or Withdrawn and cannot receive new viewings.';
  END IF;
END$$
DELIMITER ;

-- ---------------------------------------------------------------------
--  VIEW  --  denormalized inquiry report (matches the original spreadsheet)
-- ---------------------------------------------------------------------
DROP VIEW IF EXISTS `v_inquiry_report`;
CREATE VIEW `v_inquiry_report` AS
SELECT
  i.`inquiry_code`   AS `Inquiry ID`,
  b.`buyer_code`     AS `Buyer ID`,
  b.`name`           AS `Buyer Name`,
  b.`phone`          AS `Phone`,
  p.`property_code`  AS `Property ID`,
  p.`address`        AS `Property Address`,
  p.`type`           AS `Type`,
  p.`asking_price`   AS `Asking Price`,
  a.`agent_id`       AS `Agent ID`,
  a.`name`           AS `Agent Name`,
  i.`viewing_date`   AS `Viewing Date`,
  i.`viewing_status` AS `Viewing Status`
FROM `inquiries` i
JOIN `properties` p ON p.`property_id` = i.`property_id`
JOIN `buyers`     b ON b.`buyer_id`    = i.`buyer_id`
JOIN `agents`     a ON a.`agent_id`    = i.`agent_id`;

-- =====================================================================
--  SEED DATA
-- =====================================================================

-- Default admin account (username: admin / password: admin123)
-- Hash generated with password_hash('admin123', PASSWORD_DEFAULT).
-- PHP password_verify() accepts both $2y$ and $2b$ prefixes.
INSERT INTO `users` (`username`, `email`, `password_hash`, `role`) VALUES
('admin', 'admin@realstate.local',
 '$2b$10$wPqNovfhzP9yQ4cxUJ.hzeN4nVDfsNV5olz5NdYB6z7v6gp4JWMCu',
 'admin');

-- Owners
INSERT INTO `owners` (`name`, `phone`, `email`) VALUES
('Maple Holdings Inc.', '+63-917-111-2222', 'maple@holdings.test'),
('Pine Estate Group',  '+63-917-333-4444', 'pine@estate.test'),
('Cedar Dev Corp.',     '+63-917-555-6666', 'cedar@dev.test');

-- Agents
INSERT INTO `agents` (`name`, `phone`, `email`) VALUES
('Nia Yu',  '0917-100-0001', 'nia.yu@realstate.test'),
('Sam Tan', '0917-100-0002', 'sam.tan@realstate.test');

-- Properties
INSERT INTO `properties`
  (`property_code`, `address`, `type`, `asking_price`, `status`, `owner_id`, `agent_id`) VALUES
('PR-01', 'Maple St, Quezon City',     'House',  3200000.00, 'Active',   1, 1),
('PR-02', 'Pine Ave, Antipolo',        'Lot',    1800000.00, 'Active',   2, 2),
('PR-03', 'Cedar Rd, Makati',          'Condo',  2500000.00, 'Active',   3, 1),
('PR-04', 'Birch Ln, Taguig',          'House',  5400000.00, 'Active',   1, 2),
('PR-05', 'Oak Blvd, Pasig',           'Lot',     950000.00, 'Withdrawn',2, 1);

-- Buyers
INSERT INTO `buyers` (`buyer_code`, `name`, `phone`, `email`) VALUES
('B-01', 'Ella Cruz',   '0917-200-0001', 'ella.cruz@test.test'),
('B-02', 'Jon Lim',     '0917-200-0002', 'jon.lim@test.test'),
('B-03', 'Liz Ong',     '0917-200-0003', 'liz.ong@test.test'),
('B-04', 'Max Santos',  '0917-200-0004', 'max.santos@test.test');

-- Inquiries / viewings  (mirror of the original spreadsheet)
INSERT INTO `inquiries`
  (`inquiry_code`, `property_id`, `buyer_id`, `agent_id`, `viewing_date`, `viewing_status`, `notes`) VALUES
('INC-01', 1, 1, 1, '2026-10-11', 'Scheduled',  NULL),
('INC-02', 2, 2, 2, '2026-10-13', 'Completed',  NULL),
('INC-03', 3, 3, 1, '2026-10-15', 'Scheduled',  'Buyer prefers afternoon.'),
('INC-04', 1, 4, 2, '2026-10-18', 'Cancelled',  'Buyer rescheduled.'),
('INC-05', 3, 1, 1, '2026-10-20', 'Scheduled',  NULL),
('INC-06', 4, 2, 2, '2026-10-20', 'Scheduled',  NULL);

-- =====================================================================
--  END OF SCHEMA
-- =====================================================================
