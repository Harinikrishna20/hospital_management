# MediCare Portal

A PHP 8 and MySQL patient-services portal. It includes patient accounts, doctor appointments, care records and prescriptions, billing, simulated payments and staff workflows. The application stores live data in MySQL; the doctor roster in `database/schema.sql` is starter directory data.

## Requirements

- XAMPP with Apache and MySQL/MariaDB, or another PHP 8.1+ and MySQL 8 compatible setup.
- PHP extensions `pdo_mysql` and `mbstring` enabled.
- An internet connection for the jQuery and font CDN links in `includes/header.php` and `css/app.css`.

## Install with XAMPP

1. In VS Code, open this project folder.
2. Copy the complete project folder into `C:\xampp\htdocs\` and name the copied folder `CollegeHospitalPortal`.
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.
4. Open `http://localhost/phpmyadmin/`, choose **Import**, select `database/schema.sql`, and run the import. This creates `hospital_management_portal`, all portal tables and the starter doctor directory. It does not modify an existing `hospital_management` database.
5. If your local MySQL credentials are not the XAMPP defaults (`root` with a blank password), set the connection values in `config/database.php` or define `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` in the PHP/Apache environment. This workspace is set to port `3307`, matching the local phpMyAdmin server shown during setup; use `3306` instead if that is the port shown by your MySQL server.
6. Apply the additive role/workflow migration from PowerShell (it is safe to rerun and does not delete existing portal data):

   ```powershell
   cd C:\xampp\htdocs\CollegeHospitalPortal
   C:\xampp\php\php.exe database\migrate_roles.php
   ```

7. Create the first administrator or a staff account from a terminal:

   ```powershell
   cd C:\xampp\htdocs\CollegeHospitalPortal
   C:\xampp\php\php.exe database\create_staff.php
   ```

   Enter the name, email, role (`admin` or `staff`) and a strong password of at least 12 characters. Press Enter at the role prompt to create an administrator. The password is stored only as a PHP password hash. Create doctor profiles and linked doctor accounts after signing in as an administrator, from **Manage doctors**. For starter doctor profiles that already exist in the database, use **Create a doctor login** on the same page.

8. Open **`http://localhost/CollegeHospitalPortal/`**. Create a patient account with **Create patient account**, or sign in with the administrator account.

To populate the main modules with clearly labeled synthetic demo data, run this optional one-time command after creating the administrator:

```powershell
cd C:\xampp\htdocs\CollegeHospitalPortal
C:\xampp\php\php.exe database\seed_demo_data.php
```

The script adds a demo patient and doctor login, appointment history and requests, clinical records, sample prescriptions, bills, simulated payment receipts, notifications and an announcement. It does not modify existing patient records or the separate `hospital_management` database. It prints randomly generated patient and doctor passwords once; save them if you want to test those portals. Re-running it will not duplicate the demo accounts.

If Apache uses a different port, include it in the URL (for example `http://localhost:8080/CollegeHospitalPortal/`). Ensure PHP's `pdo_mysql` extension is enabled if the portal reports a database connection error.

## Main pages

- `dashboard.php` — patient overview or staff workspace.
- `register.php`, `login.php` — patient signup and sign-in.
- `patient/dashboard.php`, `doctor/dashboard.php`, `admin/dashboard.php` — role-specific workspaces.
- `appointments.php` — patient appointment booking using doctor-published availability.
- `doctor/manage_availability.php`, `doctor/appointment_list.php` — doctor availability and assigned visits.
- `admin/appointments.php`, `admin/manage_doctors.php`, `admin/manage_patients.php`, `admin/manage_departments.php` — administration queues and directories.
- `medical_records.php`, `prescriptions.php` — patient history and authorized staff record/prescription management.
- `payments.php`, `receipt.php` — bills, staff billing and simulated payments/receipts.
- `profile.php`, `appointment_status.php` — profile maintenance and patient service status.
- `patient_registration.php` — authorized hospital staff can register a patient without creating a patient login.
- `notifications.php`, `admin/reports.php` — notifications and live operational summaries.
- Administrators review appointment requests; doctors can only view their assigned appointments and complete confirmed visits.

## Data and security notes

- Database access uses PDO prepared statements. User input is checked server-side and HTML output is escaped.
- Signup passwords are hashed with `password_hash()` and checked with `password_verify()`. Sessions are regenerated on sign-in and protected with CSRF tokens.
- Patients can only access records associated with their account. Doctors are restricted to their own appointment and clinical records; administrator/staff access is role-gated.
- Appointment availability is stored in MySQL and checked inside a transaction while locking the selected slot. Pending requests reserve a slot; rejection/cancellation releases it.
- Online cancellation is limited to future unpaid appointments; staff cannot cancel an appointment with recorded payments through this interface.
- Payments are **simulated only**. No real card processor, bank, or payment gateway is connected. Receipts are rendered from database records and are not written to the web root.
- This starter project is for coursework/local development. Before public deployment, configure HTTPS, dedicated least-privilege database credentials, backups, audit logging, rate limiting, and your institution's privacy/compliance requirements. Restrict database access and keep secrets outside source control.

## Verification checklist

1. Register a patient and confirm the generated registration number on the dashboard.
2. Book a future slot, then attempt the same doctor/date/time from another account; only one active request should be accepted.
3. Sign in as admin, approve a patient appointment, then sign in as the linked doctor and complete the consultation with notes and an optional prescription.
4. Issue a bill as an administrator or staff account.
5. Sign in as the patient and verify the appointment, care record, profile, bill and payment receipt are visible only to that patient.
6. Pay part of a bill and then its remaining balance using the simulated payment form; verify the bill status and receipt history.
7. Check the layout at mobile and desktop widths using browser developer tools.

For hosting, use a PHP/MySQL host, import `database/schema.sql`, run `database/migrate_roles.php` with the host's CLI, configure the database environment values, point the web root to the project, enable HTTPS and run the same administrator setup using the host's CLI. Do not expose database credentials or phpMyAdmin to the public internet.
