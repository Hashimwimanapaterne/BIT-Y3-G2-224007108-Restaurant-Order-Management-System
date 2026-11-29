 # Restaurant Order Management System

A four-entity PHP/MySQL application for restaurant managers, waiters, and kitchen staff. It uses a small MVC-style structure, PDO prepared statements, server-side validation, session authentication, CSRF-protected POST actions, and a Fetch/JSON menu search.

## Scope and data model

The schema contains exactly the four requested entities: `users`, `menu_items`, `tables`, and `orders`. Each order records its table, assigned waiter, time, kitchen status, and total amount. As requested, there is no fifth `order_items` entity, so orders do **not** store dish-by-dish contents or quantities. The menu search is a catalog lookup and does not add items to an order.

All tables use InnoDB. Primary keys are auto-incrementing IDs. `orders.table_id` and `orders.waiter_user_id` are foreign keys with `ON DELETE RESTRICT`; table numbers, usernames, and emails are unique. Each table stores facts about only its own entity, and the schema has no repeated groups or partial/transitive dependencies.

## Requirements

- XAMPP with Apache, PHP 8.0+ (PDO MySQL enabled), and MySQL/MariaDB
- A modern browser with JavaScript enabled for the enhanced menu search

The PHP code also uses standard constructs shown in the supplied course materials: includes, sessions, HTML forms, PDO, prepared statements, MVC-style models/controllers/views, `htmlspecialchars`, password hashing, and Fetch/JSON.

## Setup on XAMPP

1. Copy the project folder to `C:\xampp\htdocs\classproject`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `schema.sql`, then import `seed.sql`. The schema creates and selects `restaurant_order_management`.
5. If your local MySQL credentials differ from the XAMPP defaults, set `RESTAURANT_DB_HOST`, `RESTAURANT_DB_NAME`, `RESTAURANT_DB_USER`, and `RESTAURANT_DB_PASS` in the environment used to launch Apache, or change the corresponding defaults in `config/database.php`. Restart Apache after changing environment variables.
6. Visit `http://localhost/classproject/`.

To upgrade an existing installation, import the updated `schema.sql` into the existing database before creating kitchen accounts. It extends the existing users role enum without adding a table.

### Database credentials

Default development settings are `127.0.0.1`, database `restaurant_order_management`, username `root`, and an empty password, matching a common fresh XAMPP install. These defaults are for local coursework only. Create a least-privilege database account and use a strong password outside development; do not deploy with MySQL root access.

### Demo accounts

| Role | Username | Password |
|---|---|---|
| Manager | `manager` | `Manager!2026` |
| Waiter | `waiter` | `Waiter!2026` |

These are public demo credentials. Change them immediately before using the application with real data. `seed.sql` stores only `password_hash()`-compatible hashes.

## Routes

All routes use the front controller and the `route` query parameter. Any route other than `login` requires an authenticated session.

| Route | Access | Purpose |
|---|---|---|
| `index.php?route=login` | Public | Sign in with username or email |
| `index.php?route=logout` | Signed-in user, POST + CSRF | Sign out |
| `index.php?route=profile` | Signed-in user | Update own username, email, and password after confirming current password |
| `index.php?route=profile-save` | Signed-in user, POST + CSRF | Save own profile changes |
| `index.php?route=dashboard` | Signed-in user | Manager sales/order summary, waiter orders, or kitchen queue |
| `index.php?route=orders&search=ready` | Signed-in user | Live-filter permitted orders by number, table, waiter, status, or total; rows show role-appropriate actions |
| `index.php?route=order-form&id=1` | Manager or waiter | Create/edit order form |
| `index.php?route=order-save` / `order-delete` | Manager or assigned waiter; POST + CSRF | Create/update or delete an order |
| `index.php?route=preparation-save` | Kitchen staff; POST + CSRF | Advance an order from new to preparing or preparing to ready |
| `index.php?route=menu-items` | Signed-in user | Live-search the menu table; managers can CRUD matching rows |
| `index.php?route=menu-form&id=1` | Manager | Create/edit menu item form |
| `index.php?route=menu-save` / `menu-delete` | Manager; POST + CSRF | Create/update or delete menu item |
| `index.php?route=api-menu&search=salad` | Signed-in user, GET | JSON menu search |
| `index.php?route=tables` | Manager | CRUD restaurant tables |
| `index.php?route=table-form&id=1` | Manager | Create/edit restaurant table form |
| `index.php?route=table-save` / `table-delete` | Manager; POST + CSRF | Create/update or delete a table |
| `index.php?route=users` | Manager | CRUD manager, waiter, and kitchen accounts |
| `index.php?route=user-form&id=1` | Manager | Create/edit user form |
| `index.php?route=user-save` / `user-delete` | Manager; POST + CSRF | Create/update or delete a user |

Create and edit forms submit to their corresponding `*-save` routes. Deletions, profile changes, order-status changes, and logout use POST forms; every state-changing form includes a per-session CSRF token. Every user can edit their own username and email and optionally change their password by confirming the current password. Waiters can create and manage only their own orders and browse menu items. Kitchen staff can view active orders and advance preparation status, but cannot create, edit, or delete orders. Managers can manage users, menu items, and tables, and see all orders.

The JSON menu response is shaped as `{"data":[...],"meta":{"count":N}}`. It returns HTTP JSON for successful searches. Fetch uses matching item IDs to filter the existing menu table, keeping each matching row's manager actions available. The server-rendered catalog remains usable when JavaScript is disabled.

## Testing

The functional acceptance cases and execution notes are maintained separately in [TEST_PLAN.md](./TEST_PLAN.md).

## Security and operations

- PDO uses exception mode, associative fetches, native prepared statements, and parameterized values for queries and mutations.
- User passwords are stored using `password_hash()` and checked using `password_verify()`. Successful login regenerates the session ID.
- Session cookies are HttpOnly and SameSite=Lax; the Secure flag is enabled when the request uses HTTPS.
- Every mutation is POST-only and validates a per-session CSRF token with `hash_equals()`.
- Server-side checks enforce roles, ownership, field formats, lengths, numeric bounds, allowed status values, and uniqueness. Database constraints independently enforce keys and relationships.
- HTML values are escaped with `htmlspecialchars()`. The asynchronous search renders API values using DOM `textContent`, never HTML concatenation.
- Database details are written to the PHP error log; user-facing database failures are generic.
- Back up the database before changes. Restore by creating/selecting the database and importing the saved schema/data in a controlled environment.

## Project structure

```text
classproject/
├── app/
│   ├── Controllers/AppController.php
│   ├── Models/                 # PDO CRUD for each entity
│   ├── Support/helpers.php
│   └── Views/                  # PHP templates
├── assets/app.css
├── assets/app.js
├── config/database.php
├── .htaccess                   # Blocks direct access to PHP internals and SQL files
├── index.php                   # Front controller and route map
├── schema.sql
└── seed.sql
```

## Known limitations

- To preserve the requested four-entity model, an order contains only a total amount; it has no menu-item association, line items, or quantities. Kitchen status is tracked per order.
- Sales are the sum of non-cancelled order totals dated today. They are operational recorded totals, not a payment ledger.
- The project is intended for local coursework. It does not include HTTPS termination, backups automation, audit history, rate limiting, or production secrets management.
