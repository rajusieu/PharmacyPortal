USE pharmacy_portal_db;

DROP VIEW IF EXISTS MedicationInventoryView;
DROP VIEW IF EXISTS PatientPrescriptionSummaryView;
DROP TRIGGER IF EXISTS trg_prevent_negative_inventory_insert;
DROP TRIGGER IF EXISTS trg_prevent_negative_inventory_update;

CREATE VIEW MedicationInventoryView AS
SELECT
    m.medicationId,
    m.medicationName,
    m.dosage,
    m.manufacturer,
    COALESCE(i.quantityAvailable, 0) AS quantityAvailable
FROM Medications AS m
LEFT JOIN Inventory AS i ON i.medicationId = m.medicationId;

CREATE VIEW PatientPrescriptionSummaryView AS
SELECT
    u.userName AS patientUserName,
    m.medicationName,
    p.prescribedDate,
    p.quantity,
    p.refillCount
FROM Prescriptions AS p
INNER JOIN Users AS u ON u.userId = p.userId
INNER JOIN Medications AS m ON m.medicationId = p.medicationId;

DELIMITER //

CREATE TRIGGER trg_prevent_negative_inventory_insert
BEFORE INSERT ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory quantityAvailable cannot be negative.';
    END IF;
END //

CREATE TRIGGER trg_prevent_negative_inventory_update
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory quantityAvailable cannot be negative.';
    END IF;
END //

DELIMITER ;