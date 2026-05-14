-- ============================================================
-- Animal Bite Treatment Center - Inventory Management System
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS `inventory_abtc`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `inventory_abtc`;

-- ============================================================
-- TABLE: roles
-- ============================================================
CREATE TABLE IF NOT EXISTS `roles` (
  `id`         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(50)      NOT NULL,
  `label`      VARCHAR(100)     NOT NULL,
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`name`, `label`) VALUES
  ('admin',             'Administrator'),
  ('staff',             'Staff'),
  ('inventory_officer', 'Inventory Officer');

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `role_id`       TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `first_name`    VARCHAR(100)     NOT NULL,
  `last_name`     VARCHAR(100)     NOT NULL,
  `email`         VARCHAR(191)     NOT NULL,
  `password_hash` VARCHAR(255)     NOT NULL,
  `is_active`     TINYINT(1)       NOT NULL DEFAULT 1,
  `last_login`    DATETIME                  DEFAULT NULL,
  `created_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin — password: Admin@1234
INSERT INTO `users` (`role_id`, `first_name`, `last_name`, `email`, `password_hash`) VALUES
  (1, 'System', 'Administrator', 'admin@abtc.local',
   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ============================================================
-- TABLE: categories
-- ============================================================
CREATE TABLE IF NOT EXISTS `categories` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)      NOT NULL,
  `created_at` TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`) VALUES
  ('Anti-Rabies Vaccine'),
  ('Immunoglobulin'),
  ('Tetanus Toxoid'),
  ('Wound Care Supplies'),
  ('PPE & Safety'),
  ('Syringes & Needles'),
  ('Other Medicines');

