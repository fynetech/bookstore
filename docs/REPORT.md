---
title: "Order Processing System – Online Bookstore"
subtitle: "Database Systems Project, Fall 2026 – Alexandria University"
---

# 1. Team members and contributions

| Member name | ID | Role / contribution |
|--------------------|----------|----------------------------------------|
| | | |
| | | |
| | | |
| | | |

# 2. Overview

The system is a simplified online bookstore for two kinds of users, **administrators** and
**customers**. It manages books, publishers, stock levels, publisher (replenishment) orders,
customer sales, shopping carts and user accounts.

* **Technology:** plain procedural PHP 8 (no framework), MySQL/MariaDB, HTML and CSS, run locally on XAMPP.
* **Security:** PHP sessions for login, `password_hash()` for passwords, PDO prepared statements for every query.
* **Integrity:** primary keys, foreign keys, `UNIQUE`, `NOT NULL`, `CHECK` and `ENUM` constraints, plus four triggers.

# 3. Implemented features

| # | Requirement (from the project description) | Where it is implemented |
|------|----------------------------------------|---------------------------|
| P1-1 | Add new books with threshold and full integrity validation (admin) | `admin_book.php` (add mode); PK/FK/CHECK constraints |
| P1-2 | Modify existing books: search then update; update quantity when copies are sold; quantity can never become negative | `search.php` → **Edit** → `admin_book.php`; trigger `trg_book_before_update` |
| P1-3 | Automatic publisher order with a constant quantity (20) when stock drops below threshold | trigger `trg_book_after_update` |
| P1-4 | Confirm publisher orders; ordered quantity is added to stock | `admin_orders.php`; trigger `trg_porder_after_update` |
| P1-5 | Search by ISBN, title, category, author, publisher; show details and availability | `search.php` (admins and customers) |
| P1-6a | Total sales in a time period (books sold, total price) | `admin_reports.php` section a |
| P1-6b | Top 5 customers in the last 3 months | `admin_reports.php` section b |
| P1-6c | Top 3 selling books in a category | `admin_reports.php` section c |
| P1-6d | Number of times a book was ordered from its publisher | `admin_reports.php` section d |
| P1-6e | Pending (unconfirmed) publisher orders | `admin_reports.php` section e |
| P2 | Customer sign-up (username, password, names, e-mail, phone, shipping address) and login | `register.php`, `login.php` |
| P2-1 | Edit personal information including password | `profile.php` |
| P2-2 | Search books by any attribute | `search.php` |
| P2-3 | Shopping cart: add, view, individual and total prices, remove | `search.php` (add), `cart.php` |
| P2-4 | Checkout with credit card number and expiry; stock deducted | `checkout.php` (single transaction) |
| P2-5 | View past orders in detail | `orders.php` |
| P2-6 | Logout empties the current cart | `logout.php` |
| Data | Sample data for a full demo | `database.sql` (5 publishers, 18 books, 8 users, 14 past orders, 5 publisher orders) |

# 4. ER diagram

![Entity–Relationship diagram (Chen notation). Rectangles are entities, diamonds are relationships, underlined attributes are keys, the double ellipse is the multivalued attribute *author*, and thick lines show total participation.](erd.png){width=100%}

**Entities and relationships**

* **PUBLISHER** *publishes* **BOOK** (1 : N). Every book has exactly one publisher.
* **BOOK** has the multivalued attribute **author** (a book has one or more authors).
* **BOOK** *is ordered by* **PUBLISHER_ORDER** (1 : N). Each replenishment order is for one book.
* **USER** *places* **SALES_ORDER** (1 : N). Admins and customers share one entity, told apart by `role`.
* **SALES_ORDER** *contains* **BOOK** (M : N), with attributes `quantity` and `unit_price` (the price at the time of sale).
* **USER** *has in cart* **BOOK** (M : N), with attribute `quantity`.

# 5. Relational schema

Primary keys are **bold**; foreign keys are shown as *attribute → table(attribute)*.

* **publisher**(**publisher_id**, name, address, phone)
    * name `UNIQUE`; all attributes `NOT NULL`.
* **book**(**isbn**, title, *publisher_id → publisher*, pub_year, price, category, stock, threshold)
    * category `ENUM('Science','Art','Religion','History','Geography')`
    * `CHECK (price > 0)`, `CHECK (stock >= 0)`, `CHECK (threshold >= 0)`, `CHECK (pub_year BETWEEN 1000 AND 2100)`
* **book_author**(***isbn** → book*, **author_name**)
    * Holds the multivalued attribute *author*; `ON DELETE CASCADE`.
* **publisher_order**(**order_id**, *isbn → book*, quantity, order_date, status)
    * status `ENUM('Pending','Confirmed')` default `Pending`; `CHECK (quantity > 0)`.
* **users**(**user_id**, username, password_hash, first_name, last_name, email, phone, address, role)
    * username and email `UNIQUE`; role `ENUM('admin','customer')`.
* **cart_item**(***user_id** → users*, ***isbn** → book*, quantity)
    * `CHECK (quantity > 0)`.
