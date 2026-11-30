USE pharmacy_portal_db;

DROP PROCEDURE IF EXISTS ProcessSale;
DROP PROCEDURE IF EXISTS AddOrUpdateUser;

DELIMITER //

CREATE PROCEDURE ProcessSale(
    IN p_prescriptionId INT,
    IN p_quantitySold INT
)
BEGIN
    DECLARE v_medicationId INT;
    DECLARE v_unitPrice DECIMAL(10, 2);
    DECLARE v_currentStock INT;
    DECLARE v_saleAmount DECIMAL(10, 2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_prescriptionId IS NULL OR p_prescriptionId <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid prescription ID.';
    END IF;

    IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Quantity sold must be greater than zero.';
    END IF;

    START TRANSACTION;

    SELECT p.medicationId, m.unitPrice
    INTO v_medicationId, v_unitPrice
    FROM Prescriptions AS p
    INNER JOIN Medications AS m ON m.medicationId = p.medicationId
    WHERE p.prescriptionId = p_prescriptionId
    LIMIT 1;

    IF v_medicationId IS NULL THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Prescription not found.';
    END IF;

    SELECT quantityAvailable
    INTO v_currentStock
    FROM Inventory
    WHERE medicationId = v_medicationId
    FOR UPDATE;

    IF v_currentStock IS NULL OR v_currentStock < p_quantitySold THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient inventory stock for sale.';
    END IF;

    SET v_saleAmount = p_quantitySold * v_unitPrice;

    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold, v_saleAmount);

    UPDATE Inventory
    SET quantityAvailable = quantityAvailable - p_quantitySold
    WHERE medicationId = v_medicationId;

    COMMIT;
END //

CREATE PROCEDURE AddOrUpdateUser(
    IN p_userName VARCHAR(45),
    IN p_contactInfo VARCHAR(150),
    IN p_userType VARCHAR(20)
)
BEGIN
    DECLARE v_existingUserId INT;
    DECLARE v_cleanUserName VARCHAR(45);
    DECLARE v_cleanContact VARCHAR(150);

    SET v_cleanUserName = TRIM(COALESCE(p_userName, ''));
    SET v_cleanContact = TRIM(COALESCE(p_contactInfo, ''));

    IF v_cleanUserName = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username cannot be blank.';
    END IF;

    IF p_userType NOT IN ('patient', 'pharmacist') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid user type. Must be patient or pharmacist.';
    END IF;

    SELECT userId
    INTO v_existingUserId
    FROM Users
    WHERE userName = v_cleanUserName
    LIMIT 1;

    IF v_existingUserId IS NOT NULL THEN
        UPDATE Users
        SET contactInfo = v_cleanContact,
            userType = p_userType
        WHERE userId = v_existingUserId;
    ELSE
        INSERT INTO Users (userName, contactInfo, userType)
        VALUES (v_cleanUserName, v_cleanContact, p_userType);
    END IF;
END //

DELIMITER ;