<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add Prescription | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Add Prescription</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <?php if (!empty($error)): ?>
            <p style="color: red;"><strong>Error:</strong> <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="index.php?action=addPrescription">
            <label>Patient username <input name="patient_username" required maxlength="45"
                    value="<?= htmlspecialchars((string) ($_POST['patient_username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <label>Medication ID <input type="number" name="medication_id" min="1" required
                    value="<?= htmlspecialchars((string) ($_POST['medication_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <label>Dosage instructions <textarea name="dosage_instructions" maxlength="200"><?= htmlspecialchars((string) ($_POST['dosage_instructions'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></label>
            <p></p>
            <label>Quantity <input type="number" name="quantity" min="1" required
                    value="<?= htmlspecialchars((string) ($_POST['quantity'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <button type="submit">Add Prescription</button>
        </form>
    </main>
</body>

</html>