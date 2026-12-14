# Real Estate Property Viewing & Inquiry Manager

A complete, runnable PHP + MySQL web application for a private real-estate
brokerage. Built on a **3NF-normalized** schema derived from the original
denormalized spreadsheet (Inquiry ID, Buyer ID, Buyer Name, Phone, Property
ID, Property Address, Type, Asking Price, Agent ID, Agent Name, Viewing Date,
Viewing Status) and the business rules **BR1–BR5**.

The app includes user authentication (with `password_hash` / `password_verify`),
a dashboard, and full CRUD for **properties, buyers, agents, owners and
viewing inquiries**, plus an inquiry report that re-creates the original
spreadsheet via a SQL `VIEW`.

---

## 1. Tech stack

| Layer        | Technology                                   |
|--------------|----------------------------------------------|
| Server       | Apache + PHP 8 (XAMPP)                       |
| Database     | MySQL / MariaDB (InnoDB)                     |
| Driver       | PDO with real prepared statements             |
| Auth         | `password_hash()` (bcrypt) / `password_verify()` |
| Front-end    | Plain HTML5, CSS3, vanilla JavaScript         |
| Security     | PDO prepared statements, CSRF tokens, output escaping |

No frameworks, no Composer, no build step — drop the folder into XAMPP
`htdocs` and run.

---

## 2. Project structure

```
realstate-app/
├── config/
│   └── db.php                # PDO connection (localhost / root / "" / realstate)
├── includes/
│   ├── header.php            # Sidebar + topbar layout (shared)
│   ├── footer.php            # Closing tags + JS include
│   └── functions.php         # Session, auth, CSRF, escaping, helpers
├── assets/
│   ├── css/style.css         # Application styles
│   └── js/script.js          # Confirm dialogs + validation hooks
├── login.php                 # Sign-in page
├── register.php              # Self-service registration (bcrypt)
├── logout.php                # Destroys session
├── index.php                 # Dashboard (KPIs + recent activity)
├── properties.php            # List properties (+ search + status filter)
├── property_add.php          # Create property
├── property_edit.php         # Edit property
├── property_delete.php       # Delete (blocks if inquiries exist)
├── buyers.php                # List buyers
├── buyer_add.php             # Create buyer
├── buyer_edit.php            # Edit buyer
├── buyer_delete.php          # Delete buyer
├── agents.php                # List agents
├── agent_add.php             # Create agent
├── agent_edit.php            # Edit agent
├── agent_delete.php          # Delete agent
├── owners.php                # List owners
├── owner_add.php             # Create owner
├── owner_edit.php            # Edit owner
├── owner_delete.php          # Delete owner
├── inquiries.php             # List viewings/inquiries (denormalized report view)
├── inquiry_add.php           # Create viewing  (BR5 trigger enforced)
├── inquiry_edit.php          # Edit viewing
├── inquiry_delete.php        # Delete inquiry
├── report.php                # Full v_inquiry_report table (mirror of the spreadsheet)
├── realstate_schema.sql      # Full MySQL schema + seed data + BR5 trigger + view
└── README.md                 # This file
```

---

## 3. Setup in XAMPP (5-minute install)

### Step 1 — Start XAMPP

Open the **XAMPP Control Panel** and click **Start** next to **Apache**
and **MySQL**. Both indicators should turn green.

### Step 2 — Copy the project into htdocs

Copy the whole `realstate-app` folder into your XAMPP `htdocs` directory:

- **Windows:** `C:\xampp\htdocs\realstate-app`
- **macOS:**     `/Applications/XAMPP/htdocs/realstate-app`
- **Linux:**     `/opt/lampp/htdocs/realstate-app`

### Step 3 — Create the database and import the schema

**Option A — phpMyAdmin (recommended):**

1. Open http://localhost/phpmyadmin in your browser.
2. Click **Databases** → enter `realstate` → choose collation
   `utf8mb4_unicode_ci` → click **Create**.
3. Select the `realstate` database in the left sidebar.
4. Click the **Import** tab.
5. Choose file `realstate-app/realstate_schema.sql` (inside the project folder).
6. Click **Go**. You should see "Import has been successfully finished."

**Option B — Command line:**

```bash
# From the XAMPP shell or terminal:
mysql -u root -p < /path/to/realstate-app/realstate_schema.sql
# (XAMPP root has no password -- just press Enter at the prompt, or omit -p)
mysql -u root < /path/to/realstate-app/realstate_schema.sql
```

The schema file drops any existing `realstate` database and rebuilds it
fresh, so it is safe to re-run.

### Step 4 — Confirm the database connection

