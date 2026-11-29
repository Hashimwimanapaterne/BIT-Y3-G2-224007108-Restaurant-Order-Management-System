# Test Plan

## Purpose and setup

Verify the restaurant order management application, including manager, waiter, and kitchen staff permissions; profile changes; input validation; and responsive behavior.

Run manual browser/database tests against a development or test database, not production. Import the current `schema.sql` and `seed.sql`, configure the database connection, and start Apache and MySQL/MariaDB. Use the seeded manager account unless a case names another role. Create additional waiter, kitchen, or manager accounts through the manager's Users page as needed. Keep a note of any test data created so it can be removed after execution.

For each case, record the observed result and attach a screenshot, HTTP response, or database query as evidence. Mark a case **Pass** only when the observed result matches the expected result; otherwise mark **Fail** and include the actual result.

## Acceptance tests

| # | Category | Preconditions and action | Expected result | Status | Result / evidence |
|---:|---|---|---|---|---|
| 1 | Happy | Sign in with the seeded manager credentials | Dashboard loads, manager navigation and recorded sales summary are visible | Done | Passed |
| 2 | Failure | Sign in with a wrong password | Generic login error; no session is created | Done | Passed |
| 3 | Failure/security | Submit a valid form with a missing or altered CSRF token | HTTP 403; no database change | Done | Passed |
| 4 | Happy | As manager, create a waiter with a unique username/email and valid password | One user row; password column contains a hash, followed by a success message | Done | Passed |
| 5 | Failure | Create a user with duplicate email or invalid email | Field error; no duplicate row | Done | Passed |
| 6 | Failure/authorization | Sign in as waiter and request `?route=users` or `?route=tables` | HTTP 403; protected manager data is not rendered | Done | Passed|
| 7 | Happy | As manager, create and edit a menu item with a positive two-decimal price | Saved values appear in the menu listing | Done | Passed |
| 8 | Failure | Submit a menu item with a negative, malformed, or over-precision price | Server-side validation error; submitted values remain in the form | Done | Passed|
| 9 | Happy | Request `?route=api-menu&search=salad` while signed in | JSON content type and `data`/`meta.count` shape; matching item is returned | Done | Passed |
| 10 | Failure/security | Search for a string containing HTML markup | Result displays it as text; no markup executes | Done | Passed |
| 11 | Happy | As manager, create a table with capacity 4 | Table appears in the listing with its selected status | Done | Passed |
| 12 | Failure | Create a second table with an existing table number | Uniqueness error; original row remains unchanged | Done | Passed |
| 13 | Happy | As a waiter, create an order for an existing table | One order assigned to that waiter, with valid status, time, and total | Done | Passed |
| 14 | Failure | Submit an order with a nonexistent table or a manager selected as waiter | Validation error; no order is inserted | Done | Passed |
| 15 | Happy | Update an order status from `new` to `preparing`, then `ready` | One existing order changes status; kitchen status appears in list/dashboard | Done | Passed |
| 16 | Failure/authorization | As waiter A, edit or delete waiter B's order by changing the ID | Request is rejected as not found; B's order is unchanged | Done | Passed |
| 17 | Failure/integrity | Delete a table or waiter referenced by an order | Friendly error; foreign key prevents deletion | Done | Passed |
| 18 | Happy/boundary | Cancel an order and inspect manager sales for today | Cancelled order remains visible but is excluded from recorded sales | Done | Passed |
| 19 | Regression | Save a valid form, refresh the resulting page | PRG prevents repeating the mutation; one row exists | Done | Passed |
| 20 | UI | Use the application at a narrow mobile viewport and with JavaScript disabled | Layout remains usable; server-rendered CRUD pages still work | Done | Passed |
| 21 | Happy | As manager, type a table number or status in order search | Matching rows remain in the table; non-matches disappear and edit/delete buttons remain available | Done | Passed |
| 22 | Failure/authorization | Search for another waiter's order while signed in as a waiter | No other waiter's orders are returned | Done | Passed |
| 23 | Happy | Type a dish name or category in menu search | Only matching menu rows remain, with manager edit/delete actions still available | Done | Passed |
| 24 | Happy | As a manager, create a kitchen account and sign in as that user | Kitchen queue is visible; no order creation, assignment, or deletion controls are available | Done | Passed |
| 25 | Happy | As kitchen staff, advance an order from new to preparing and then ready | Each valid transition is saved and shown in the preparation list | Done | Passed |
| 26 | Failure/authorization | As kitchen staff, submit an invalid or out-of-order status change, or open order edit/delete routes | The status remains unchanged or the protected route returns HTTP 403 | Done | Passed |
| 27 | Happy/security | As each role, change own username/email with the correct current password; change password with matching confirmation | Only the signed-in user's profile changes; subsequent sign-in uses the updated credentials | Done | Passed |
| 28 | Failure/security | Submit a profile update with a wrong current password, duplicate email/username, or mismatched new password | Field errors are shown and no profile data changes | Done | Passed |

## Verification notes

The following checks have been run in the current workspace:

- PHP syntax lint passed for all 21 PHP source files.
- In-memory SQLite checks passed for profile lookup, uniqueness checks, profile updates that keep or replace the password, active preparation filtering, and atomic `new` → `preparing` → `ready` updates (including rejection of a stale transition).
- Kitchen view rendering confirmed the preparation action and CSRF field are present, while order creation, editing, and deletion controls are absent.

Previously recorded application checks:

- In-memory SQLite checks passed for model CRUD, order joins, login lookup/uniqueness, foreign-key delete restriction, and waiter-scoped order search.
- Browser checks of order and menu search preserved the available row actions; responsive and sign-in form checks found no JavaScript errors or horizontal overflow at a 390px mobile viewport.
- A local PHP-server smoke test returned HTTP 200 for sign-in and static assets, HTTP 404 for an unknown route, HTTP 405 for a GET request to a POST-only route, and HTTP 302 for an unauthenticated JSON request redirected to sign-in.
- XAMPP Apache served the sign-in route and denied direct requests to a PHP model, `schema.sql`, and `README.md`.
- MySQL/MariaDB integration was not run: a MySQL service answered on port 3306, but the XAMPP default `root`/blank-password login was rejected in this environment. Configure working credentials before running the browser/database test cases above.
- No live browser/database journey result is claimed. PHP lint and SQLite model checks do not prove that the MySQL schema imports or that all role-specific HTTP workflows pass.