* **sales_order**(**order_id**, *user_id → users*, order_date, total_price)
* **sales_order_item**(***order_id** → sales_order*, ***isbn** → book*, quantity, unit_price)
    * `CHECK (quantity > 0)`.

## Triggers

| Trigger | Event | Logic |
|-------------------|------------------|----------------------------------------|
| `trg_book_before_update` | BEFORE UPDATE on `book` | If `NEW.stock < 0`, raise an error (`SIGNAL SQLSTATE '45000'`). This blocks both an admin edit and a checkout that would make stock negative. |
| `trg_book_after_update` | AFTER UPDATE on `book` | If `OLD.stock >= OLD.threshold` and `NEW.stock < NEW.threshold`, insert a `Pending` publisher order for 20 copies. |
| `trg_porder_before_update` | BEFORE UPDATE on `publisher_order` | A `Confirmed` order cannot be set back to `Pending`. |
| `trg_porder_after_update` | AFTER UPDATE on `publisher_order` | When status changes from `Pending` to `Confirmed`, add the ordered quantity to `book.stock`. |

# 6. User interface screens

All pages share a top navigation bar. Its links depend on the role stored in the session.
Admin pages call `require_admin()` and customer pages call `require_customer()`, so a user who is
not logged in is redirected to the login page, and a user with the wrong role is redirected to the search page.

**Login (`login.php`).** Looks up the username and checks the password with `password_verify()`.
On success it stores `user_id`, `username` and `role` in the session and opens the search page.

**Register (`register.php`).** A new customer enters username, password, first and last name,
e-mail, phone and shipping address. The page checks that all fields are filled, the e-mail is valid
and the password has at least 6 characters. It then inserts a `customer` row with the hashed password.
A duplicate username or e-mail is rejected by the `UNIQUE` constraints and shown as an error.

**Profile (`profile.php`).** Shows the user's data in a form. The user can change names, e-mail,
phone and address, and can optionally enter a new password, which is hashed before it is saved.

**Search Books (`search.php`).** Both roles use this page. Optional fields for ISBN (exact match),
title, author and publisher (partial match), and a category list are combined with `AND`.
Results show ISBN, title, all authors, publisher, year, category, price and availability
(in stock with the quantity, or out of stock). Customers see an *Add to cart* button with a
quantity. Admins see the threshold and an *Edit* link instead.

**Shopping Cart (`cart.php`).** Adding a book inserts or increases the `cart_item` row after
checking that the cart quantity does not exceed the stock. The page lists each book with unit price,
quantity and subtotal, plus the cart total, and has a *Remove* button for each item.

**Checkout (`checkout.php`).** The customer enters a credit card number and expiry month. For this
demonstration, the card is accepted if it has 16 digits and has not expired, and it is never stored.
Then, in one database transaction, the page locks the cart rows, creates the `sales_order`, inserts
each `sales_order_item` at the current price, deducts each quantity from `book.stock`, saves the
total and empties the cart. If a trigger rejects a stock update (not enough copies), the whole
transaction is rolled back and the error is shown. Stock that drops below a threshold creates a
publisher order automatically.

**My Orders (`orders.php`).** Lists every past order of the customer, newest first: order number,
date, and for each book its ISBN, title, quantity, unit price and subtotal, plus the order total.

**Logout (`logout.php`).** Deletes all of the user's `cart_item` rows, then destroys the session.

**Add / Modify Book (`admin_book.php`).** Without an ISBN in the URL, the page adds a new book.
With one (from *Edit* on the search page), it edits that book. Fields: ISBN, title, authors (comma
separated), publisher (list), year, price, category, stock and threshold. PHP checks the format
(ISBN of 10 or 13 digits, positive price, valid year and category), and the database enforces keys
and constraints. The book row and its `book_author` rows are saved in one transaction. A
*Record sold copies* form subtracts copies from the stock. A negative result is rejected by the
trigger, and a drop below the threshold places a publisher order.

**Publisher Orders (`admin_orders.php`).** Lists all replenishment orders, pending first, with
book, publisher, quantity, date, current stock and status. *Confirm* sets the status to
`Confirmed`, and the trigger adds the quantity to the stock.

**Reports (`admin_reports.php`).**

* a) Total sales between two dates: number of orders, total books sold and total price.
* b) Top 5 customers in the last 3 months, ranked by total purchase amount.
* c) Top 3 books in a chosen category, ranked by copies sold.
* d) For a chosen book, how many times it was ordered from its publisher, and the total quantity.
* e) All pending publisher orders: order ID, ISBN, title, quantity and order date.

# 7. Sample data

`database.sql` loads 5 publishers, 18 books (every category, some with several authors), 1 admin,
7 customers, 14 past customer orders spread over the last 5 months, and 5 publisher orders
(3 confirmed, 2 pending). Order dates are relative to the import date (`NOW() - INTERVAL n DAY`),
so the "last 3 months" report always has data. Demo logins: `admin` / `admin123` and any customer
(for example `omar`) / `pass123`.
