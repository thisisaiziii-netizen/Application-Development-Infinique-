# Infinique — Remediation build

PHP 8.1+ and MySQL/MariaDB (XAMPP). Copy this Infinique directory to C:\xampp\htdocs\Infinique. Start Apache and MySQL. Import database.sql in phpMyAdmin; it creates a separate `infinique_db_v2` database so the old `infinique_db` stays intact. Use a fresh v2 database for assessment testing; existing customer accounts/orders are not migrated. Open http://localhost/Infinique/.

Register an account (uppercase, lowercase, number; minimum 8 characters). To make an admin, register a separate account and execute `UPDATE infinique_db_v2.users SET role='admin' WHERE email='your-admin-email@example.com';` in phpMyAdmin, then sign in again. Update the GBP rate in Admin > Promotions before demonstrating UK checkout. Initial 375 PKR/GBP is a sample, not a live market quote. WELCOME10 is a seeded demo code.

Run the independent tests: `C:\xampp\php\php.exe tests\unit.php` from this folder. See Supporting_Documentation in the submission root for manual integration tests and known limitations. Original screenshots and original report describe the baseline, not the remediated build. See the remediation report addendum before submission.
