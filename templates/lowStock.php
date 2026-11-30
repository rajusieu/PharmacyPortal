<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Low Stock | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Low Stock Medications</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <?php if (!empty($error)): ?>
            <p style="color: red;"><strong>Error:</strong> <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="get" action="index.php"><input type="hidden" name="action" value="lowStock">
            <label>Threshold <input type="number" name="threshold" min="0" required
                    value="<?= htmlspecialchars((string) ($threshold ?? 10), ENT_QUOTES, 'UTF-8') ?>"></label>
            <button type="submit">Show</button>
        </form>
        <p></p>

        <p>Showing medications with quantity available &le; <?= htmlspecialchars((string) ($threshold ?? 10), ENT_QUOTES, 'UTF-8') ?>:</p>

        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Medication ID</th>
                    <th>Medication Name</th>
                    <th>Dosage</th>
                    <th>Manufacturer</th>
                    <th>Quantity Available</th>
                    <th>Last Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($lowStockRows ?? []) as $row): ?>
                    <tr>
                        <?php foreach (['medicationId', 'medicationName', 'dosage', 'manufacturer', 'quantityAvailable', 'lastUpdated'] as $field): ?>
                            <td><?= htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (empty($lowStockRows)): ?>
            <p>No medications at or below this stock threshold.</p>
        <?php endif; ?>
    </main>
</body>

</html>