# Vehicle Repair Shop System — Test Plan

This manual system/integration plan covers expected happy paths, failures, security and
responsive behavior. Record the actual result and retain the evidence listed for each test.
Do not mark a case passed until you have executed it against the configured application.
For a fresh database, import `schema.sql` and `seed.sql`; for an existing four-table
database, run `upgrade_parts_booking.sql` once before testing bookings and parts usage.

| # | Case / path | Preconditions and action | Expected result | Evidence to record | Result |
|---:|---|---|---|---|---|
| 1 | Administrator sign-in — happy | Seed data loaded; sign in as `admin` with `password` | Dashboard opens; administrator session is created | Browser reached dashboard, showed “Welcome, admin.” and administrator navigation | **Passed after seed hash fix** |
| 2 | Invalid sign-in — failure | Submit a wrong password | Generic error; no session is created | Screenshot and protected-route redirect | Not run |
| 3 | Unauthenticated access — failure | Sign out, then request `?route=customers` | Redirected to login | Response/redirect URL | Not run |
| 4 | Create customer — happy | Submit name, phone and valid email | One customer appears in the list | Row in browser and `customers` query | Not run |
| 5 | Invalid customer — failure | Submit an empty name and malformed email | Errors appear; entered values remain; no row added | Form screenshot and row count | Not run |
| 6 | Edit customer — happy | Change a customer's phone | Updated value appears once | Before/after row | Not run |
| 7 | Delete referenced customer — failure | Delete a customer that owns a vehicle | Friendly constraint message; customer remains | Message and customer/vehicle rows | Not run |
| 8 | Create vehicle — happy | Choose a customer and submit valid unique plate/model/year | Vehicle appears linked to that customer | List row and FK value | Not run |
| 9 | Duplicate vehicle plate — failure | Create another vehicle using an existing plate | Validation error; no duplicate row | Form error and vehicle row count | Not run |
| 10 | Edit vehicle — happy | Change model/year and save | Existing vehicle changes; customer relationship remains | Before/after row | Not run |
| 11 | Delete referenced vehicle — failure | Delete a vehicle with a repair job | Friendly constraint message; vehicle remains | Message and job row | Not run |
| 12 | Create repair job — happy + API | Select a customer; inspect Network; assign its vehicle and mechanic | JSON response lists only that customer's vehicles; job is saved | Network response JSON and `repair_jobs` row | Not run |
| 13 | Mismatched vehicle/customer — failure | Submit a vehicle ID belonging to a different customer | Server rejects the selection; no job is created | Validation message and job row count | Not run |
| 14 | Complete a repair — happy | Edit a job status to `completed` | Status changes and `completed_at` is set | Job row before/after | Not run |
| 15 | Create user — happy | As admin, create a mechanic with a 12+ character password | User is listed; password column contains a hash, not plaintext | User row showing role/hash length | Not run |
| 16 | Non-admin user management — failure | Sign in as a mechanic and request `?route=users` | HTTP 403; no user data is shown | Browser response/status | Not run |
| 17 | CSRF protection — failure | Submit a mutation with a missing/altered CSRF token | HTTP 403; database remains unchanged | Response status and unchanged row | Not run |
| 18 | XSS output — failure input | Save a customer name containing `<script>alert(1)</script>` | Text is displayed inertly; no script executes | Screenshot and page source showing escaped text | Not run |
| 19 | Refresh after save — regression | Create a record, then refresh the redirected page | No duplicate POST or duplicate row | Row count before/after refresh | Not run |
| 20 | JavaScript disabled — fallback | Disable scripts, then create a repair job using server-rendered vehicle options | Form remains usable; server validates customer/vehicle relationship | Successful job row and disabled-script browser setting | Not run |
| 21 | Responsive layout — UI | Open dashboard and forms at desktop and 375px viewport widths | Navigation/tables remain usable; cards/forms fit the screen | Screenshots at both viewport sizes | Not run |
| 22 | Unauthenticated API — failure | Request `?route=api/vehicles&customer_id=1` without signing in | HTTP 401 JSON response; no HTML redirect or page markup | Network status and response body | Not run |
| 23 | Table search — happy | Search each table for a known username, customer, plate and job description | Only matching rows remain; query stays in the field | Browser URL and filtered table for all four entities | Customers, vehicles, jobs and users verified |
| 24 | Table search — no match | Search a table for a value absent from its records | Helpful empty state appears; Clear restores all rows | Browser showed the empty state, then restored all 3 customers after Clear | Passed |
| 25 | Public repair booking — happy | Open `?route=booking`; submit new contact, vehicle and repair details with a unique plate | Confirmation displays a job ID; one customer, vehicle and unassigned `booked` job are created | Confirmation page and matching rows across `customers`, `vehicles` and `repair_jobs` | Not run |
| 26 | Public booking reuses vehicle — happy | Submit another booking with an existing plate and the same phone/email | A new job is created for the existing vehicle; no duplicate customer/vehicle | Confirmation and database row counts | Not run |
| 27 | Public booking contact mismatch — failure | Submit an existing plate with a different phone or email | Booking is rejected with a contact/plate error; no customer, vehicle or job is added | Browser rejected plate `RSH-204` with mismatched contact details; database row counts not checked | Partial |
| 28 | Public booking invalid data — failure | Submit malformed email, invalid year, invalid plate and empty description | Server validation explains invalid fields; no records are added | Year validation was exercised in the browser; remaining invalid combinations not run | Partial |
| 29 | Public booking CSRF — failure | Submit the public booking without or with an altered CSRF token | HTTP 403; no booking is created | Response status and unchanged job count | Not run |
| 30 | Parts catalog CRUD — happy | As a mechanic/admin, create a catalog part; edit its name/price; search the parts list; delete an unused part | Create/edit/search/delete all work; unique part number is enforced | List rows and before/after database values | Not run |
| 31 | Record parts used — happy | Edit a repair job; select catalog parts and enter quantities; save | `job_parts` has one row per selected part with quantity and current unit-price snapshot; job list shows usage | Job edit/list screenshots and matching `job_parts` rows | Not run |
| 32 | Edit/remove parts used — happy | Change a quantity and remove another part from a saved job | New quantity is saved and omitted usage row is removed | Before/after edit form and `job_parts` rows | Not run |
| 33 | Parts validation — failure | Submit duplicate part IDs, a nonexistent part ID, zero/negative quantity or too many part rows | Server rejects invalid usage and leaves the saved job/usage unchanged | Form errors and unchanged job/usage rows | Not run |
| 34 | Unit-price snapshot — regression | Save a part on a job, change the catalog unit price, edit an unrelated job field and save | Previously saved `job_parts.unit_price` remains unchanged | Before/after catalog and usage rows | Not run |
| 35 | Delete used part — failure | Try deleting a part referenced by a job | Foreign-key restriction prevents deletion and shows a safe message | Error notice and retained catalog/usage rows | Not run |
| 36 | Unassigned booking assignment — happy | Open a public-booked job and assign a mechanic | Mechanic and status can be saved; job list no longer shows “Unassigned” | Before/after job row and list | Not run |
| 37 | Refresh booking confirmation — regression | Submit one valid booking, then refresh its confirmation page | No second POST or repair job is created | Confirmation URL and unchanged `repair_jobs` count after refresh | Not run |
| 38 | Public booking without sign-in — happy | Sign out, use the login-page booking link, and open the booking form | Booking form is accessible without a customer or workshop account | Signed-out browser opened the form and showed all booking fields | Passed |

