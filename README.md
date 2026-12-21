# Kathiresan Portfolio CMS

PHP 8.x + MySQL/MariaDB portfolio CMS based on the supplied dark glassmorphism user view.

## XAMPP setup

1. Copy this folder to `C:\xampp\htdocs\Kathiresan_Portfolio_CMS`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `database.sql`.
4. Check `config/database.php` and set the MySQL host, database, username, and password for your installation.
5. Open `http://localhost/Kathiresan_Portfolio_CMS/`.
6. Admin login: `http://localhost/Kathiresan_Portfolio_CMS/admin/login.php`.

Default credentials:

- Username: `admin`
- Password: `password`

Change the password immediately at `admin/admin-account.php` after the first login.

## Resume and certificate management

Open `http://localhost/Kathiresan_Portfolio_CMS/admin/resume-certificates.php` after signing in, or use the **Resume & Certificates** item in the admin sidebar.

- Resume uploads accept PDF files up to 10 MB. Only one resume is active on the public page; uploading a replacement deactivates and removes the previous active file.
- Certificates accept PDF, JPG, JPEG, PNG, and WEBP files up to 10 MB. Certificates support title, issuer, description, dates, display order, status, replacement, preview, download, and deletion.
- Selected files are previewed in the browser before submission. Uploaded files receive randomized names and are stored under `uploads/resume/` or `uploads/certificates/`.
- The public page reads the same `resumes` and `certificates` records dynamically, so admin changes appear without editing `index.php`.

## CMS sections

The admin area manages profile/contact/social content, skills, projects, certificates, resume uploads, and project/certificate media. Public content is read-only and is rendered from active MySQL records. Upload directories deny PHP-family extensions through `.htaccess`; uploads also use MIME checks, size limits, randomized names, and CSRF-protected admin POST actions.

PHP is not bundled with this repository. Validate with `php -l` after installing PHP or XAMPP and make sure the `pdo_mysql` extension is enabled.
