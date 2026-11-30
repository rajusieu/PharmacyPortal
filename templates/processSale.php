<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Process Sale | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Process Sale</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <?php if (!empty($error)): ?>
            <p style="color: red;"><strong>Error:</strong> <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <p style="color: green;"><strong>Success:</strong> <?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="index.php?action=processSale">
            <label>Prescription ID <input type="number" name="prescription_id" min="1" required
                    value="<?= htmlspecialchars((string) ($_POST['prescription_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <label>Quantity sold <input type="number" name="quantity_sold" min="1" required
                    value="<?= htmlspecialchars((string) ($_POST['quantity_sold'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <button type="submit">Process Sale</button>
        </form>
    </main>
</body>

</html>