<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (Rajindra Sieunarine)
 * Database access layer.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */
class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function findPatientById(int $patientId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userId = ? AND userType = 'patient'"
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
        $cleanUserName = trim($patientUserName);
        $cleanInstructions = trim($dosageInstructions);

        if ($cleanUserName === '') {
            throw new Exception('Patient username is required.');
        }
        if ($medicationId < 1) {
            throw new Exception('Medication ID must be a positive number.');
        }
        if ($quantity < 1) {
            throw new Exception('Quantity must be greater than zero.');
        }

        $patient = $this->findPatientByUsername($cleanUserName);
        if ($patient === null) {
            throw new Exception('Patient not found.');
        }

        $medStmt = $this->connection->prepare(
            'SELECT medicationId FROM Medications WHERE medicationId = ?'
        );
        $medStmt->bind_param('i', $medicationId);
        $medStmt->execute();
        $medication = $medStmt->get_result()->fetch_assoc();
        $medStmt->close();

        if (!$medication) {
            throw new Exception('Medication ID does not exist.');
        }

        $userId = (int) $patient['userId'];
        $stmt = $this->connection->prepare(
            'INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount)
             VALUES (?, ?, NOW(), ?, ?, 0)'
        );
        $stmt->bind_param('iisi', $userId, $medicationId, $cleanInstructions, $quantity);
        $stmt->execute();
        $newId = (int) $this->connection->insert_id;
        $stmt->close();

        return $newId;
    }


    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        $cleanUserName = trim($userName);
        $cleanContact = trim($contactInfo);

        if ($cleanUserName === '') {
            throw new Exception('Username cannot be blank.');
        }
        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new Exception('Role must be patient or pharmacist.');
        }

        $checkStmt = $this->connection->prepare(
            'SELECT userId FROM Users WHERE userName = ?'
        );
        $checkStmt->bind_param('s', $cleanUserName);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existing) {
            throw new Exception('Username already exists.');
        }

        $stmt = $this->connection->prepare(
            'INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)'
        );
        $stmt->bind_param('sss', $cleanUserName, $cleanContact, $userType);
        $stmt->execute();
        $newId = (int) $this->connection->insert_id;
        $stmt->close();

        return $newId;
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        $sql = 'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
                FROM MedicationInventoryView
                ORDER BY medicationName ASC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        if ($patientId < 1) {
            throw new Exception('Patient ID must be a positive number.');
        }

        $stmt = $this->connection->prepare(
            "SELECT p.prescriptionId, p.userId, u.userName, p.medicationId,
                    m.medicationName, m.dosage, p.prescribedDate,
                    p.dosageInstructions, p.quantity, p.refillCount
             FROM Prescriptions AS p
             INNER JOIN Users AS u ON u.userId = p.userId
             INNER JOIN Medications AS m ON m.medicationId = p.medicationId
             WHERE p.userId = ? AND u.userType = 'patient'
             ORDER BY p.prescribedDate DESC, p.prescriptionId DESC"
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
    public function getLowStockMedications(int $threshold): array
    {
        if ($threshold < 0) {
            throw new Exception('Threshold must be 0 or greater.');
        }

        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer,
                    i.quantityAvailable, i.lastUpdated
             FROM Medications AS m
             INNER JOIN Inventory AS i ON i.medicationId = m.medicationId
             WHERE i.quantityAvailable <= ?
             ORDER BY i.quantityAvailable ASC, m.medicationName ASC'
        );
        $stmt->bind_param('i', $threshold);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(int $prescriptionId, int $quantitySold): void
    {
        if ($prescriptionId < 1) {
            throw new Exception('Prescription ID must be a positive number.');
        }
        if ($quantitySold < 1) {
            throw new Exception('Quantity sold must be greater than zero.');
        }

        try {
            $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
            $stmt->bind_param('ii', $prescriptionId, $quantitySold);
            $stmt->execute();
            $stmt->close();

            while ($this->connection->more_results()) {
                $this->connection->next_result();
            }
        } catch (mysqli_sql_exception $e) {
            throw new Exception($e->getMessage());
        }
    }
}