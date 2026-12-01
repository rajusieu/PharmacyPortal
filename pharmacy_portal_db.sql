-- ============================================================
-- CIS 344 Final Project: Pharmacy Portal 2.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS pharmacy_portal_db;
USE pharmacy_portal_db;

DROP VIEW IF EXISTS PatientPrescriptionSummaryView;
DROP VIEW IF EXISTS MedicationInventoryView;
DROP PROCEDURE IF EXISTS ProcessSale;
DROP PROCEDURE IF EXISTS AddOrUpdateUser;
DROP TRIGGER IF EXISTS trg_prevent_negative_inventory_insert;
DROP TRIGGER IF EXISTS trg_prevent_negative_inventory_update;

DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Prescriptions;
DROP TABLE IF EXISTS Medications;
DROP TABLE IF EXISTS Users;


-- 1. TABLES (Primary Keys, Foreign Keys & UNIQUE Constraints)
CREATE TABLE Users (
    userId INT(11) NOT NULL AUTO_INCREMENT,
    userName VARCHAR(45) NOT NULL,
    contactInfo VARCHAR(150) NOT NULL,
    userType ENUM('patient', 'pharmacist') NOT NULL,
    PRIMARY KEY (userId),
    UNIQUE KEY uq_users_userName (userName)
) ENGINE=InnoDB;

CREATE TABLE Medications (
    medicationId INT(11) NOT NULL AUTO_INCREMENT,
    medicationName VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    manufacturer VARCHAR(100) NOT NULL,
    unitPrice DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (medicationId)
) ENGINE=InnoDB;

CREATE TABLE Prescriptions (
    prescriptionId INT(11) NOT NULL AUTO_INCREMENT,
    userId INT(11) NOT NULL,
    medicationId INT(11) NOT NULL,
    prescribedDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dosageInstructions VARCHAR(200) NOT NULL,
    quantity INT(11) NOT NULL,
    refillCount INT(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (prescriptionId),
    CONSTRAINT fk_prescriptions_user
        FOREIGN KEY (userId) REFERENCES Users(userId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_prescriptions_medication
        FOREIGN KEY (medicationId) REFERENCES Medications(medicationId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE Inventory (
    inventoryId INT(11) NOT NULL AUTO_INCREMENT,
    medicationId INT(11) NOT NULL,
    quantityAvailable INT(11) NOT NULL DEFAULT 0,
    lastUpdated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (inventoryId),
    UNIQUE KEY uq_inventory_medicationId (medicationId),
    CONSTRAINT fk_inventory_medication
        FOREIGN KEY (medicationId) REFERENCES Medications(medicationId)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Sales (
    saleId INT(11) NOT NULL AUTO_INCREMENT,
    prescriptionId INT(11) NOT NULL,
    saleDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantitySold INT(11) NOT NULL,
    saleAmount DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (saleId),
    CONSTRAINT fk_sales_prescription
        FOREIGN KEY (prescriptionId) REFERENCES Prescriptions(prescriptionId)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;


-- 2. SAMPLE SEED DATA
INSERT INTO Users (userName, contactInfo, userType) VALUES
('jdoe_patient', 'jdoe@example.com', 'patient'),
('asmith_patient', 'asmith@example.com', 'patient'),
('rpatel_pharm', 'rpatel@pharmacy.com', 'pharmacist');

INSERT INTO Medications (medicationName, dosage, manufacturer, unitPrice) VALUES
('Lisinopril', '10mg', 'Lannett', 12.50),
('Amoxicillin', '500mg', 'Sandoz', 18.00),
('Atorvastatin', '20mg', 'Pfizer', 24.00);

INSERT INTO Inventory (medicationId, quantityAvailable, lastUpdated) VALUES
(1, 120, NOW()),
(2, 60, NOW()),
(3, 85, NOW());

INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
(1, 1, NOW(), 'Take 1 tablet by mouth once daily', 30, 2),
(2, 2, NOW(), 'Take 1 capsule three times daily for 10 days', 30, 0),
(1, 3, NOW(), 'Take 1 tablet at bedtime', 30, 3);

INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
(1, NOW(), 30, 375.00),
(2, NOW(), 30, 540.00),
(3, NOW(), 30, 720.00);

-- 3. VIEWS
CREATE VIEW MedicationInventoryView AS
SELECT
    m.medicationId,
    m.medicationName,
    m.dosage,
    m.manufacturer,
    i.quantityAvailable
FROM Medications m
JOIN Inventory i ON m.medicationId = i.medicationId;

CREATE VIEW PatientPrescriptionSummaryView AS
SELECT
    u.userName AS patientUserName,
    m.medicationName,
    p.prescribedDate,
    p.quantity,
    p.refillCount
FROM Prescriptions p
JOIN Users u ON p.userId = u.userId
JOIN Medications m ON p.medicationId = m.medicationId;

-- 4. TRIGGERS & STORED PROCEDURES
DELIMITER $$

CREATE TRIGGER trg_prevent_negative_inventory_insert
BEFORE INSERT ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory quantityAvailable cannot be negative.';
    END IF;
END$$

CREATE TRIGGER trg_prevent_negative_inventory_update
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory quantityAvailable cannot be negative.';
    END IF;
END$$

CREATE PROCEDURE ProcessSale(
    IN p_prescriptionId INT,
    IN p_quantitySold INT
)
BEGIN
    DECLARE v_medicationId INT;
    DECLARE v_unitPrice DECIMAL(10,2);
    DECLARE v_available INT;
    DECLARE v_saleAmount DECIMAL(10,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Quantity sold must be greater than zero.';
    END IF;

    START TRANSACTION;

    SELECT p.medicationId, m.unitPrice
      INTO v_medicationId, v_unitPrice
      FROM Prescriptions p
      JOIN Medications m ON p.medicationId = m.medicationId
     WHERE p.prescriptionId = p_prescriptionId;

    IF v_medicationId IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Prescription not found.';
    END IF;

    SELECT quantityAvailable
      INTO v_available
      FROM Inventory
     WHERE medicationId = v_medicationId
     FOR UPDATE;

    IF v_available IS NULL OR v_available < p_quantitySold THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Insufficient inventory stock for sale.';
    END IF;

    SET v_saleAmount = p_quantitySold * v_unitPrice;

    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold, v_saleAmount);

    UPDATE Inventory
       SET quantityAvailable = quantityAvailable - p_quantitySold,
           lastUpdated = NOW()
     WHERE medicationId = v_medicationId;

    COMMIT;
END$$

CREATE PROCEDURE AddOrUpdateUser(
    IN p_userName VARCHAR(45),
    IN p_contactInfo VARCHAR(150),
    IN p_userType VARCHAR(20)
)
BEGIN
    IF p_userName IS NULL OR TRIM(p_userName) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Username cannot be empty.';
    END IF;

    IF p_userType NOT IN ('patient', 'pharmacist') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Invalid user type. Must be patient or pharmacist.';
    END IF;

    IF EXISTS (SELECT 1 FROM Users WHERE userName = p_userName) THEN
        UPDATE Users
           SET contactInfo = p_contactInfo,
               userType = p_userType
         WHERE userName = p_userName;
    ELSE
        INSERT INTO Users (userName, contactInfo, userType)
        VALUES (p_userName, p_contactInfo, p_userType);
    END IF;
END$$

DELIMITER ;