# Online Bookstore – Order Processing System

Plain PHP + MySQL (MariaDB) project for the Database Systems course (Fall 2026).
No frameworks and no external libraries: it runs on a stock XAMPP install.

## Folder structure

```
bookstore/
├── database.sql        creates the database, tables, constraints, triggers and sample data
├── config.php          DB connection, session start, shared helpers, page header/footer
├── style.css
├── index.php           redirects to login or search
├── login.php  register.php  logout.php  profile.php        (all users)
├── search.php                                             (all users)
├── cart.php  checkout.php  orders.php                     (customers)
├── admin_book.php  admin_orders.php  admin_reports.php    (admins)
└── docs/               project report (REPORT.md / .docx / .pdf) and ERD image
```

## Setup with XAMPP (Windows, macOS or Linux)

1. Install XAMPP from https://www.apachefriends.org (any version with PHP 8).
2. Copy the whole `bookstore` folder into XAMPP's web root:
   - Windows: `C:\xampp\htdocs\bookstore`
   - macOS: `/Applications/XAMPP/htdocs/bookstore`
   - Linux: `/opt/lampp/htdocs/bookstore`
3. Open the XAMPP Control Panel and click **Start** for **Apache** and **MySQL**.
4. Create the database (pick one):
   - **phpMyAdmin:** open http://localhost/phpmyadmin, click the **Import** tab, choose
     `bookstore/database.sql`, and click **Import** (or **Go**).
   - **Command line:** from the `bookstore` folder run
     `C:\xampp\mysql\bin\mysql -u root < database.sql` (Windows) or
     `/opt/lampp/bin/mysql -u root < database.sql` (Linux) or
     `/Applications/XAMPP/bin/mysql -u root < database.sql` (macOS).

   The script drops and recreates the `bookstore` database, so it can be re-run at any time
   to reset the demo data.
5. Open http://localhost/bookstore in the browser.

If your MySQL root user has a password, or MySQL runs on a different port, edit the four
settings at the top of `config.php` (for a port, use `$DB_HOST = '127.0.0.1;port=3307';`).

## Demo accounts

| Role     | Username | Password |
|----------|----------|----------|
| Admin    | `admin`  | `admin123` |
| Customer | `omar`, `mona`, `youssef`, `sara`, `khaled`, `nour`, `hana` | `pass123` |

New customers can also sign up from the **Register** page.

## Quick demo script

1. **Customer:** log in as `omar`, search by category *Geography*, add *The Nile: River of Life*
   (stock 7, threshold 3) with quantity 5 to the cart, open **Cart**, then **Proceed to checkout**
   with card `1234 5678 1234 5678` and any future expiry. The order appears in **My Orders**.
2. **Automatic publisher order:** stock of that book fell from 7 to 2 (below threshold 3), so the
   trigger placed a pending order of 20 copies. Log out (the cart is emptied), log in as `admin`
   and open **Publisher Orders**.
3. **Confirm order:** click **Confirm**; the trigger adds 20 copies to the stock.
4. **Negative stock:** in **Search Books** click **Edit** on any book and set the stock to `-1`,
   or deduct more sold copies than are in stock. The trigger rejects the change.
5. **Reports:** open **Reports** for the five admin reports.

## Notes

- Passwords are stored with `password_hash()`; all queries use PDO prepared statements.
- Checkout runs in a transaction; if any book lacks stock, the whole purchase is rolled back.
- Credit card validation is for demonstration only (16 digits and a non-expired date).
  Card details are never stored.
