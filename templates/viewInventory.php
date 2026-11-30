<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Medication Inventory | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Medication Inventory</h1>
        <nav>
            <a href="index.php">Home</a>
            | <a href="index.php?action=addPrescription">Add Prescription</a>
            | <a href="index.php?action=viewPrescription">View Prescriptions</a>
            | <a href="index.php?action=viewInventory">Inventory</a>
        </nav>
    </header>
    <main>
        <?php if (!empty($error)): ?>
            <p style="color: red;"><strong>Error:</strong> <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Medication ID</th>
                    <th>Medication Name</th>
                    <th>Dosage</th>
                    <th>Manufacturer</th>
                    <th>Quantity Available</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($inventory ?? []) as $item): ?>
                    <tr>
                        <?php foreach (['medicationId', 'medicationName', 'dosage', 'manufacturer', 'quantityAvailable'] as $field): ?>
                            <td><?= htmlspecialchars((string) ($item[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (empty($inventory)): ?>
            <p>No inventory records found.</p>
        <?php endif; ?>
    </main>
</body>

</html>
