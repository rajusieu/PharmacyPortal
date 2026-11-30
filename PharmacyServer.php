<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (Rajindra Sieunarine)
 * Controller / routing layer. Complete the marked TODO actions.
 * The original project's templates are NOT included in these two PHP files.
 * Keep or create the referenced templates as part of your implementation.
 */
require_once __DIR__ . '/PharmacyDatabase.php';

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
        $this->db = new PharmacyDatabase();
    }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription':
                    $this->addPrescription();
                    break;
                case 'viewPrescription':
                    $this->viewPrescriptions();
                    break;
                case 'viewInventory':
                    $this->viewInventory();
                    break;
                case 'addUser':
                    $this->addUser();
                    break;
                case 'patientHistory':
                    $this->patientHistory();
                    break;
                case 'lowStock':
                    $this->lowStock();
                    break;
                case 'processSale':
                    $this->processSale();
                    break;
                default:
                    $this->home();
            }
        } catch (Throwable $error) {
            http_response_code(500);
            error_log($error->getMessage());
            echo 'Unable to complete the request. Please try again.';
        }
    }

    private function home(): void
    {
        include __DIR__ . '/templates/home.php';
    }

    private function viewPrescriptions(): void
    {
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    private function addPrescription(): void
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
        $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

        if ($patientUserName === '' || $medicationId === false || $medicationId < 1
            || $quantity === false || $quantity < 1) {
            $error = 'Provide a patient username, valid medication ID, and positive quantity.';
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        try {
            $this->db->addPrescription($patientUserName, (int) $medicationId, $instructions, (int) $quantity);
            header('Location: index.php?action=viewPrescription');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
            include __DIR__ . '/templates/addPrescription.php';
        }
    }

    /** STUDENT TASK: display MedicationInventoryView rows. */
    private function viewInventory(): void
    {
        $error = '';
        $inventory = [];

        try {
            $inventory = $this->db->medicationInventory();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        include __DIR__ . '/templates/viewInventory.php';
    }

    /** STUDENT TASK: handle GET form + POST validation + addUser(). */
    private function addUser(): void
    {
        $error = '';
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userName = trim((string) ($_POST['user_name'] ?? ''));
            $contactInfo = trim((string) ($_POST['contact_info'] ?? ''));
            $userType = trim((string) ($_POST['user_type'] ?? ''));

            if ($userName === '') {
                $error = 'Username is required.';
            } elseif (!in_array($userType, ['patient', 'pharmacist'], true)) {
                $error = 'Select a valid role (patient or pharmacist).';
            } else {
                try {
                    $newUserId = $this->db->addUser($userName, $contactInfo, $userType);
                    $success = "User '{$userName}' created successfully (ID #{$newUserId}).";
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        include __DIR__ . '/templates/addUser.php';
    }

    /** STUDENT TASK: validate patient ID, query history, and display results. */
    private function patientHistory(): void
    {
        $error = '';
        $history = [];
        $patient = null;
        $patientIdRaw = $_GET['patient_id'] ?? '';

        if ($patientIdRaw !== '') {
            $patientId = filter_var($patientIdRaw, FILTER_VALIDATE_INT);
            if ($patientId === false || $patientId < 1) {
                $error = 'Please enter a valid positive Patient ID.';
            } else {
                try {
                    $patient = $this->db->findPatientById((int) $patientId);
                    $history = $this->db->getPatientPrescriptionHistory((int) $patientId);
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        include __DIR__ . '/templates/patientHistory.php';
    }

    /** STUDENT TASK: validate threshold, query low stock, and display results. */
    private function lowStock(): void
    {
        $error = '';
        $lowStockRows = [];
        $threshold = 10;

        if (isset($_GET['threshold']) && $_GET['threshold'] !== '') {
            $parsed = filter_var($_GET['threshold'], FILTER_VALIDATE_INT);
            if ($parsed === false || $parsed < 0) {
                $error = 'Threshold must be a whole number of 0 or greater.';
                include __DIR__ . '/templates/lowStock.php';
                return;
            }
            $threshold = (int) $parsed;
        }

        try {
            $lowStockRows = $this->db->getLowStockMedications($threshold);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        include __DIR__ . '/templates/lowStock.php';
    }

    /** STUDENT TASK: handle GET form + POST validation + processSale(). */
    private function processSale(): void
    {
        $error = '';
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $prescriptionId = filter_var($_POST['prescription_id'] ?? null, FILTER_VALIDATE_INT);
            $quantitySold = filter_var($_POST['quantity_sold'] ?? null, FILTER_VALIDATE_INT);

            if ($prescriptionId === false || $prescriptionId < 1
                || $quantitySold === false || $quantitySold < 1) {
                $error = 'Enter a valid Prescription ID and a positive Quantity Sold.';
            } else {
                try {
                    $this->db->processSale((int) $prescriptionId, (int) $quantitySold);
                    $success = "Sale processed for Prescription #{$prescriptionId} (Quantity Sold: {$quantitySold}).";
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        include __DIR__ . '/templates/processSale.php';
    }
}

$portal = new PharmacyPortal();
$portal->handleRequest();