Open `realstate-app/config/db.php` and confirm the credentials match your
XAMPP default:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'realstate');
define('DB_USER', 'root');
define('DB_PASS', '');           // XAMPP default: empty
define('DB_CHARSET', 'utf8mb4');
```

If you have set a root password on your MySQL, change `DB_PASS` to match.

### Step 5 — Launch the application

Open your browser and visit:

```
http://localhost/realstate-app/login.php
```

**Default admin account** (already seeded in the database):

| Username | Password   |
|----------|------------|
| admin    | admin123   |

You can also use the **Register** page to create a new account (role
`agent`).

---

## 4. Database schema (3NF)

The original denormalized spreadsheet has been split into 6 normalized
tables. Every non-key column depends only on the full primary key of its
table (no transitive dependencies → 3NF).

| Table        | Purpose                                  | Business rule |
|--------------|------------------------------------------|---------------|
| `users`      | Application login accounts (bcrypt hash) | Auth          |
| `owners`     | Property owners                          | BR1           |
| `agents`     | Real-estate brokers                      | BR1, BR4      |
| `properties` | Listings: code, address, type, price, status, owner FK, agent FK | BR1 |
| `buyers`     | Prospective buyers                       | BR2           |
| `inquiries`  | Viewing requests: property FK + buyer FK + agent FK + date + status | BR3, BR4 |

### Foreign keys (referential integrity)

- `properties.owner_id  → owners.owner_id`
- `properties.agent_id  → agents.agent_id`
- `inquiries.property_id → properties.property_id`
- `inquiries.buyer_id    → buyers.buyer_id`
- `inquiries.agent_id    → agents.agent_id`

All FKs use `ON UPDATE CASCADE ON DELETE RESTRICT`, so a parent row that
is still referenced cannot be deleted (the PHP layer catches the PDO
exception and tells the user to remove the child rows first).

### BR5 enforcement — MySQL trigger

Business rule **BR5** ("a property marked Sold or Withdrawn cannot accept
new viewings") is enforced inside the database itself, so it cannot be
bypassed by any client:

```sql
CREATE TRIGGER trg_inquiry_before_insert
BEFORE INSERT ON inquiries
FOR EACH ROW
BEGIN
  DECLARE v_status VARCHAR(20) DEFAULT NULL;
  SELECT status INTO v_status
  FROM properties
  WHERE property_id = NEW.property_id;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Property does not exist.';
  ELSEIF v_status IN ('Sold','Withdrawn') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT =
        'BR5 violation: property is Sold or Withdrawn ...';
  END IF;
END
```

The PHP `inquiry_add.php` page also excludes Sold/Withdrawn properties
from the dropdown, and wraps the `INSERT` in a `try/catch` so that if a
property flips to Sold between page-load and submit, the user sees a
friendly BR5 message instead of a raw SQL error.

### Denormalized view

`v_inquiry_report` re-creates the original spreadsheet layout by joining
the four normalized tables:

```sql
CREATE VIEW v_inquiry_report AS
SELECT i.inquiry_code AS `Inquiry ID`,
       b.buyer_code   AS `Buyer ID`,
       b.name         AS `Buyer Name`,
       ... (12 columns total)
FROM inquiries i
JOIN properties p ON ...
JOIN buyers     b ON ...
JOIN agents     a ON ...;
```

It powers both the Inquiries list page and the **Inquiry Report** page.

---

## 5. Security features

1. **Prepared statements everywhere.** Every query that touches user input
   runs through `PDO::prepare()` + bound parameters. No string concatenation
   of user data into SQL.
2. **Bcrypt password hashing.** `password_hash($pw, PASSWORD_DEFAULT)` on
   register; `password_verify()` on login. The raw password is never stored
   or logged.
3. **CSRF protection.** Every POST form includes a `csrf_token` field;
   every POST handler checks it with `hash_equals()` against the session
   value.
4. **Output escaping.** All dynamic text is passed through `e()` which
   calls `htmlspecialchars(... ENT_QUOTES, 'UTF-8')` before printing.
5. **Session hardening.** `session_regenerate_id(true)` on successful
   login to prevent session fixation.
6. **Auth gate.** Every page (except login/register) calls
   `auth_require_login()` at the top.
7. **FK constraints.** Prevent orphaned child rows at the database level.

---

## 6. Seed data included

The schema file already inserts realistic seed data so the app is usable
the moment you import it:

- 1 admin user (`admin` / `admin123`)
- 3 owners, 2 agents
- 5 properties (PR-01 to PR-05 — including one **Withdrawn** property
  so you can immediately test BR5)
- 4 buyers (Ella Cruz, Jon Lim, Liz Ong, Max Santos)
- 6 inquiries (INC-01 to INC-06, mirroring the original spreadsheet)

The seed data is consistent with the spreadsheet shown in the assignment
(Inquiry IDs INC-01–INC-06, agents Nia Yu / Sam Tan, properties Maple St /
Pine Ave / Cedar Rd, asking prices ₱3.2M / ₱1.8M / ₱2.5M, viewing dates
2026-10-11 to 2026-10-20).

---

## 7. Testing BR5 (the trigger)

1. Log in as `admin`.
2. Go to **Properties → Edit** on any property and change its status to
   `Sold` (or `Withdrawn`). Save.
3. Go to **Viewings / Inquiries → + New Viewing**.
4. Notice the property no longer appears in the property dropdown
   (application-side filter).
5. To test the database-level trigger directly in phpMyAdmin:

```sql
-- PR-05 is seeded as Withdrawn, so this will fail:
INSERT INTO inquiries
  (inquiry_code, property_id, buyer_id, agent_id, viewing_date, viewing_status)
VALUES ('INC-99', 5, 1, 1, '2026-10-25', 'Scheduled');
-- Expected error: "BR5 violation: property is Sold or Withdrawn ..."
```

---

## 8. Common troubleshooting

| Symptom                                              | Fix                                                                 |
|------------------------------------------------------|---------------------------------------------------------------------|
| "Database connection failed" page on first visit      | Start MySQL in XAMPP Control Panel; import `realstate_schema.sql`.  |
| Login fails with "Invalid username or password"        | Use the default `admin` / `admin123`. Check the `users` table.      |
| 404 / blank page when visiting `localhost/realstate-app` | Make sure the folder is directly under `htdocs`, not nested deeper. |
| `Access denied for user 'root'@'localhost'`            | Set the correct password in `config/db.php`.                        |
| `SQLSTATE[HY000] [2002] No such file or directory`     | MySQL service is not running — start it in XAMPP.                   |
| BR5 trigger not firing                                 | Confirm `realstate_schema.sql` was imported without errors.         |

---

## 9. License

For educational use (Advanced Database Systems course). No warranty.
