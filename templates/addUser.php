<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Add User | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Add User</h1>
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

        <form method="post" action="index.php?action=addUser">
            <label>Username <input name="user_name" required maxlength="45"
                    value="<?= htmlspecialchars((string) ($_POST['user_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <label>Contact <input name="contact_info" maxlength="150"
                    value="<?= htmlspecialchars((string) ($_POST['contact_info'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
            <p></p>
            <label>Role <select name="user_type">
                    <option value="patient" <?= (($_POST['user_type'] ?? '') === 'patient') ? 'selected' : '' ?>>Patient</option>
                    <option value="pharmacist" <?= (($_POST['user_type'] ?? '') === 'pharmacist') ? 'selected' : '' ?>>Pharmacist</option>
                </select></label>
            <p></p>
            <button type="submit">Create User</button>
        </form>
    </main>
</body>

</html>