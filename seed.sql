USE pharmacy_portal_db;

INSERT INTO Users (userName, contactInfo, userType) VALUES
    ('jdoe_patient', 'jdoe.demo@example.com | 555-0101', 'patient'),
    ('msmith_patient', 'msmith.demo@example.com | 555-0102', 'patient'),
    ('dr_patel_rph', 'rpatel.demo@example.com | 555-0103', 'pharmacist');

INSERT INTO Medications (medicationName, dosage, manufacturer, unitPrice) VALUES
    ('Lisinopril', '10 mg', 'Apex Generic Labs', 12.50),
    ('Atorvastatin', '20 mg', 'Northstar Pharma', 18.00),
    ('Amoxicillin', '500 mg', 'Metro BioWorks', 9.75);

INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
    (1, 1, '2026-10-15 09:30:00', 'Take 1 tablet by mouth once daily in the morning.', 30, 2),
    (2, 2, '2026-10-20 14:15:00', 'Take 1 tablet by mouth once daily at bedtime.', 30, 1),
    (1, 3, '2026-11-01 11:00:00', 'Take 1 capsule by mouth every 8 hours for 7 days.', 21, 0);

INSERT INTO Inventory (medicationId, quantityAvailable) VALUES
    (1, 120),
    (2, 85),
    (3, 60);

INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
    (1, '2026-10-16 10:00:00', 30, 375.00),
    (2, '2026-10-21 15:00:00', 30, 540.00),
    (3, '2026-11-01 12:30:00', 21, 204.75);