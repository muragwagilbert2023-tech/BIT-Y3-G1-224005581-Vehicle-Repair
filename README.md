# Vehicle Repair Shop System

A small, server-rendered PHP/MySQL application for customer repair bookings and workshop
operations. Customers can submit bookings without an account; administrators and mechanics
manage customers, vehicles, repair jobs and a parts catalog. Mechanics can record parts and
quantities used on each job. It uses PDO, prepared statements, session authentication and a
Fetch/JSON vehicle lookup.

## Requirements

- XAMPP with Apache, PHP 8.0+ and MySQL/MariaDB
- PHP PDO MySQL extension enabled
- A modern browser with JavaScript enabled for the enhanced vehicle selector

No Composer or third-party packages are required.

## Setup

1. Copy the project folder into `C:\xampp\htdocs\REPAIR`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. For a fresh install, import `schema.sql`, then `seed.sql`. This creates the
   `vehicle_repair_shop` database, six tables and sample data.
   For an existing four-table install, take a database backup, then run
   `upgrade_parts_booking.sql` once in phpMyAdmin before using the updated application.
   Do not run that upgrade on a fresh install.
5. If your local MySQL credentials differ from the XAMPP defaults, set the environment
   variables `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS`, or adjust the defaults in
   `config/database.php`.
6. Visit `http://localhost/REPAIR/public/`.

Default local database connection:

| Setting | Value |
|---|---|
| Host | `127.0.0.1` |
| Database | `vehicle_repair_shop` |
| Username | `root` |
| Password | empty |

### Demo accounts

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `password` |
| Mechanic | `sam.mechanic` | `password` |
| Mechanic | `lee.mechanic` | `password` |

These are development-only credentials. Change the administrator password immediately
after signing in by opening **Users → Edit**. New passwords must contain at least 12
characters. Do not deploy the seed accounts or local database credentials to a public
server.

