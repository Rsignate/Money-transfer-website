# Money Transfer Website

A PHP and SQL web application for sending **demo funds** between registered users. It is a portfolio project: balances are sample money, and no real payments are processed.

## Features
- **Accounts:** registration with validation and duplicate checks, login/logout, session management.
- **Recipients:** save other registered users as recipients (name, country, mobile number). Mobile numbers are encrypted at rest.
- **Send money:** choose a recipient and amount, see the fee and an approximate amount received (fixed demo exchange rates), review a confirmation screen, then confirm.
- **Atomic transfers:** the debit, credit, transaction record and notifications happen in one database transaction, so a transfer either fully completes or not at all. Overdrafts are blocked at the database level.
- **History:** a full transaction history with reference numbers.
- **Notifications:** sender and recipient are both notified; unread badge and "mark all as read".
- **FAQ and support:** FAQ page and a support form stored in the database.

## Security measures implemented
- Passwords hashed with `password_hash()` (bcrypt) and checked with `password_verify()`.
- Session ID regenerated on login; HttpOnly and SameSite cookies; basic login throttling (5 failed attempts, 1 minute wait).
- CSRF tokens on every POST form.
- Prepared statements (PDO) for every query.
- Output escaped with `htmlspecialchars()` to prevent XSS; Content-Security-Policy and other security headers.
- Recipient mobile numbers encrypted with AES-256-GCM (`openssl`); the key is derived from `app_key` in `config.php`.
- Amounts stored as integer cents; server-side validation of amount, fee and balance.
- Secrets and database files kept out of version control (`.gitignore`); `includes/`, `db/`, `data/` blocked from the web with `.htaccess` on Apache.

## Requirements
PHP 8.0+ with the `pdo_sqlite` (or `pdo_mysql`) and `openssl` extensions.

## Quick start (SQLite, no database setup)
```bash
cd money_transfer_app
php -S localhost:8000 router.php
```
Open http://localhost:8000. (`router.php` keeps the database and include files from being downloaded; PHP's built-in server ignores `.htaccess`. It is for local development only.) The SQLite database is created automatically on first run. Create two accounts (use a private window for the second) so you can send money between them.

## Using MySQL / MariaDB instead
```bash
export MT_DB_DRIVER=mysql
export MT_DB_USER=root
export MT_DB_PASS=your_password
php setup.php        # creates the database and tables
php -S localhost:8000 router.php
```
Always set your own `MT_APP_KEY` (a long random string) before using the app.

## Project structure
```
index.php, register.php, login.php, logout.php   authentication
dashboard.php, send.php                          balance and sending money (review, confirm)
recipients.php, history.php, notifications.php   recipients, transactions, notifications
support.php                                      FAQ and support form
config.php                                       settings (database, fee, limits, key)
includes/                                        db.php, bootstrap.php (helpers), header/footer
db/                                              schema.sqlite.sql, schema.mysql.sql
assets/                                          style.css, app.js, images
setup.php                                        CLI database setup
router.php                                       local dev router (blocks private files)
```

## Manual test checklist
1. Register two users; confirm duplicate username/email is rejected.
2. Sign in with a wrong password 5 times; confirm the temporary lock.
3. As user A, add user B as a recipient (mobile numbers must match).
4. Send $25 to B; check the confirmation screen, then confirm.
5. Check A's balance (minus amount and fee), B's balance (plus amount), both histories and notifications.
6. Try sending more than your balance; try a negative or non-numeric amount.
7. Log out, then open `dashboard.php` directly; you should be sent to the login page.

## Known limitations
Demo funds only; no real payment processor, KYC, email verification or password reset; exchange rates are fixed sample values; login throttling is session-based. Use HTTPS in any real deployment.
