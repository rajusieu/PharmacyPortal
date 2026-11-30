CREATE DATABASE IF NOT EXISTS pharmacy_portal_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pharmacy_portal_db;

DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Prescriptions;
DROP TABLE IF EXISTS Medications;
DROP TABLE IF EXISTS Users;

CREATE TABLE Users (
    userId INT AUTO_INCREMENT PRIMARY KEY,
    userName VARCHAR(45) NOT NULL UNIQUE,
    contactInfo VARCHAR(150) NOT NULL DEFAULT '',
    userType ENUM('patient', 'pharmacist') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE Medications (
    medicationId INT AUTO_INCREMENT PRIMARY KEY,
    medicationName VARCHAR(100) NOT NULL,
    dosage VARCHAR(50) NOT NULL,
    manufacturer VARCHAR(100) NOT NULL,
    unitPrice DECIMAL(10, 2) NOT NULL CHECK (unitPrice >= 0)
) ENGINE=InnoDB;

CREATE TABLE Prescriptions (
    prescriptionId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    medicationId INT NOT NULL,
    prescribedDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dosageInstructions VARCHAR(200) NOT NULL DEFAULT '',
    quantity INT NOT NULL CHECK (quantity > 0),
    refillCount INT NOT NULL DEFAULT 0 CHECK (refillCount >= 0),
    CONSTRAINT fk_prescriptions_user
        FOREIGN KEY (userId) REFERENCES Users(userId)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_prescriptions_medication
        FOREIGN KEY (medicationId) REFERENCES Medications(medicationId)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Inventory (
    inventoryId INT AUTO_INCREMENT PRIMARY KEY,
    medicationId INT NOT NULL UNIQUE,
    quantityAvailable INT NOT NULL CHECK (quantityAvailable >= 0),
    lastUpdated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inventory_medication
        FOREIGN KEY (medicationId) REFERENCES Medications(medicationId)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Sales (
    saleId INT AUTO_INCREMENT PRIMARY KEY,
    prescriptionId INT NOT NULL,
    saleDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantitySold INT NOT NULL CHECK (quantitySold > 0),
    saleAmount DECIMAL(10, 2) NOT NULL CHECK (saleAmount >= 0),
    CONSTRAINT fk_sales_prescription
        FOREIGN KEY (prescriptionId) REFERENCES Prescriptions(prescriptionId)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;