-- ============================================================
-- TABLE: items (vaccines & supplies)
-- ============================================================
CREATE TABLE IF NOT EXISTS `items` (
  `id`                INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `category_id`       SMALLINT UNSIGNED NOT NULL,
  `barcode`           VARCHAR(100)               DEFAULT NULL,
  `name`              VARCHAR(200)      NOT NULL,
  `brand`             VARCHAR(100)               DEFAULT NULL,
  `unit`              VARCHAR(50)       NOT NULL DEFAULT 'vial',
  `description`       TEXT                       DEFAULT NULL,
  `storage_temp`      VARCHAR(50)                DEFAULT NULL COMMENT 'e.g. 2-8 C',
  `reorder_level`     INT UNSIGNED      NOT NULL DEFAULT 10,
  `current_stock`     INT UNSIGNED      NOT NULL DEFAULT 0,
  `unit_cost`         DECIMAL(10,2)              DEFAULT 0.00,
  `is_active`         TINYINT(1)        NOT NULL DEFAULT 1,
  `created_by`        INT UNSIGNED               DEFAULT NULL,
  `created_at`        TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_items_barcode` (`barcode`),
  KEY `idx_items_category`      (`category_id`),
  KEY `idx_items_stock`         (`current_stock`),
  CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_items_creator` FOREIGN KEY (`created_by`)   REFERENCES `users`      (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `items` (`category_id`,`barcode`,`name`,`brand`,`unit`,`storage_temp`,`reorder_level`,`current_stock`,`unit_cost`) VALUES
  (1,'ARV-001','Rabies Vaccine (PCECV)','Rabipur','vial','2-8°C',20,45,850.00),
  (1,'ARV-002','Rabies Vaccine (PVRV)','Verorab','vial','2-8°C',20,8,920.00),
  (2,'ERG-001','Equine Rabies Immunoglobulin','Berirab','vial','2-8°C',10,3,2500.00),
  (2,'HRG-001','Human Rabies Immunoglobulin','Imogam','vial','2-8°C',10,12,3200.00),
  (3,'TT-001','Tetanus Toxoid','Generic','vial','2-8°C',15,30,120.00),
  (4,'WC-001','Povidone Iodine 10%','Betadine','bottle','Room Temp',25,18,85.00),
  (6,'SY-001','Syringe 1mL with Needle','BD','piece','Room Temp',100,250,12.00);

-- ============================================================
-- TABLE: suppliers
-- ============================================================
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(200) NOT NULL,
  `contact`    VARCHAR(100)          DEFAULT NULL,
  `phone`      VARCHAR(50)           DEFAULT NULL,
  `email`      VARCHAR(191)          DEFAULT NULL,
  `address`    TEXT                  DEFAULT NULL,
  `is_active`  TINYINT(1)  NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `suppliers` (`name`,`contact`,`phone`,`email`) VALUES
  ('DOH Central Warehouse','Maria Santos','02-8651-7800','warehouse@doh.gov.ph'),
  ('PhilHealth Supply Center','Juan Dela Cruz','02-8441-7442','supply@philhealth.gov.ph'),
  ('Metro Drug Inc.','Ana Reyes','02-8888-1234','procurement@metrodrug.com');

-- ============================================================
-- TABLE: stock_in
-- ============================================================
CREATE TABLE IF NOT EXISTS `stock_in` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id`         INT UNSIGNED NOT NULL,
  `supplier_id`     INT UNSIGNED          DEFAULT NULL,
  `quantity`        INT UNSIGNED NOT NULL,
  `unit_cost`       DECIMAL(10,2)         DEFAULT 0.00,
  `lot_number`      VARCHAR(100)          DEFAULT NULL,
  `expiry_date`     DATE                  DEFAULT NULL,
  `received_by`     INT UNSIGNED          DEFAULT NULL,
  `remarks`         TEXT                  DEFAULT NULL,
  `reference_no`    VARCHAR(100)          DEFAULT NULL,
  `transaction_date` DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at`      TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_si_item`    (`item_id`),
  KEY `idx_si_date`    (`transaction_date`),
  KEY `idx_si_supplier`(`supplier_id`),
  CONSTRAINT `fk_si_item`     FOREIGN KEY (`item_id`)     REFERENCES `items`     (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_si_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_si_user`     FOREIGN KEY (`received_by`) REFERENCES `users`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: stock_out
-- ============================================================
CREATE TABLE IF NOT EXISTS `stock_out` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `item_id`          INT UNSIGNED  NOT NULL,
  `quantity`         INT UNSIGNED  NOT NULL,
  `patient_name`     VARCHAR(200)           DEFAULT NULL,
  `patient_id_no`    VARCHAR(100)           DEFAULT NULL,
  `dispensed_by`     INT UNSIGNED           DEFAULT NULL,
  `purpose`          ENUM('patient_use','expiry_disposal','transfer','adjustment','other') NOT NULL DEFAULT 'patient_use',
  `remarks`          TEXT                   DEFAULT NULL,
  `transaction_date` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_so_item` (`item_id`),
  KEY `idx_so_date` (`transaction_date`),
  CONSTRAINT `fk_so_item` FOREIGN KEY (`item_id`)      REFERENCES `items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_so_user` FOREIGN KEY (`dispensed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: stock_logs  (audit trail for stock movements)
-- ============================================================
CREATE TABLE IF NOT EXISTS `stock_logs` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id`         INT UNSIGNED    NOT NULL,
  `movement_type`   ENUM('in','out','adjustment') NOT NULL,
  `quantity`        INT             NOT NULL COMMENT 'Positive=in, negative=out',
  `stock_before`    INT UNSIGNED    NOT NULL,
  `stock_after`     INT UNSIGNED    NOT NULL,
  `reference_type`  VARCHAR(50)             DEFAULT NULL COMMENT 'stock_in | stock_out',
  `reference_id`    INT UNSIGNED            DEFAULT NULL,
  `performed_by`    INT UNSIGNED            DEFAULT NULL,
  `notes`           TEXT                    DEFAULT NULL,
  `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sl_item` (`item_id`),
  KEY `idx_sl_date` (`created_at`),
  CONSTRAINT `fk_sl_item` FOREIGN KEY (`item_id`)      REFERENCES `items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sl_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: low_stock_alerts
-- ============================================================
CREATE TABLE IF NOT EXISTS `low_stock_alerts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id`      INT UNSIGNED NOT NULL,
  `stock_at_alert` INT UNSIGNED NOT NULL,
  `reorder_level`  INT UNSIGNED NOT NULL,
  `is_resolved`  TINYINT(1)   NOT NULL DEFAULT 0,
  `resolved_at`  DATETIME              DEFAULT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lsa_item`     (`item_id`),
  KEY `idx_lsa_resolved` (`is_resolved`),
  CONSTRAINT `fk_lsa_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: audit_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED             DEFAULT NULL,
  `action`      VARCHAR(100)    NOT NULL,
  `module`      VARCHAR(100)    NOT NULL,
  `target_id`   INT UNSIGNED             DEFAULT NULL,
  `old_values`  JSON                     DEFAULT NULL,
  `new_values`  JSON                     DEFAULT NULL,
  `ip_address`  VARCHAR(45)              DEFAULT NULL,
  `user_agent`  TEXT                     DEFAULT NULL,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_user`   (`user_id`),
  KEY `idx_al_action` (`action`),
  KEY `idx_al_date`   (`created_at`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- STORED PROCEDURE 1: sp_stock_in
-- Records stock-in transaction and updates item stock
-- ============================================================
DELIMITER $$

CREATE PROCEDURE `sp_stock_in`(
  IN  p_item_id         INT UNSIGNED,
  IN  p_supplier_id     INT UNSIGNED,
  IN  p_quantity        INT UNSIGNED,
  IN  p_unit_cost       DECIMAL(10,2),
  IN  p_lot_number      VARCHAR(100),
  IN  p_expiry_date     DATE,
  IN  p_received_by     INT UNSIGNED,
  IN  p_remarks         TEXT,
  IN  p_reference_no    VARCHAR(100),
  OUT p_new_stock_in_id INT UNSIGNED,
  OUT p_new_stock       INT UNSIGNED,
  OUT p_error_msg       VARCHAR(500)
)
BEGIN
  DECLARE v_stock_before INT UNSIGNED DEFAULT 0;
  DECLARE v_stock_after  INT UNSIGNED DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    GET DIAGNOSTICS CONDITION 1 p_error_msg = MESSAGE_TEXT;
    SET p_new_stock_in_id = 0;
    SET p_new_stock = 0;
  END;

  SET p_error_msg = '';

  IF p_quantity = 0 THEN
    SET p_error_msg = 'Quantity must be greater than zero.';
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Quantity must be greater than zero.';
  END IF;

  START TRANSACTION;

    SELECT `current_stock` INTO v_stock_before
    FROM `items`
    WHERE `id` = p_item_id
    FOR UPDATE;

    SET v_stock_after = v_stock_before + p_quantity;

    -- Insert stock_in record
    INSERT INTO `stock_in`
      (`item_id`,`supplier_id`,`quantity`,`unit_cost`,`lot_number`,`expiry_date`,
       `received_by`,`remarks`,`reference_no`)
    VALUES
      (p_item_id, p_supplier_id, p_quantity, p_unit_cost, p_lot_number, p_expiry_date,
       p_received_by, p_remarks, p_reference_no);

    SET p_new_stock_in_id = LAST_INSERT_ID();

    -- Update item stock
    UPDATE `items`
    SET `current_stock` = v_stock_after,
        `unit_cost`      = IF(p_unit_cost > 0, p_unit_cost, `unit_cost`)
    WHERE `id` = p_item_id;

    -- Insert stock log
    INSERT INTO `stock_logs`
      (`item_id`,`movement_type`,`quantity`,`stock_before`,`stock_after`,
       `reference_type`,`reference_id`,`performed_by`)
    VALUES
      (p_item_id,'in',p_quantity,v_stock_before,v_stock_after,
       'stock_in',p_new_stock_in_id,p_received_by);

    SET p_new_stock = v_stock_after;

  COMMIT;
END$$

-- ============================================================
-- STORED PROCEDURE 2: sp_stock_out
-- Records stock-out transaction and updates item stock
-- ============================================================
CREATE PROCEDURE `sp_stock_out`(
  IN  p_item_id        INT UNSIGNED,
  IN  p_quantity       INT UNSIGNED,
  IN  p_patient_name   VARCHAR(200),
  IN  p_patient_id_no  VARCHAR(100),
  IN  p_dispensed_by   INT UNSIGNED,
  IN  p_purpose        VARCHAR(50),
  IN  p_remarks        TEXT,
  OUT p_new_stock_out_id INT UNSIGNED,
  OUT p_new_stock       INT UNSIGNED,
  OUT p_error_msg       VARCHAR(500)
)
BEGIN
  DECLARE v_stock_before INT UNSIGNED DEFAULT 0;
  DECLARE v_stock_after  INT UNSIGNED DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    GET DIAGNOSTICS CONDITION 1 p_error_msg = MESSAGE_TEXT;
    SET p_new_stock_out_id = 0;
    SET p_new_stock = 0;
  END;

  SET p_error_msg = '';

  IF p_quantity = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Quantity must be greater than zero.';
  END IF;

  START TRANSACTION;

    SELECT `current_stock` INTO v_stock_before
    FROM `items`
    WHERE `id` = p_item_id
    FOR UPDATE;

    IF v_stock_before < p_quantity THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient stock for this transaction.';
    END IF;

    SET v_stock_after = v_stock_before - p_quantity;

    INSERT INTO `stock_out`
      (`item_id`,`quantity`,`patient_name`,`patient_id_no`,`dispensed_by`,`purpose`,`remarks`)
    VALUES
      (p_item_id, p_quantity, p_patient_name, p_patient_id_no, p_dispensed_by, p_purpose, p_remarks);

    SET p_new_stock_out_id = LAST_INSERT_ID();

    UPDATE `items`
    SET `current_stock` = v_stock_after
    WHERE `id` = p_item_id;

    INSERT INTO `stock_logs`
      (`item_id`,`movement_type`,`quantity`,`stock_before`,`stock_after`,
       `reference_type`,`reference_id`,`performed_by`)
    VALUES
      (p_item_id,'out',-p_quantity,v_stock_before,v_stock_after,
       'stock_out',p_new_stock_out_id,p_dispensed_by);

    SET p_new_stock = v_stock_after;

  COMMIT;
END$$

-- ============================================================
-- STORED PROCEDURE 3: sp_dashboard_summary
-- Returns aggregated stats for the dashboard
-- ============================================================
CREATE PROCEDURE `sp_dashboard_summary`()
BEGIN
  SELECT
    (SELECT COUNT(*) FROM `items` WHERE `is_active` = 1)                             AS total_items,
    (SELECT COALESCE(SUM(`current_stock`),0) FROM `items` WHERE `is_active` = 1)     AS total_stock,
    (SELECT COUNT(*) FROM `items` WHERE `is_active` = 1 AND `current_stock` <= `reorder_level`) AS low_stock_count,
    (SELECT COUNT(*) FROM `items` WHERE `is_active` = 1 AND `current_stock` = 0)     AS out_of_stock_count,
    (SELECT COALESCE(SUM(`quantity`),0) FROM `stock_in`  WHERE DATE(`transaction_date`) = CURDATE()) AS stock_in_today,
    (SELECT COALESCE(SUM(`quantity`),0) FROM `stock_out` WHERE DATE(`transaction_date`) = CURDATE()) AS stock_out_today,
    (SELECT COALESCE(SUM(`quantity`),0) FROM `stock_in`  WHERE YEARWEEK(`transaction_date`,1) = YEARWEEK(NOW(),1)) AS stock_in_week,
    (SELECT COALESCE(SUM(`quantity`),0) FROM `stock_out` WHERE YEARWEEK(`transaction_date`,1) = YEARWEEK(NOW(),1)) AS stock_out_week;
END$$

DELIMITER ;

-- ============================================================
-- TRIGGER 1: trg_low_stock_alert_after_out
-- Fires after stock_out update; creates low-stock alert
-- ============================================================
DELIMITER $$

CREATE TRIGGER `trg_low_stock_alert_after_update`
AFTER UPDATE ON `items`
FOR EACH ROW
BEGIN
  IF NEW.current_stock <= NEW.reorder_level AND NEW.current_stock < OLD.current_stock THEN
    -- Only insert if no unresolved alert exists for this item
    IF NOT EXISTS (
      SELECT 1 FROM `low_stock_alerts`
      WHERE `item_id` = NEW.id AND `is_resolved` = 0
    ) THEN
      INSERT INTO `low_stock_alerts` (`item_id`, `stock_at_alert`, `reorder_level`)
      VALUES (NEW.id, NEW.current_stock, NEW.reorder_level);
    END IF;
  END IF;

  -- Auto-resolve if stock goes above reorder level
  IF NEW.current_stock > NEW.reorder_level THEN
    UPDATE `low_stock_alerts`
    SET `is_resolved` = 1, `resolved_at` = NOW()
    WHERE `item_id` = NEW.id AND `is_resolved` = 0;
  END IF;
END$$

-- ============================================================
-- TRIGGER 2: trg_audit_items_update
-- Logs changes to item records
-- ============================================================
CREATE TRIGGER `trg_audit_items_update`
AFTER UPDATE ON `items`
FOR EACH ROW
BEGIN
  IF OLD.name != NEW.name OR OLD.current_stock != NEW.current_stock
     OR OLD.reorder_level != NEW.reorder_level OR OLD.is_active != NEW.is_active THEN
    INSERT INTO `audit_logs`
      (`action`, `module`, `target_id`, `old_values`, `new_values`)
    VALUES (
      'UPDATE',
      'items',
      NEW.id,
      JSON_OBJECT(
        'name', OLD.name,
        'current_stock', OLD.current_stock,
        'reorder_level', OLD.reorder_level,
        'is_active', OLD.is_active
      ),
      JSON_OBJECT(
        'name', NEW.name,
        'current_stock', NEW.current_stock,
        'reorder_level', NEW.reorder_level,
        'is_active', NEW.is_active
      )
    );
  END IF;
END$$

-- ============================================================
-- TRIGGER 3: trg_audit_users_update
-- Logs changes to user records
-- ============================================================
CREATE TRIGGER `trg_audit_users_update`
AFTER UPDATE ON `users`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`action`, `module`, `target_id`, `old_values`, `new_values`)
  VALUES (
    'UPDATE',
    'users',
    NEW.id,
    JSON_OBJECT('is_active', OLD.is_active, 'role_id', OLD.role_id),
    JSON_OBJECT('is_active', NEW.is_active, 'role_id', NEW.role_id)
  );
END$$

DELIMITER ;

-- ============================================================
-- VIEW: vw_inventory_summary
-- ============================================================
CREATE OR REPLACE VIEW `vw_inventory_summary` AS
SELECT
  i.id,
  i.barcode,
  i.name,
  c.name          AS category,
  i.brand,
  i.unit,
  i.current_stock,
  i.reorder_level,
  i.unit_cost,
  i.storage_temp,
  i.is_active,
  CASE
    WHEN i.current_stock = 0            THEN 'out_of_stock'
    WHEN i.current_stock <= i.reorder_level THEN 'low_stock'
    ELSE                                     'adequate'
  END             AS stock_status,
  (i.current_stock * i.unit_cost) AS stock_value
FROM `items` i
JOIN `categories` c ON c.id = i.category_id;

-- ============================================================
-- VIEW: vw_recent_transactions
-- ============================================================
CREATE OR REPLACE VIEW `vw_recent_transactions` AS
SELECT
  'in'                      AS type,
  si.id                     AS transaction_id,
  i.name                    AS item_name,
  i.barcode,
  si.quantity,
  CONCAT(u.first_name,' ',u.last_name) AS performed_by,
  si.transaction_date,
  si.remarks
FROM `stock_in` si
JOIN `items` i ON i.id = si.item_id
LEFT JOIN `users` u ON u.id = si.received_by

UNION ALL

SELECT
  'out'                     AS type,
  so.id                     AS transaction_id,
  i.name                    AS item_name,
  i.barcode,
  so.quantity,
  CONCAT(u.first_name,' ',u.last_name) AS performed_by,
  so.transaction_date,
  so.remarks
FROM `stock_out` so
JOIN `items` i ON i.id = so.item_id
LEFT JOIN `users` u ON u.id = so.dispensed_by;

-- ============================================================
-- NEW: Purchase Orders (added for PO feature)
-- ============================================================
CREATE TABLE IF NOT EXISTS `purchase_orders` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `po_number`    VARCHAR(50)  NOT NULL,
  `supplier_id`  INT UNSIGNED NOT NULL,
  `status`       ENUM('pending','approved','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `notes`        TEXT         DEFAULT NULL,
  `created_by`   INT UNSIGNED DEFAULT NULL,
  `approved_by`  INT UNSIGNED DEFAULT NULL,
  `delivered_at` DATETIME     DEFAULT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_number` (`po_number`),
  KEY `idx_po_status`   (`status`),
  KEY `idx_po_supplier` (`supplier_id`),
  CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_po_creator`  FOREIGN KEY (`created_by`)  REFERENCES `users`     (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_po_approver` FOREIGN KEY (`approved_by`) REFERENCES `users`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_order_items` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `purchase_order_id` INT UNSIGNED  NOT NULL,
  `item_id`           INT UNSIGNED  NOT NULL,
  `quantity_ordered`  INT UNSIGNED  NOT NULL,
  `unit_cost`         DECIMAL(10,2) DEFAULT 0.00,
  `lot_number`        VARCHAR(100)  DEFAULT NULL,
  `expiry_date`       DATE          DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_poi_po`   (`purchase_order_id`),
  KEY `idx_poi_item` (`item_id`),
  CONSTRAINT `fk_poi_po`   FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_poi_item` FOREIGN KEY (`item_id`)           REFERENCES `items`           (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- NEW: Expiry tracking view
-- ============================================================
CREATE OR REPLACE VIEW `vw_expiry_tracking` AS
SELECT
  si.id,
  i.name           AS item_name,
  i.barcode,
  i.unit,
  c.name           AS category,
  s.name           AS supplier_name,
  si.lot_number,
  si.expiry_date,
  si.quantity,
  DATEDIFF(si.expiry_date, CURDATE()) AS days_until_expiry,
  CASE
    WHEN si.expiry_date < CURDATE()                              THEN 'expired'
    WHEN DATEDIFF(si.expiry_date, CURDATE()) <= 30               THEN 'expiring_soon'
    WHEN DATEDIFF(si.expiry_date, CURDATE()) BETWEEN 31 AND 90  THEN 'expiring_3months'
    ELSE 'ok'
  END AS expiry_status
FROM stock_in si
JOIN items i ON i.id = si.item_id
JOIN categories c ON c.id = i.category_id
LEFT JOIN suppliers s ON s.id = si.supplier_id
WHERE si.expiry_date IS NOT NULL
ORDER BY si.expiry_date ASC;
