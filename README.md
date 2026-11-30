# Pharmacy Portal 2.0

CIS 344 final project built with PHP and MySQL using XAMPP. The web app manages pharmacy users, medications, prescriptions, inventory levels, and prescription sales.

## Requirements
* XAMPP (Apache and MySQL / MariaDB)
* PHP with `mysqli` enabled

## Setup Instructions
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Place the `PharmacyPortal2` folder inside XAMPP's `htdocs` folder.
3. Open phpMyAdmin (`http://localhost/phpmyadmin/`) and create a database named `pharmacy_portal_db`.
4. Run the SQL scripts in this order inside `pharmacy_portal_db`:
   * Base schema and seed data SQL file
   * `procedures.sql`
   * `views_and_triggers.sql`
5. Check `PharmacyDatabase.php` if your MySQL login differs from the default (`localhost`, user `root`, empty password, database `pharmacy_portal_db`).
6. Open `http://localhost/PharmacyPortal2/` in your browser.

## Project Files
* `index.php` - Entry point for the application.
* `PharmacyServer.php` - Handles page routing and form input validation.
* `PharmacyDatabase.php` - Connects to MySQL and runs prepared statements, views, and stored procedures.
* `templates/` - PHP/HTML pages for the home menu, adding users, adding/viewing prescriptions, viewing inventory, checking patient history, filtering low stock, and processing sales.
* `procedures.sql` - Creates the `ProcessSale` and `AddOrUpdateUser` stored procedures.
* `views_and_triggers.sql` - Creates `MedicationInventoryView`, `PatientPrescriptionSummaryView`, and triggers to block negative inventory.

## Database Objects
* **Tables:** `Users`, `Medications`, `Prescriptions`, `Inventory`, `Sales`
* **Views:** `MedicationInventoryView` (joins medications and stock counts), `PatientPrescriptionSummaryView` (joins users, prescriptions, and medications)
* **Stored Procedures:** `ProcessSale` (runs in a transaction to insert into `Sales`, subtract from `Inventory`, and roll back if stock is too low), `AddOrUpdateUser` (adds a new user or updates contact info if the username already exists)
* **Triggers:** `trg_prevent_negative_inventory_insert` and `trg_prevent_negative_inventory_update` prevent `quantityAvailable` from going below `0`

## Testing
All 7 required test cases were tested and verified:
1. Adding a new user and rejecting duplicate usernames.
2. Adding a valid prescription (without reducing stock) and rejecting invalid patient or medication IDs.
3. Viewing all prescriptions and looking up prescription history by patient ID.
4. Viewing full medication inventory and filtering low-stock items by threshold.
5. Processing a valid sale (adding a row to `Sales` and subtracting from `Inventory`).
6. Rolling back a sale when the quantity sold is greater than available stock.
7. Blocking negative inventory values in `Inventory` using the update trigger.