The sign-in form uses an application username/password from the `users` table; these are
separate from the MySQL username/password in `config/database.php`. If `admin` / `password`
is rejected, check that `seed.sql` was imported into the same database named by `DB_NAME`
and that its `admin` row was not previously changed. The [login diagnostic in TEST_PLAN.md](TEST_PLAN.md#login-diagnostic)
has a safe check and reset guidance.

## Application structure

```text
config/database.php                 PDO connection and local DB settings
src/Controllers/                    Booking, authentication, CRUD and JSON handling
src/Models/RepairShopModel.php      Prepared SQL queries and transactions
src/Support/functions.php           Escaping, sessions, CSRF, redirects and views
src/Views/                          Layout, dashboard, login and CRUD templates
public/index.php                    Front controller and session startup
public/assets/css/style.css         Responsive interface styles
public/assets/js/app.js             Form confirmation and Fetch enhancement
schema.sql                          Six-table MySQL schema
upgrade_parts_booking.sql           One-time upgrade for existing four-table installs
seed.sql                            Demo users, workshop records and parts usage
```

The front controller uses `?route=...` and `?action=...` instead of a routing framework.
Models own database queries, controllers validate and coordinate requests, and templates
render HTML. The synchronous HTML forms remain usable if JavaScript is unavailable.

## Database design

The schema has six normalized entities:

- `users`: login identity, password hash and mechanic/administrator role
- `customers`: customer contact details
- `vehicles`: one customer foreign key, unique plate number and vehicle details
- `repair_jobs`: vehicle and mechanic foreign keys, repair description, cost, status and
  completion time; the mechanic is nullable until a booking is assigned
- `parts`: catalog part number, name, description and current unit price
- `job_parts`: junction between jobs and parts, with quantity and the unit-price snapshot
  for that job

Each table has a primary key. Foreign keys link vehicles to customers, jobs to vehicles
and optionally assigned mechanics, and `job_parts` to jobs and catalog parts. Deleting a
mechanic unassigns their jobs; deleting a job removes its usage rows; referenced customers,
vehicles and parts cannot silently disappear. The junction table uses a composite
`(job_id, part_id)` primary key so each part appears once per job.

The design follows 3NF: customer contact information is stored once on `customers`; a
vehicle stores its customer key; a repair job stores vehicle and mechanic keys; and the
many-to-many parts relationship is represented by `job_parts`. Its unit price is a
transaction-time snapshot, so catalog price changes do not rewrite historical job costs.
No inventory stock counts are tracked.

## Routes

All browser routes use `public/index.php` as the entry point.

| Method | Route | Purpose | Access |
|---|---|---|---|
| GET | `?route=login` | Sign-in form | Public |
| POST | `?route=login` | Verify credentials | Public, CSRF token |
| GET | `?route=booking` | Public repair booking form | Public |
| POST | `?route=booking` | Validate customer/vehicle details and create a booked job | Public, CSRF token |
| POST | `?route=logout` | End the session | Signed in, CSRF token |
| GET | `?route=dashboard` | Workshop totals and shortcuts | Signed in |
| GET | `?route=users` | List users | Administrator |
| GET/POST | `?route=users&action=create` / `?route=users&action=save` | Create user | Administrator |
| GET/POST | `?route=users&action=edit&id=1` / `?route=users&action=save` | Edit user | Administrator |
| POST | `?route=users&action=delete` | Delete user | Administrator, CSRF token |
| GET | `?route={users,customers,vehicles,jobs,parts}` | List records | Signed in; users requires administrator |
| GET | `?route={users,customers,vehicles,jobs,parts}&search=term` | Search visible table fields; omit `search` to show all records | Signed in; users requires administrator |
| GET/POST | `?route={users,customers,vehicles,jobs,parts}&action=create` / `action=save` | Create record | Signed in; users requires administrator; CSRF token on POST |
| GET/POST | `?route={users,customers,vehicles,jobs,parts}&action=edit&id=1` / `action=save` | Edit record; job edits include parts and quantities | Signed in; users requires administrator; CSRF token on POST |
| POST | `?route={users,customers,vehicles,jobs,parts}&action=delete` | Delete record | Signed in; users requires administrator; CSRF token |
| GET | `?route=api/vehicles&customer_id=1` | Return vehicles for a customer as JSON | Signed in |

The vehicle API returns `{"data":[{"id":1,"label":"RSH-204 - Toyota Corolla (Jordan Blake)"}],"meta":{"count":1}}`.
It returns HTTP 400 when `customer_id` is missing or invalid, HTTP 401 when the session is
missing, and JSON with HTTP 500 for a server/database failure. The job form calls this
endpoint when its customer selection changes and displays loading, empty and error states.
Each records table also has a GET search that matches substrings across its visible fields;
the query is prepared and limited to 100 characters.

Public bookings create or reuse a customer and vehicle, then create an unassigned job in
`booked` status. Reusing an existing plate requires the matching customer phone and email.
The sign-in landing page provides a visible **Request a repair** link for customers without accounts.
The workshop assigns a mechanic and manages job status in the repair-job form. Parts can
be created in the catalog and selected with quantities on a job; saving job parts and their
price snapshots is transactional. A job may have up to 20 distinct parts.

## Security and validation

- Passwords are stored with PHP `password_hash()` and checked with `password_verify()`.
- Session cookies use `HttpOnly`, `SameSite=Lax`, strict session mode and `Secure` when
  HTTPS is active; the session ID is regenerated after sign-in.
- All mutations use POST and validate a per-session CSRF token with `hash_equals()`.
- Server-side validation enforces required values, formats, ranges, allowed roles/statuses,
  uniqueness and foreign-key relationships. Browser constraints provide convenience only.
- SQL values use PDO prepared statements. Dynamic table/column names come only from fixed
  application allowlists.
- HTML output is escaped with `htmlspecialchars()`. JavaScript creates vehicle options with
  `Option` text rather than injecting returned strings as HTML.
- User management is administrator-only. A signed-in administrator cannot delete or change
  the role of their own account.
- Database details and stack traces are written to the PHP error log; users receive generic
  error messages. Application source folders are denied by Apache `.htaccess` rules.

For production, use HTTPS, a least-privilege database account, non-seed credentials and
production-safe PHP error settings.

## Test plan and evidence

The standalone [TEST_PLAN.md](TEST_PLAN.md) contains more than 10 happy-path and failure-path
cases for login, public booking, CRUD, parts usage, security, API and responsive behavior,
plus a login diagnostic checklist. Record actual results and evidence there; do not mark a
test passed until it has been run.

## Known limitations

- Parts usage is recorded per job; inventory stock tracking is not implemented.
- Authentication is limited to administrator and mechanic accounts; customer self-service
  accounts and password reset are not implemented.
- This is a teaching/demo application, not a production deployment template. Apply the
  deployment security checklist above before exposing it to a network.