## Login diagnostic

The login flow looks up the username in `users`, then verifies the entered password against
`password_hash` with PHP `password_verify()`. For the demo administrator, use `admin` /
`password` only if the corresponding seed row was imported and its password hash has not
been changed.

The first demo sign-in was rejected even though the seeded account existed. Inspection found
the seed hash did not verify against the documented demo password. The three seeded accounts
whose hashes still matched that bad seed value were reset with PHP `password_hash()`.
Both `admin` / `password` and `sam.mechanic` / `password` were then verified in the browser
and reached the dashboard. The login form accepts application accounts, not MySQL
`DB_USER` / `DB_PASS` credentials.

If that demo login is rejected:

1. In phpMyAdmin, select `vehicle_repair_shop` and confirm `users` contains a row whose
   `username` is `admin`.
2. Confirm its `role` is `admin` and `password_hash` is a bcrypt hash, not the literal
   password.
3. If the seed insert was skipped or rejected as a duplicate, resolve that database issue
   before retrying. Importing `seed.sql` again does not update an existing user.
4. Confirm the application connects to the same database shown in phpMyAdmin (`DB_NAME`).
5. Try a private/incognito window to rule out an old session or stale form token.

For a **local demo database only**, if the `admin` row exists and you want to reset its
application password to `password`, run this in phpMyAdmin's SQL tab:

```sql
UPDATE users
SET password_hash = '$2y$10$4t9N3a/02zoDk/hcBVX7c.nbiFvN7vfgQ6juFLuqgvuBj5lyFVRqO',
    role = 'admin'
WHERE username = 'admin';
```

Confirm exactly one row was changed, then sign in with username `admin` and password
`password`; change it immediately afterward. If zero rows were changed, import `seed.sql`
into the correct database instead. Never use this demo password on a deployed system.

Do not paste a database password or a stored password hash into a bug report.
