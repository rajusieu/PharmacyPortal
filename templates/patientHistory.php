<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patient History | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Patient Prescription History</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <?php if (!empty($error)): ?>
            <p style="color: red;"><strong>Error:</strong> <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="get" action="index.php"><input type="hidden" name="action" value="patientHistory">
            <label>Patient ID <input type="number" name="patient_id" min="1" required
                    value="<?= htmlspecialchars((string) ($_GET['patient_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <button type="submit">Search</button>
        </form>
        <p></p>

        <?php if (isset($_GET['patient_id']) && $_GET['patient_id'] !== '' && empty($error)): ?>
            <?php if (empty($patient)): ?>
                <p>No patient found with ID #<?= htmlspecialchars((string) $_GET['patient_id'], ENT_QUOTES, 'UTF-8') ?>.</p>
            <?php else: ?>
                <p><strong>Patient:</strong> <?= htmlspecialchars((string) $patient['userName'], ENT_QUOTES, 'UTF-8') ?>
                    (ID #<?= htmlspecialchars((string) $patient['userId'], ENT_QUOTES, 'UTF-8') ?>)</p>

                <?php if (!empty($history)): ?>
                    <table border="1" cellpadding="6">
                        <thead>
                            <tr>
                                <th>Prescription ID</th>
                                <th>Medication</th>
                                <th>Dosage</th>
                                <th>Prescribed Date</th>
                                <th>Instructions</th>
                                <th>Quantity</th>
                                <th>Refills</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $row): ?>
                                <tr>
                                    <?php foreach (['prescriptionId', 'medicationName', 'dosage', 'prescribedDate', 'dosageInstructions', 'quantity', 'refillCount'] as $field): ?>
                                        <td><?= htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No prescriptions found for this patient.</p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>